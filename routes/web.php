<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatbotController;
use App\Http\Controllers\Admin\ClientMessageController;
use App\Http\Controllers\Admin\HelpController;
use App\Http\Controllers\Admin\HomeContentController;
use App\Http\Controllers\Admin\KbController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ParameterController;
use App\Http\Controllers\Admin\ParameterValueController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TranslationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Marketplace\AssortimentController;
use App\Http\Controllers\Marketplace\CompanyController as MarketplaceCompanyController;
use App\Http\Controllers\Marketplace\DashboardController as MarketplaceDashboard;
use App\Http\Controllers\Marketplace\OnboardingController;
use App\Http\Controllers\Marketplace\TeamController;
use App\Http\Controllers\Producer\DashboardController as ProducerDashboard;
use App\Http\Controllers\Producer\SerialController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartnerDirectoryController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TelegramAppController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────
// No browser-level page caching here on purpose: every one of these pages renders
// session-dependent content (locale, logged-in nav state), so a shared/public
// Cache-Control would serve visitors a stale language or wrong auth state for
// up to max-age after switching. The expensive parts (category/product queries)
// are already cached server-side via Cache::remember() in the controllers.
Route::get('/', HomeController::class)->name('home');
Route::get('/solutions', [\App\Http\Controllers\SolutionController::class, 'index'])->name('solutions.index');
Route::get('/solutions/{solution}', [\App\Http\Controllers\SolutionController::class, 'show'])->name('solutions.show')
    ->whereIn('solution', array_keys(\App\Support\Solutions::ALL));
Route::get('/compare', \App\Http\Controllers\CompareController::class)->name('compare');
Route::get('/catalog',                   [CatalogController::class, 'index'])->name('catalog');
Route::get('/catalog/{slug}',            [CatalogController::class, 'category'])->name('catalog.category');
Route::get('/catalog/{category}/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/catalog/{category}/{slug}/datasheet', [CatalogController::class, 'datasheet'])->name('products.datasheet')->middleware('throttle:60,1');

