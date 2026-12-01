<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\CompanySettingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExpenseController as AdminExpenseController;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\Admin\FuelSettingController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\InvoicePdfController;
use App\Http\Controllers\Admin\NotificationPreferenceController;
use App\Http\Controllers\Admin\PasswordController as AdminPasswordController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\QuoteEditorController;
use App\Http\Controllers\Admin\QuotePdfController;
use App\Http\Controllers\Admin\ResetPasswordController;
use App\Http\Controllers\Admin\ServiceAddonController as AdminServiceAddonController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClientInvoiceController;
use App\Http\Controllers\ClientQuoteController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\LeadMagnetController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/areas', [LocationController::class, 'index'])->name('areas.index');
Route::get('/areas/{slug}', [LocationController::class, 'show'])->name('areas.show');

Route::get('/get-my-quote', function () {
    return view('quote');
});

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/faq', function () {
    return view('faq', ['clusters' => config('faq')]);
})->name('faq');

Route::post('/deposit-back-checklist', [LeadMagnetController::class, 'depositBackChecklist'])->name('lead-magnets.deposit-back-checklist');

Route::get('/book/availability', [BookingController::class, 'availability'])->name('booking.availability');
Route::post('/book/reserve', [BookingController::class, 'reserve'])->name('booking.reserve')->middleware('throttle:booking-reserve');
Route::get('/book', [BookingController::class, 'show'])->name('booking.show');

// Legacy per-service URLs — redirect into the single booking page with ?service=.
Route::get('/book/{service}', function (string $service) {
    return redirect()->route('booking.show', ['service' => $service], 301);
});

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
// Old checklist post, replaced by the move-out checklist on 2026-11-23.
Route::permanentRedirect('/blog/end-of-tenancy-cleaning-checklist-cape-town', '/blog/move-out-cleaning-checklist-cape-town');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/sitemap.xml', function () {
    $posts = collect(config('blog.posts'));
    $services = \App\Models\Service::orderBy('sort_order')->get(['slug', 'updated_at']);

    return response()
        ->view('sitemap', ['posts' => $posts, 'services' => $services])
        ->header('Content-Type', 'text/xml');
});

Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /quote/',
        'Disallow: /invoice/',
        '',
        'Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml',
    ];

    return response(implode("\n", $lines), 200)->header('Content-Type', 'text/plain');
});

Route::get('/llms.txt', function () {
    $base = rtrim(config('app.url'), '/');
    $areaCount = count(config('locations'));
    // Read from the real booking rules so this never claims days we don't take bookings on.
    $dayNames = [0 => 'Sundays', 1 => 'Mondays', 2 => 'Tuesdays', 3 => 'Wednesdays', 4 => 'Thursdays', 5 => 'Fridays', 6 => 'Saturdays'];
    $bookingDays = collect(\App\Models\Booking::BOOKABLE_DAYS)->map(fn ($d) => $dayNames[$d])->join(', ', ' and ');

    $lines = [
        '# SpringKleaners',
        '',
        '> Fully insured, background-checked residential and commercial cleaning company based in Parklands, Cape Town, serving the Cape Town Northern Suburbs, Milnerton, the Blaauwberg coast (Table View, Blouberg, Bloubergstrand, Big Bay) and parts of the Atlantic Seaboard. Published starting prices, free on-site inspections, and online booking for '.$bookingDays.'.',
        '',
        'Registration 2021/363748/07. Contact: bookings@springkleaners.co.za, +27 81 527 4711.',
        '',
        '## Services',
        '',
    ];

    foreach (\App\Support\Services::list() as $slug => $service) {
        $tagline = $service['tagline'] ?? '';
        $lines[] = "- [{$service['name']}]({$base}/services/{$slug}): {$tagline}";
    }

    $lines = array_merge($lines, [
        '',
        '## Areas served',
        '',
        "- [All {$areaCount} areas]({$base}/areas): Cleaning services across the Northern Suburbs, Milnerton, the Blaauwberg coast and the Atlantic Seaboard, area by area.",
        '',
        '## Guides',
        '',
        "- [Pricing & how-to guides]({$base}/blog): Real pricing breakdowns, checklists, and cleaning tips for Cape Town homes and businesses.",
        '',
        '## More',
        '',
        "- [Book online]({$base}/book): Instant quote and live-availability booking wizard.",
        "- [FAQ]({$base}/faq): Answers on pricing, trust/insurance, and per-service questions.",
        "- [About]({$base}/about): Who SpringKleaners is and how the company operates.",
    ]);

    return response(implode("\n", $lines), 200)->header('Content-Type', 'text/plain');
});

Route::post('/deploy/migrate', [DeployController::class, 'migrate']);

Route::get('/privacy-policy', function () {
    return view('legal.privacy');
})->name('privacy');

Route::get('/terms-of-service', function () {
    return view('legal.terms');
})->name('terms');

Route::get('/quote/{booking:accepted_token}', [ClientQuoteController::class, 'show'])->name('quote.show');
Route::post('/quote/{booking:accepted_token}/accept', [ClientQuoteController::class, 'accept'])->name('quote.accept');
Route::post('/quote/{booking:accepted_token}/decline', [ClientQuoteController::class, 'decline'])->name('quote.decline');

