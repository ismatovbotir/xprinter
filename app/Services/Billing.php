<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\SiteSetting;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\SubscriptionNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Subscription money: bills, payments made outside the platform, and corrections. */
class Billing
{
    /** A new bill replaces the open one, so a company never has two to choose from. */
    public static function issue(Company $company, int $months, ?int $amount = null, bool $notify = true): Invoice
    {
        $invoice = DB::transaction(function () use ($company, $months, $amount) {
            Company::whereKey($company->id)->lockForUpdate()->first();
            $company->invoices()->where('status', 'open')->update(['status' => 'cancelled']);

            $until = $company->activeUntil();
            $invoice = $company->invoices()->create([
                'months' => $months,
                'amount' => $amount ?? $months * SiteSetting::current()->subscriptionPrice(),
                'status' => 'open',
                // Pay before the current period ends, but give at least 5 days.
                'due_on' => $until && $until->gt(today()->addDays(5)) ? $until->toDateString() : today()->addDays(5)->toDateString(),
            ]);
            $invoice->update(['number' => now()->format('Y').'-'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT)]);

            return $invoice;
        });

        if ($notify) {
            self::tellOwners($company, new SubscriptionNotice('invoice', $invoice->due_on->format('d.m.Y'),
                invoice: ['number' => $invoice->number, 'months' => $invoice->months, 'sum' => Pricing::format($invoice->amount)]));
        }

        return $invoice;
    }

    /** @param array{months:int, amount:int, note?:?string, paid_on?:?string, method?:?string} $data */
    public static function pay(Company $company, array $data, ?User $by = null): SubscriptionPayment
    {
        $payment = DB::transaction(function () use ($company, $data, $by) {
            $company = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            $payment = $company->recordPayment($data['months'], $data['amount'], $by, $data['note'] ?? null);
            $payment->update(['paid_on' => $data['paid_on'] ?? today()->toDateString(), 'method' => $data['method'] ?? 'bank']);

            // The open bill is settled by a payment for at least its sum; a smaller one leaves it open.
            $company->invoices()->where('status', 'open')->where('amount', '<=', $payment->amount)
                ->update(['status' => 'paid', 'payment_id' => $payment->id]);

            return $payment;
        });

        self::tellOwners($company, new SubscriptionNotice('paid', $payment->period_to->format('d.m.Y')));
        activity('subscription')->causedBy($by)->performedOn($company)
            ->withProperties($payment->only('months', 'amount', 'period_from', 'period_to'))->log('payment recorded');

        return $payment;
    }

    /** Undo a payment recorded by mistake. Only the last one: earlier periods are followed by others. */
    public static function cancelPayment(SubscriptionPayment $payment, ?User $by = null): bool
    {
        $done = DB::transaction(function () use ($payment) {
            $company = Company::whereKey($payment->company_id)->lockForUpdate()->firstOrFail();
            if ($company->subscriptionPayments()->latest('id')->value('id') !== $payment->id) {
                return false;
            }

            $payment->update(['cancelled_at' => now()]);
            $company->forceFill(['paid_until' => $company->subscriptionPayments()->first()?->period_to->toDateString()])->save();

            // The bill waits for its money again, unless a newer one is open.
            $company->invoices()->where('payment_id', $payment->id)->update([
                'payment_id' => null,
                'status' => $company->invoices()->where('status', 'open')->exists() ? 'cancelled' : 'open',
            ]);

            return true;
        });

        if ($done) {
            activity('subscription')->causedBy($by)->performedOn($payment->company)
                ->withProperties($payment->only('months', 'amount', 'period_from', 'period_to'))->log('payment cancelled');
        }

        return $done;
    }

    private static function tellOwners(Company $company, SubscriptionNotice $notice): void
    {
        Notification::send($company->users()->where('role', 'owner')->get(), $notice);
    }
}