// Public master-catalog feed for other platforms (cached JSON, ETag, CORS *).
Route::get('/api/v1/catalog.json',    [\App\Http\Controllers\CatalogFeedController::class, 'catalog'])->name('feed.catalog');
Route::get('/api/v1/categories.json', [\App\Http\Controllers\CatalogFeedController::class, 'categories'])->name('feed.categories');
Route::get('/about',                     [PageController::class, 'about'])->name('about');
Route::get('/contact',                   [PageController::class, 'contact'])->name('contact');
Route::get('/partners',                  [PartnerDirectoryController::class, 'index'])->name('partners.index');
Route::get('/partners/join',             fn () => view('pages.join'))->name('partners.join');   // for future sellers
Route::get('/partners/terms',            [PageController::class, 'partnerTerms'])->name('partners.terms');
Route::get('/partners/{slug}',           [PartnerDirectoryController::class, 'show'])->name('partners.show');
// The buyer's own requests: private pages, the token in the link is the key
Route::get('/requests',                  [\App\Http\Controllers\BuyerRequestController::class, 'index'])->name('requests.index');
Route::middleware('throttle:60,1')->where(['token' => '[A-Za-z0-9]{32}'])->group(function () {
    Route::get('/requests/{token}',          [\App\Http\Controllers\BuyerRequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{token}/pass-on', [\App\Http\Controllers\BuyerRequestController::class, 'passOn'])->name('requests.pass-on');
});
Route::get('/llms.txt', \App\Http\Controllers\LlmsController::class)->name('llms');
Route::get('/sitemap.xml',               [SitemapController::class, 'index'])->name('sitemap');

// Knowledge base: how to fix / configure, drivers & tools explained
Route::get('/support',                   [SupportController::class, 'index'])->name('support.index');
Route::get('/support/service',           fn (\Illuminate\Http\Request $r) => view('support.service', ['model' => is_string($r->query('model')) ? mb_substr($r->query('model'), 0, 100) : null, 'kind' => in_array($r->query('kind'), array_keys(\App\Models\ServiceRequest::KINDS), true) ? $r->query('kind') : 'repair']))->name('support.service');
// Drivers & Tools (must stay above /support/{type})
Route::get('/support/drivers',                  [\App\Http\Controllers\DriverController::class, 'index'])->name('support.drivers.index');
Route::get('/support/drivers/download/{file}',  [\App\Http\Controllers\DriverController::class, 'download'])->name('support.drivers.download')->middleware('throttle:60,1');
Route::get('/support/drivers/{slug}',           [\App\Http\Controllers\DriverController::class, 'show'])->name('support.drivers.show');
Route::get('/support/article/{slug}',    [SupportController::class, 'show'])->name('support.show');
Route::get('/support/{type}',            [SupportController::class, 'type'])->name('support.type')
    ->whereIn('type', array_keys(\App\Models\KbArticle::TYPES));

// ── Telegram bot ──────────────────────────────────────────
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('telegram.webhook')->middleware('throttle:120,1');
Route::get('/telegram/app',      [TelegramAppController::class, 'index'])->name('telegram.app');

// ── Two-factor challenge (auth only — must stay outside the 2fa middleware) ──
Route::middleware('auth')->group(function () {
    Route::get('two-factor/challenge',  [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor/challenge', [TwoFactorController::class, 'verify'])->name('two-factor.verify')->middleware('throttle:5,1');
});

// ── Profile (all authenticated roles) ────────────────────
Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('profile',  [ProfileController::class, 'edit'])->name('profile.edit');
    // First-login tour + menu hints (see App\Support\Onboarding)
    Route::post('onboarding/state',   [\App\Http\Controllers\OnboardingController::class, 'state'])->name('onboarding.state')->middleware('throttle:120,1');
    Route::post('onboarding/restart', [\App\Http\Controllers\OnboardingController::class, 'restart'])->name('onboarding.restart');
    Route::put('profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password')->middleware('throttle:6,1');

    // Telegram notifications: QR card status and unlink
    Route::get('telegram/link/status', [\App\Http\Controllers\TelegramLinkController::class, 'status'])->name('telegram.link.status')->middleware('throttle:60,1');
    Route::patch('telegram/link/phone', [\App\Http\Controllers\TelegramLinkController::class, 'phone'])->name('telegram.link.phone')->middleware('throttle:10,1');
    Route::delete('telegram/link',     [\App\Http\Controllers\TelegramLinkController::class, 'destroy'])->name('telegram.link.destroy');

    Route::get('two-factor',    [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('two-factor',   [TwoFactorController::class, 'confirm'])->name('two-factor.confirm')->middleware('throttle:5,1');
    Route::delete('two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
});

// ── Auth ──────────────────────────────────────────────────
Auth::routes(['verify' => false, 'confirm' => false]);

// ── Shared panel entry: sends each role to its own area ───
Route::get('/panel', fn () => redirect(auth()->user()->redirectPath()))
    ->middleware('auth')->name('panel');

// ── Language switcher ─────────────────────────────────────
Route::get('/lang/{lang}', function (string $lang) {
    if (in_array($lang, ['uz', 'ru', 'en'])) {
        if (auth()->check()) {
            auth()->user()->update(['lang' => $lang]);
        }
        session(['lang' => $lang]);
    }
    // Back to the previous page, but only on this site (the Referer header is attacker-controlled).
    $previous = url()->previous();
    $sameHost = parse_url($previous, PHP_URL_HOST) === request()->getHost();
    // ?lang= in the address would win over the language just chosen.
    $previous = rtrim(preg_replace('/([?&])lang=[^&#]*(&|(?=#)|$)/', '$1', $previous), '?&');
    return redirect()->to($sameHost ? $previous : route('home'));
})->name('lang.switch')->where('lang', 'uz|ru|en');

// ── Admin ─────────────────────────────────────────────────
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin', '2fa'])
    ->group(function () {

        Route::get('/', DashboardController::class)->name('dashboard');

        // Profile (redirects to shared profile route)
        Route::get('/profile', fn() => redirect()->route('profile.edit'))->name('profile');

        // Audit log
        // Cron tasks, message queue, Telegram bot
        Route::get('tasks', [\App\Http\Controllers\Admin\TaskMonitorController::class, 'index'])->name('tasks.index');
        Route::post('tasks/failed/{uuid}/retry', [\App\Http\Controllers\Admin\TaskMonitorController::class, 'retry'])->name('tasks.retry');
        Route::delete('tasks/failed/{uuid}', [\App\Http\Controllers\Admin\TaskMonitorController::class, 'forget'])->name('tasks.forget');

        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');

        // Claude AI assistant: switches, key, usage; bot test; writing helpers
        Route::get('ai',            [\App\Http\Controllers\Admin\AiController::class, 'edit'])->name('ai.edit');
        Route::put('ai',            [\App\Http\Controllers\Admin\AiController::class, 'update'])->name('ai.update');
        Route::post('ai/test',      [\App\Http\Controllers\Admin\AiController::class, 'test'])->middleware('throttle:20,1')->name('ai.test');
        Route::post('ai/generate',  [\App\Http\Controllers\Admin\AiController::class, 'generate'])->middleware('throttle:20,1')->name('ai.generate');
        Route::post('ai/kb-draft',  [\App\Http\Controllers\Admin\AiController::class, 'kbDraft'])->middleware('throttle:20,1')->name('ai.kb-draft');

        // Buyer requests across all dealers
        Route::get('leads', [\App\Http\Controllers\Admin\LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/{lead}', [\App\Http\Controllers\Admin\LeadController::class, 'show'])->name('leads.show');
        Route::patch('leads/{lead}', [\App\Http\Controllers\Admin\LeadController::class, 'update'])->name('leads.update');
        Route::get('customers', [\App\Http\Controllers\Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/export', [\App\Http\Controllers\Admin\CustomerController::class, 'export'])->name('customers.export');

        // Repair requests across all service centers
        Route::get('service',                   [\App\Http\Controllers\Admin\ServiceRequestController::class, 'index'])->name('service.index');
        Route::get('service/{service}/receipt', [\App\Http\Controllers\Admin\ServiceRequestController::class, 'receipt'])->name('service.receipt');

        // Partnership terms: versions, publish, who accepted
        Route::get('terms',                 [\App\Http\Controllers\Admin\PartnerTermController::class, 'index'])->name('terms.index');
        Route::get('terms/create',          [\App\Http\Controllers\Admin\PartnerTermController::class, 'create'])->name('terms.create');
        Route::post('terms',                [\App\Http\Controllers\Admin\PartnerTermController::class, 'store'])->name('terms.store');
        Route::get('terms/{term}/edit',     [\App\Http\Controllers\Admin\PartnerTermController::class, 'edit'])->name('terms.edit');
        Route::put('terms/{term}',          [\App\Http\Controllers\Admin\PartnerTermController::class, 'update'])->name('terms.update');
        Route::post('terms/{term}/publish', [\App\Http\Controllers\Admin\PartnerTermController::class, 'publish'])->name('terms.publish');
        Route::delete('terms/{term}',       [\App\Http\Controllers\Admin\PartnerTermController::class, 'destroy'])->name('terms.destroy');

        // Report: offers below the minimal price
        Route::get('price-floor', [\App\Http\Controllers\Admin\PriceFloorController::class, 'index'])->name('price-floor.index');

        // Geography
        Route::resource('countries',  CountryController::class);
        Route::resource('regions',    RegionController::class);
        Route::resource('cities',     CityController::class);

        // Catalog
        Route::resource('categories', CategoryController::class);
        Route::post(  'categories/{category}/parameters',                 [CategoryController::class, 'attachParameter'])->name('categories.parameters.attach');
        Route::delete('categories/{category}/parameters/{parameter}',     [CategoryController::class, 'detachParameter'])->name('categories.parameters.detach');
        Route::patch( 'categories/{category}/parameters/{parameter}/variant', [CategoryController::class, 'toggleParameterVariant'])->name('categories.parameters.toggle-variant');
        Route::resource('parameters', ParameterController::class);
        Route::resource('units', \App\Http\Controllers\Admin\UnitController::class)->except('show');
        Route::post(  'parameters/{parameter}/values',         [ParameterValueController::class, 'store'])->name('parameters.values.store');
        Route::put(   'parameters/{parameter}/values/{value}', [ParameterValueController::class, 'update'])->name('parameters.values.update');
        Route::delete('parameters/{parameter}/values/{value}', [ParameterValueController::class, 'destroy'])->name('parameters.values.destroy');
        Route::resource('products',   ProductController::class);
        Route::get('content-check', [\App\Http\Controllers\Admin\ContentChecklistController::class, 'index'])->name('checklist');
        Route::patch('content-check', [\App\Http\Controllers\Admin\ContentChecklistController::class, 'publish'])->name('checklist.publish');
        Route::patch('products/{product}/publish', [ProductController::class, 'publish'])->name('products.publish');
        Route::get('parts', [\App\Http\Controllers\Admin\PartController::class, 'index'])->name('parts.index');
        Route::get('parts/requests/{partRequest}', [\App\Http\Controllers\Admin\PartController::class, 'review'])->name('parts.review');
        Route::patch('parts/requests/{partRequest}/reject', [\App\Http\Controllers\Admin\PartController::class, 'reject'])->name('parts.reject');
        Route::get('products/{product}/leaflet', [\App\Http\Controllers\Admin\LeafletController::class, 'edit'])->name('products.leaflet.edit');
        Route::put('products/{product}/leaflet', [\App\Http\Controllers\Admin\LeafletController::class, 'update'])->name('products.leaflet.update');

        // File library
        Route::resource('drivers', \App\Http\Controllers\Admin\DriverController::class)->except('show');
        Route::delete('drivers/{driver}/file', [\App\Http\Controllers\Admin\DriverController::class, 'destroyFile'])->name('drivers.file.destroy');


        // Companies
        Route::get('companies/pending',             [CompanyController::class, 'pending'])->name('companies.pending');
        Route::patch('companies/{company}/approve', [CompanyController::class, 'approve'])->name('companies.approve');
        Route::delete('companies/{company}/logo', [CompanyController::class, 'destroyLogo'])->name('companies.logo.destroy');
        Route::post('companies/{company}/subscription-payments', [CompanyController::class, 'recordPayment'])->name('companies.subscription-payments.store');
        Route::get('billing',                              [\App\Http\Controllers\Admin\BillingController::class, 'index'])->name('billing.index');
        Route::get('billing/export',                       [\App\Http\Controllers\Admin\BillingController::class, 'export'])->name('billing.export');
        Route::put('billing/settings',                     [\App\Http\Controllers\Admin\BillingController::class, 'settings'])->name('billing.settings');
        Route::post('billing/invoices',                    [\App\Http\Controllers\Admin\BillingController::class, 'issue'])->name('billing.invoices.store');
        Route::get('billing/invoices/{invoice}',           [\App\Http\Controllers\Admin\BillingController::class, 'show'])->name('billing.invoices.show');
        Route::patch('billing/invoices/{invoice}/cancel',  [\App\Http\Controllers\Admin\BillingController::class, 'cancelInvoice'])->name('billing.invoices.cancel');
        Route::patch('billing/payments/{payment}/cancel',  [\App\Http\Controllers\Admin\BillingController::class, 'cancelPayment'])->name('billing.payments.cancel');
        Route::patch('companies/{company}/reject',  [CompanyController::class, 'reject'])->name('companies.reject');
        Route::patch('companies/{company}/service-request', [CompanyController::class, 'serviceRequest'])->name('companies.service-request');
        Route::patch('companies/{company}/vat-request', [CompanyController::class, 'vatRequest'])->name('companies.vat-request');
        // Companies come from the owners' sign-up, the admin does not create them.
        Route::controller(\App\Http\Controllers\Admin\CertificateController::class)->prefix('companies/{company}/certificates')->name('companies.certificates.')->group(function () {
            Route::post('/',               'store')->name('store');
            Route::get('{certificate}',    'file')->name('file');
            Route::delete('{certificate}', 'destroy')->name('destroy');
        });
        Route::resource('companies', CompanyController::class)->except(['create', 'store']);

        // Users
        Route::resource('users', UserController::class)->except('show');

        // UI Translations
        Route::get('translations',          [TranslationController::class, 'index'])->name('translations.index');
        Route::post('translations',         [TranslationController::class, 'store'])->name('translations.store');
        Route::post('translations/add-key', [TranslationController::class, 'addKey'])->name('translations.add-key');
        Route::delete('translations/key',   [TranslationController::class, 'destroyKey'])->name('translations.destroy-key');

        // Banners
        Route::resource('banners', BannerController::class);
        Route::patch('banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle');

        // Help articles (in-app hints for dealers)
        Route::resource('help', HelpController::class);

        // Knowledge base (public /support + chatbot)
        Route::resource('kb', KbController::class)->except('show');

        // Homepage content
        Route::get('homepage', [HomeContentController::class, 'edit'])->name('homepage.edit');
        Route::put('homepage', [HomeContentController::class, 'update'])->name('homepage.update');

        // Site settings (contacts, work time, analytics tokens)
        Route::get('settings',  [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings',  [SettingsController::class, 'update'])->name('settings.update');
        Route::put('usd-rate',  [SettingsController::class, 'updateRate'])->name('usd-rate.update');
        Route::patch('settings/notifications/{channel}', [SettingsController::class, 'notifications'])->whereIn('channel', ['telegram', 'mail'])->name('settings.notifications');
        Route::post('settings/telegram-webhook', [SettingsController::class, 'setTelegramWebhook'])->name('settings.telegram-webhook');

        // Platform statistics
        Route::get('statistics',        [\App\Http\Controllers\Admin\StatisticsController::class, 'index'])->name('statistics.index');
        Route::get('statistics/export', [\App\Http\Controllers\Admin\StatisticsController::class, 'export'])->name('statistics.export');

        // Messages of the manufacturer's representative
        Route::get('producer-messages',                  [\App\Http\Controllers\Admin\ProducerMessageController::class, 'index'])->name('producer-messages.index');
        Route::get('producer-messages/{message}',        [\App\Http\Controllers\Admin\ProducerMessageController::class, 'show'])->name('producer-messages.show');
        Route::patch('producer-messages/{message}',      [\App\Http\Controllers\Admin\ProducerMessageController::class, 'reply'])->name('producer-messages.reply');
        Route::get('producer-messages/{message}/file',   [\App\Http\Controllers\Producer\MessageController::class, 'file'])->name('producer-messages.file');

        // Telegram client messages (support inbox)
        Route::get('messages',           [ClientMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{user}',    [ClientMessageController::class, 'show'])->name('messages.show');
        Route::post('messages/{user}',   [ClientMessageController::class, 'reply'])->name('messages.reply');

        // Chatbot: unanswered questions + knowledge the admin teaches the bot
        Route::prefix('chatbot')->name('chatbot.')->controller(ChatbotController::class)->group(function () {
            Route::get('/',                              'index')->name('index');
            Route::get('questions/{question}',           'showQuestion')->name('questions.show');
            Route::post('questions/{question}',          'answerQuestion')->name('questions.answer');
            Route::delete('questions/{question}',        'destroyQuestion')->name('questions.destroy');
            Route::get('knowledge/create',               'createKnowledge')->name('knowledge.create');
            Route::post('knowledge',                     'storeKnowledge')->name('knowledge.store');
            Route::get('knowledge/{knowledge}/edit',     'editKnowledge')->name('knowledge.edit');
            Route::put('knowledge/{knowledge}',          'updateKnowledge')->name('knowledge.update');
            Route::delete('knowledge/{knowledge}',       'destroyKnowledge')->name('knowledge.destroy');
        });
    });

// ── Marketplace ───────────────────────────────────────────
// Onboarding (owner without a company yet)
Route::get('marketplace/telegram', [\App\Http\Controllers\TelegramLinkController::class, 'show'])->name('marketplace.telegram')->middleware(['auth', 'role:owner', '2fa']);
Route::prefix('marketplace')->name('marketplace.')->middleware(['auth', 'role:owner', '2fa', 'telegram.connected'])->group(function () {
    Route::get('onboarding',  [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('onboarding/company-info', [OnboardingController::class, 'companyInfo'])->name('onboarding.company-info')->middleware('throttle:15,1');
    Route::get('pending',     [OnboardingController::class, 'pending'])->name('pending');
});

// Partnership terms: reachable before acceptance (TermsAccepted redirects owners here)
Route::prefix('marketplace')->name('marketplace.')->middleware(['auth', 'role:owner,user', '2fa', 'telegram.connected', 'company.approved'])->group(function () {
    Route::get('terms',         [\App\Http\Controllers\Marketplace\TermsController::class, 'show'])->name('terms.show');
    Route::post('terms/accept', [\App\Http\Controllers\Marketplace\TermsController::class, 'accept'])->name('terms.accept');
});

// Marketplace main (owner + user, company must be approved and current terms accepted)
Route::prefix('marketplace')->name('marketplace.')->middleware(['auth', 'role:owner,user', '2fa', 'telegram.connected', 'company.approved', 'terms.accepted'])->group(function () {
    Route::get('/', MarketplaceDashboard::class)->name('dashboard');

    // Assortiment (owner + user)
    Route::get('assortiment',                        [AssortimentController::class, 'index'])->name('assortiment.index');
    Route::get('assortiment/create',                 [AssortimentController::class, 'create'])->name('assortiment.create');
    Route::get('assortiment/quote',                  [AssortimentController::class, 'quote'])->name('assortiment.quote')->middleware('throttle:120,1');
    Route::post('assortiment',                       [AssortimentController::class, 'store'])->name('assortiment.store');
    Route::get('assortiment/{companyProduct}/edit',  [AssortimentController::class, 'edit'])->name('assortiment.edit');
    Route::put('assortiment/{companyProduct}',       [AssortimentController::class, 'update'])->name('assortiment.update');
    Route::delete('assortiment/{companyProduct}',    [AssortimentController::class, 'destroy'])->name('assortiment.destroy');

    // Spare parts and accessories: catalog list, own suggestions, new part step by step
    Route::get('parts',        [\App\Http\Controllers\PartFlowController::class, 'index'])->name('parts.index');
    Route::get('parts/create', [\App\Http\Controllers\PartFlowController::class, 'create'])->name('parts.create');

    // Buyer requests (owner + users with the view_leads permission)
    Route::get('leads',                 [\App\Http\Controllers\Marketplace\LeadController::class, 'index'])->name('leads.index');
    Route::get('leads/{lead}',          [\App\Http\Controllers\Marketplace\LeadController::class, 'show'])->name('leads.show');
    Route::patch('leads/{lead}',        [\App\Http\Controllers\Marketplace\LeadController::class, 'update'])->name('leads.update');
    Route::post('leads/{lead}/accept',  [\App\Http\Controllers\Marketplace\LeadController::class, 'accept'])->name('leads.accept');

    // Repair requests (service centers; owner + users with manage_service)
    Route::get('service',                    [\App\Http\Controllers\Marketplace\ServiceController::class, 'index'])->name('service.index');
    Route::get('service/{service}',          [\App\Http\Controllers\Marketplace\ServiceController::class, 'show'])->name('service.show');
    Route::patch('service/{service}',        [\App\Http\Controllers\Marketplace\ServiceController::class, 'update'])->name('service.update');
    Route::post('service/{service}/accept',  [\App\Http\Controllers\Marketplace\ServiceController::class, 'accept'])->name('service.accept');
    Route::get('service/{service}/receipt',  [\App\Http\Controllers\Marketplace\ServiceController::class, 'receipt'])->name('service.receipt');

    // Team management — owner only
    Route::middleware('role:owner')->group(function () {
        Route::get('team',             [TeamController::class, 'index'])->name('team.index');
        Route::get('team/create',      [TeamController::class, 'create'])->name('team.create');
        Route::post('team',            [TeamController::class, 'store'])->name('team.store');
        Route::get('team/{user}/edit', [TeamController::class, 'edit'])->name('team.edit');
        Route::put('team/{user}',      [TeamController::class, 'update'])->name('team.update');
        Route::delete('team/{user}',   [TeamController::class, 'destroy'])->name('team.destroy');

        // Company profile
        Route::get('company',                         [MarketplaceCompanyController::class, 'show'])->name('company.show');
        Route::get('company/certificates/{certificate}', [MarketplaceCompanyController::class, 'certificate'])->name('company.certificates.file');
        Route::put('company',                         [MarketplaceCompanyController::class, 'update'])->name('company.update');
        Route::post('company/logo',                   [MarketplaceCompanyController::class, 'storeLogo'])->name('company.logo.store')->middleware('throttle:20,1');
        Route::delete('company/logo',                 [MarketplaceCompanyController::class, 'destroyLogo'])->name('company.logo.destroy');
        Route::post('company/vat-request',            [MarketplaceCompanyController::class, 'requestVatCheck'])->name('company.vat-request');

        // Subscription: bills and payments
        Route::get('billing',                    [\App\Http\Controllers\Marketplace\BillingController::class, 'index'])->name('billing.index');
        Route::get('billing/invoices/{invoice}', [\App\Http\Controllers\Marketplace\BillingController::class, 'show'])->name('billing.invoices.show');

        // Own USD rate with rounding (valid 3 days)
        Route::get('rate',    [\App\Http\Controllers\Marketplace\RateController::class, 'edit'])->name('rate.edit');
        Route::put('rate',    [\App\Http\Controllers\Marketplace\RateController::class, 'update'])->name('rate.update');
        Route::post('rate/preview', [\App\Http\Controllers\Marketplace\RateController::class, 'preview'])->name('rate.preview');
        Route::delete('rate', [\App\Http\Controllers\Marketplace\RateController::class, 'destroy'])->name('rate.destroy');

        // Company locations (list + modal form)
        Route::resource('locations', \App\Http\Controllers\Marketplace\LocationController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});

// ── Producer ──────────────────────────────────────────────
Route::prefix('producer')->name('producer.')->middleware(['auth', 'role:producer', '2fa'])->group(function () {
    Route::get('/', ProducerDashboard::class)->name('dashboard');

    // Serials
    Route::get('serials',         [SerialController::class, 'index'])->name('serials.index');
    Route::get('serials/import',  [SerialController::class, 'import'])->name('serials.import');
    Route::post('serials/import', [SerialController::class, 'store'])->name('serials.store');

    // Messages to the super admin: new products, spare parts, news
    Route::get('messages',  [\App\Http\Controllers\Producer\MessageController::class, 'index'])->name('messages.index');
    Route::post('messages', [\App\Http\Controllers\Producer\MessageController::class, 'store'])->name('messages.store')->middleware('throttle:10,1');
    Route::get('messages/{message}/file', [\App\Http\Controllers\Producer\MessageController::class, 'file'])->name('messages.file');
});

// ── Role-based catch-all redirects ────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/home', fn() => redirect(\App\Models\User::findOrFail(Auth::id())->redirectPath()))->name('home.redirect');
});

// ── Role switcher: anyone on local, only real admins elsewhere (see DevRoleSwitchController) ──
Route::post('/_dev/switch-role', \App\Http\Controllers\DevRoleSwitchController::class)->name('dev.switch-role');

// Unknown addresses go through the web middleware too, so the 404 page knows the visitor's language.
Route::any('{unknown}', fn () => abort(404))->where('unknown', '.*')->fallback()
    ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
