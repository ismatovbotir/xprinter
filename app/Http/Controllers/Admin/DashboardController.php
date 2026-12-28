<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ServiceRequest;
use App\Models\SiteSetting;
use App\Models\User;

/** What is waiting for the admin first, then the totals. */
class DashboardController extends Controller
{
    public function __invoke()
    {
        $approved = Company::where('status', 'approved')->get(['id', 'trial_started_at', 'paid_until']);

        $tasks = array_values(array_filter([
            ["Yangi kompaniyani tekshirish", Company::where('status', 'pending')->count(), route('admin.companies.pending')],
            ["NDS holatini tasdiqlash", Company::vatRequested()->count(), route('admin.companies.index', ['waiting' => 'vat'])],
            ["Servis markazi so'rovini ko'rish", Company::serviceRequested()->count(), route('admin.companies.index', ['waiting' => 'service'])],
            ["Sotuvchisi yo'q model bo'yicha so'rovga javob berish", Lead::where('type', 'platform')->where('status', 'new')->count(), route('admin.leads.index', ['filter' => 'platform'])],
            ["Hech kim olmagan xaridor so'rovi", Lead::where('type', 'region')->whereNull('company_id')->count(), route('admin.leads.index')],
            ["Hech kim olmagan servis so'rovi", ServiceRequest::whereNull('company_id')->count(), route('admin.service.index')],
            ["Xprinter vakilining yangi xabari", \App\Models\ProducerMessage::whereNull('read_at')->count(), route('admin.producer-messages.index')],
            ["Fon vazifalarida muammo", app(\App\Services\TaskMonitor::class)->problems(), route('admin.tasks.index')],
            ["Muddati o'tgan hisob", Invoice::where('status', 'open')->whereDate('due_on', '<', today())->count(), route('admin.billing.index', ['tab' => 'invoices'])],
            ["Obunasi tugagan kompaniya", $approved->reject->subscriptionActive()->count(), route('admin.billing.index', ['status' => 'expired'])],
        ], fn ($task) => $task[1] > 0));

        return view('admin.dashboard', [
            'tasks' => $tasks,
            'tiles' => [
                ['Faol dilerlar', $approved->filter->subscriptionActive()->count(), route('admin.companies.index', ['status' => 'approved'])],
                ['Mahsulotlar', Product::count(), route('admin.products.index')],
                ["So'rovlar, 30 kun", Lead::where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'spam')->count(), route('admin.leads.index')],
                ['Foydalanuvchilar', User::whereIn('role', ['owner', 'user'])->count(), route('admin.users.index')],
            ],
            // Without these parts of the platform stay silent or empty.
            'setup' => array_keys(array_filter([
                'Dollar kursi kiritilmagan: dollardagi narxlar hisoblanmaydi' => !SiteSetting::current()->usd_rate,
                "Bank rekvizitlari kiritilmagan: diler qayerga to'lashni ko'rmaydi" => !SiteSetting::current()->payment_details,
                "Telegram ulanmagan: xabarlar faqat emailga keladi (profilda ulang)" => !auth()->user()->telegram_chat_id,
            ])),
            'companies' => Company::where('status', 'approved')->with('addresses.city.translations')->latest()->take(8)->get(),
        ]);
    }
}
