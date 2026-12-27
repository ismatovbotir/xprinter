<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The owner's subscription: bill to pay, bank details, past payments. */
class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->user()->company;

        return view('marketplace.billing.index', [
            'company' => $company,
            'invoices' => $company->invoices()->where('status', '!=', 'cancelled')->limit(24)->get(),
            'payments' => $company->subscriptionPayments()->limit(24)->get(),
            'settings' => SiteSetting::current(),
        ]);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        abort_unless($invoice->company_id === $request->user()->company_id, 404);

        return view('billing.invoice', ['invoice' => $invoice->load('company'), 'settings' => SiteSetting::current()]);
    }
}