Route::get('/invoice/{booking:accepted_token}', [ClientInvoiceController::class, 'show'])->name('invoice.show');
Route::get('/invoice/{booking:accepted_token}/download', [ClientInvoiceController::class, 'download'])->name('invoice.download');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('login.attempt')->middleware('throttle:5,1');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('logout');

Route::get('/admin/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
Route::post('/admin/forgot-password', [ForgotPasswordController::class, 'send'])->name('password.email')->middleware('throttle:5,1');
Route::get('/admin/reset-password/{token}', [ResetPasswordController::class, 'show'])->name('password.reset');
Route::post('/admin/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:5,1');

Route::get('/admin/invite/{user}', [InvitationController::class, 'accept'])->name('admin.invite.accept')->middleware('signed');
Route::post('/admin/invite/{user}', [InvitationController::class, 'store'])->name('admin.invite.store')->middleware('signed');

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [AdminBookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [AdminBookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}', [AdminBookingController::class, 'update'])->name('bookings.update');
    Route::post('/bookings/{booking}/send-quote', [AdminBookingController::class, 'sendQuote'])->name('bookings.send-quote');
    Route::get('/bookings/{booking}/quote/edit', [QuoteEditorController::class, 'edit'])->name('bookings.quote.edit');
    Route::put('/bookings/{booking}/quote', [QuoteEditorController::class, 'update'])->name('bookings.quote.update');
    Route::delete('/bookings/{booking}/quote', [QuoteEditorController::class, 'reset'])->name('bookings.quote.reset');
    Route::get('/bookings/{booking}/quote-pdf', [QuotePdfController::class, 'download'])->name('bookings.quote-pdf');
    Route::get('/bookings/{booking}/quote-pdf/preview', [QuotePdfController::class, 'preview'])->name('bookings.quote-pdf.preview');
    Route::post('/bookings/{booking}/send-confirmation-email', [AdminBookingController::class, 'sendConfirmationEmail'])->name('bookings.send-confirmation-email');
    Route::post('/bookings/{booking}/send-thank-you-email', [AdminBookingController::class, 'sendThankYouEmail'])->name('bookings.send-thank-you-email');

    Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{booking}', [AdminInvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{booking}/mark-deposit-paid', [AdminInvoiceController::class, 'markDepositPaid'])->name('invoices.mark-deposit-paid');
    Route::post('/invoices/{booking}/mark-paid', [AdminInvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
    Route::post('/invoices/{booking}/send-email', [AdminInvoiceController::class, 'sendEmail'])->name('invoices.send-email');
    Route::get('/invoices/{booking}/pdf', [InvoicePdfController::class, 'download'])->name('invoices.pdf');
    Route::get('/invoices/{booking}/pdf/preview', [InvoicePdfController::class, 'preview'])->name('invoices.pdf.preview');

    Route::get('/clients', [AdminClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/search', [AdminClientController::class, 'search'])->name('clients.search');
    Route::get('/clients/{client}', [AdminClientController::class, 'show'])->name('clients.show');

    Route::get('/expenses', [AdminExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/create', [AdminExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [AdminExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{expense}/edit', [AdminExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [AdminExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [AdminExpenseController::class, 'destroy'])->name('expenses.destroy');

    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');

    Route::get('/password', [AdminPasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [AdminPasswordController::class, 'update'])->name('password.update');

    Route::get('/notifications', [NotificationPreferenceController::class, 'edit'])->name('notifications.edit');
    Route::put('/notifications', [NotificationPreferenceController::class, 'update'])->name('notifications.update');

    Route::get('/fuel-settings', [FuelSettingController::class, 'edit'])->name('fuel-settings.edit');
    Route::put('/fuel-settings', [FuelSettingController::class, 'update'])->name('fuel-settings.update');

    Route::middleware('admin')->group(function () {
        // Admin only: these details, including the bank account, are printed on every quote and invoice.
        Route::get('/company-settings', [CompanySettingController::class, 'edit'])->name('company-settings.edit');
        Route::put('/company-settings', [CompanySettingController::class, 'update'])->name('company-settings.update');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/resend-invite', [AdminUserController::class, 'resendInvite'])->name('users.resend-invite');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/services', [AdminServiceController::class, 'index'])->name('services.index');
        Route::get('/services/create', [AdminServiceController::class, 'create'])->name('services.create');
        Route::post('/services', [AdminServiceController::class, 'store'])->name('services.store');
        Route::get('/services/{service}/edit', [AdminServiceController::class, 'edit'])->name('services.edit');
        Route::put('/services/{service}', [AdminServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [AdminServiceController::class, 'destroy'])->name('services.destroy');

        Route::get('/service-addons/create', [AdminServiceAddonController::class, 'create'])->name('service-addons.create');
        Route::post('/service-addons', [AdminServiceAddonController::class, 'store'])->name('service-addons.store');
        Route::get('/service-addons/{serviceAddon}/edit', [AdminServiceAddonController::class, 'edit'])->name('service-addons.edit');
        Route::put('/service-addons/{serviceAddon}', [AdminServiceAddonController::class, 'update'])->name('service-addons.update');
        Route::delete('/service-addons/{serviceAddon}', [AdminServiceAddonController::class, 'destroy'])->name('service-addons.destroy');
    });
});
