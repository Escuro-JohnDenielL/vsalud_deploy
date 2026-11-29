<?php

// Patron Controller Related
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Patron\HomeController;
use App\Http\Controllers\Patron\FeedbackController;
use App\Http\Controllers\Patron\PaymentController;
use App\Http\Controllers\LandingController;

// Unified
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\CancellationController;

// Admin Controller Related
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\VenueController;
use App\Http\Controllers\Admin\AvailabilityController;
use App\Http\Controllers\Admin\AdminActivityController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\AdminManagementController;
use App\Http\Controllers\Admin\AdminPermissionController;
use App\Http\Controllers\Admin\FormBuilderController;
use App\Http\Controllers\Admin\CancellationController as AdminCancellationController;
use App\Http\Controllers\Admin\WaitlistController as AdminWaitlistController;
use App\Http\Controllers\WaitlistController;
use App\Models\Form;
use App\Models\Inquiry;
use Illuminate\Support\Facades\Log;

// Patron Routes
Route::name('patron.')->group(function () {
    // Home page
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Feedback
    Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback');
    Route::post('/feedback', [FeedbackController::class, 'store'])
        ->middleware('throttle:feedback')
        ->name('feedback.store');
    Route::post('/reviews', [FeedbackController::class, 'storeReview'])
        ->middleware('throttle:5,1')
        ->name('reviews.store');

    // Reservation form
    Route::get('/mreserve', [ReservationController::class, 'create'])->name('mreserve');
    Route::post('/mreserve', [ReservationController::class, 'store'])->name('mreserve.submit');
    Route::post('/agree', [ReservationController::class, 'acceptAgreement'])
        ->middleware('throttle:10,1')
        ->name('agree');
    // Payment (proof of receipt upload)
    Route::get('/payment', [PaymentController::class, 'index'])->name('payment');
    Route::get('/payment/bank-qr', [PaymentController::class, 'bankQr'])->name('bank-qr');
    Route::get('/payment/gcash-qr', [PaymentController::class, 'gcashQr'])->name('gcash-qr');
    // Route::post('/payment', [PaymentController::class, 'store'])->name('payment.store');

    // Placeholder views for other patron pages
    Route::get('/vreserve', [ReservationController::class, 'fetch_vreserve'])->name('vreserve');
    // Route::view('/vreserve', 'patron.vreserve')->name('vreserve');
    Route::view('/faq', 'patron.faq')->name('faq');
    Route::view('/guidelines', 'patron.guidelines')->name('guidelines');

    // Data Privacy Notice. Informational page linked from every form that
    // collects personal data; it never gates browsing.
    Route::view('/privacy', 'patron.privacy')->name('privacy');

    // Cancellation request
    Route::get('/cancel-reservation', [CancellationController::class, 'index'])->name('cancel-reservation');
});

// Patron cancellation (public routes, no auth required â€” ownership is proved by
// tracking code plus the booking email on every call, not by a numeric id)
Route::post('/cancel-reservation/lookup', [CancellationController::class, 'lookup'])
    ->middleware('throttle:cancel-lookup')
    ->name('cancel-reservation.lookup');
Route::post('/cancel-reservation/submit', [CancellationController::class, 'submit'])
    ->middleware('throttle:cancel-submit')
    ->name('cancel-reservation.submit');

// Waitlist (patron-facing)
Route::post('/waitlist/join', [WaitlistController::class, 'join'])
    ->middleware('throttle:waitlist-join')
    ->name('waitlist.join');

// Admin Authentication Routes (NO MIDDLEWARE - accessible to non-authenticated users)
Route::prefix('admin')->name('admin.')->group(function () {
    // Login (signup removed â€” accounts created via IT section only)
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

// MFA Routes (authenticated but before page permission check â€” MFA check happens inside)
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'auth.session'])->group(function () {
    // MFA Setup (first-time)
    Route::get('/mfa/setup', [\App\Http\Controllers\Admin\MfaController::class, 'showSetup'])->name('mfa.setup');
    Route::post('/mfa/setup', [\App\Http\Controllers\Admin\MfaController::class, 'setup'])->name('mfa.setup.submit');
    Route::post('/mfa/setup/send-otp', [\App\Http\Controllers\Admin\MfaController::class, 'sendSetupOtp'])->name('mfa.send-setup-otp');

    // MFA Challenge (during login)
    Route::get('/mfa/challenge', [\App\Http\Controllers\Admin\MfaController::class, 'showChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [\App\Http\Controllers\Admin\MfaController::class, 'challenge'])->name('mfa.challenge.submit');
    Route::post('/mfa/resend-otp', [\App\Http\Controllers\Admin\MfaController::class, 'resendOtp'])->name('mfa.resend-otp');

    // MFA management (from profile)
    Route::post('/mfa/disable', [\App\Http\Controllers\Admin\MfaController::class, 'disable'])->name('mfa.disable');
    Route::get('/mfa/trusted-devices', [\App\Http\Controllers\Admin\MfaController::class, 'trustedDevices'])->name('mfa.trusted-devices');
    Route::delete('/mfa/trusted-devices/{id}', [\App\Http\Controllers\Admin\MfaController::class, 'revokeDevice'])->name('mfa.revoke-device');
});

// Protected Admin Routes (WITH MIDDLEWARE - requires authentication + MFA + page permissions)
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'auth.session', 'mfa', 'page.permission'])->group(function () {
    // Admin Homepage
    Route::get('/home', [AdminHomeController::class, 'index'])->name('home');

    // Packages on Admin homepage
    Route::get('/packages', [PackageController::class, 'index']);
    Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
    Route::put('/packages/{package}', [PackageController::class, 'update']);
    Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');

    // Venue galleries. Photos live on the venue (one copy) and are reused by
    // every package bound to it â€” packages never store villa photos.
    Route::get('/venues', [VenueController::class, 'index'])->name('venues');
    Route::post('/venues', [VenueController::class, 'store'])->name('venues.store');
    Route::put('/venues/{venue}', [VenueController::class, 'update'])->name('venues.update');
    Route::delete('/venues/{venue}', [VenueController::class, 'destroy'])->name('venues.destroy');
    Route::post('/venues/{venue}/photos', [VenueController::class, 'storePhotos'])->name('venues.photos.store');
    Route::delete('/venues/{venue}/photos', [VenueController::class, 'destroyPhotos'])->name('venues.photos.bulk-destroy');
    Route::delete('/venues/photos/{photo}', [VenueController::class, 'destroyPhoto'])->name('venues.photos.destroy');
    Route::post('/venues/photos/{photo}/cover', [VenueController::class, 'makeCover'])->name('venues.photos.cover');

    // Inquiry
    Route::get('/inquiry', [InquiryController::class, 'index'])->name('inquiry');
    Route::post('/inquiries/{id}/update-status', [InquiryController::class, 'updateStatusAjax'])
        ->name('inquiries.update-status');
    Route::post('/inquiry', [InquiryController::class, 'store'])->name('inquiry.store');

    // AI-assisted reply draft (Google Gemini) â€” max 10 requests per minute
    Route::post('/inquiries/draft-reply', [InquiryController::class, 'draftReply'])
        ->name('inquiries.draft-reply')
        ->middleware('throttle:10,1');

    // Feedback
    Route::get('/feedback', [AdminFeedbackController::class, 'index'])->name('feedback');
    Route::delete('/feedback', [AdminFeedbackController::class, 'bulkDestroy'])->name('feedback.bulk-destroy');
    Route::delete('/feedback/{id}', [AdminFeedbackController::class, 'destroy'])->name('feedback.destroy');
    Route::patch('/reviews/{review}/approval', [AdminFeedbackController::class, 'setReviewApproval'])->name('reviews.approval');

    // Availability for the calendar on admin making inquiry/reservation
    Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');
    Route::post('/availability', [AvailabilityController::class, 'toggle'])->name('availability.toggle');
    Route::post('/availability/remove-override', [AvailabilityController::class, 'removeOverride'])->name('availability.remove-override');

    // Admin creates reservation (inquiry form)
    Route::get('/reserve', [ReservationController::class, 'create'])->name('reserve.create');
    Route::post('/reserve', [ReservationController::class, 'store'])->name('reserve.store');

    // Activity Log for Admin Profile
    Route::get('/activities', [AdminActivityController::class, 'index'])->name('activities');
    Route::post('activities/store', [AdminActivityController::class, 'store'])->name('activities.store');

    // Profile editing and saving
    Route::view('/profile', 'admin.profile')->name('profile');
    Route::post('profile/update', [AdminProfileController::class, 'update'])->name('profile.update');

    // For change password (step 1: send email code)
    Route::post('profile/send-reset-code', [AdminProfileController::class, 'sendPasswordResetCode'])
        ->name('password.send-code')
        ->middleware(['auth.session', 'throttle:admin-password-code']);

    // For change password (step 2: verify code & update)
    Route::post('profile/change-password', [AdminProfileController::class, 'changePassword'])
        ->name('password.change')
        ->middleware(['auth.session', 'throttle:admin-password-change']);

    // All activities of Admin in the reports tab
    Route::get('/dashboard-activities', [AdminActivityController::class, 'allActivities'])->name('activities.all');

    // Everything the Report Dashboard needs in one request (KPIs + all charts).
    // The per-chart routes below are kept for direct/API use, but the dashboard
    // itself no longer calls them one by one.
    Route::get('/report-data', [AdminHomeController::class, 'getReportData'])->name('report.data');

    // Inquiry Data on Report Tab
    Route::get('/inquiry-data', [AdminHomeController::class, 'getInquiryData'])->name('inquiry.data');

    // Reservation Data on Report Tab
    Route::get('/reservation-data', [AdminHomeController::class, 'getReservationData'])->name('reservation.data');

    // Theme Data on Report Tab
    Route::get('/theme-data', [AdminHomeController::class, 'getThemeData'])->name('theme.data');

    // Inquiry Category on Report Tab
    Route::get('/event-type-data', [AdminHomeController::class, 'getEventTypeData'])->name('event-type.data');

    // Reserve Logs - FIXED ROUTES
    Route::get('/reserve-logs', [AdminReservationController::class, 'showReservationLogs'])->name('reserve-logs');
    Route::get('/reserve-logs/export', [AdminReservationController::class, 'exportLogs'])->name('reserve-logs.export');

    // API routes for reservation management (for AJAX calls)
    Route::get('/reservations/{id}', [AdminReservationController::class, 'getReservation'])->name('reservations.show');
    Route::patch('/reservations/{id}/total', [AdminReservationController::class, 'updateTotal'])->name('reservations.total');
    Route::patch('/reservations/{id}/status', [AdminReservationController::class, 'updateStatus'])->name('reservations.status');
    Route::delete('/reservations/{id}', [AdminReservationController::class, 'deleteReservation'])->name('reservations.delete');

    // Payment status management
    Route::patch('/payments/{payment}/status', [\App\Http\Controllers\Admin\PaymentStatusController::class, 'update'])->name('payments.status');

    // AI-assisted Event Brief for a reservation (Google Gemini) â€” max 10 requests per minute
    Route::post('/reservations/{id}/ai-brief', [AdminReservationController::class, 'aiBrief'])
        ->name('reservations.ai-brief')
        ->middleware('throttle:10,1');

    // Payment settings (admin-editable)
    Route::get('/payment-settings', [\App\Http\Controllers\Admin\PaymentSettingsController::class, 'index'])->name('payment-settings');
    Route::post('/payment-settings', [\App\Http\Controllers\Admin\PaymentSettingsController::class, 'update'])->name('payment-settings.update');

    // Report page
    Route::view('/report', 'admin.report')->name('report');

    // Downloadable summary of the report dashboard (same period as the page)
    Route::get('/report/export', [AdminHomeController::class, 'exportSummary'])->name('report.export');

    Route::post('/send-reply', [ReservationController::class, 'sendReply']);

    // Cancellation requests (admin)
    Route::get('/cancellations', [AdminCancellationController::class, 'index'])->name('cancellations');
    Route::post('/cancellations/{id}/approve', [AdminCancellationController::class, 'approve'])->name('cancellations.approve');
    Route::post('/cancellations/{id}/deny', [AdminCancellationController::class, 'deny'])->name('cancellations.deny');

    // Waitlist (admin, read-only)
    Route::get('/waitlist', [AdminWaitlistController::class, 'index'])->name('waitlist');

    // Payment Logs (admin)
    Route::get('/payment-logs', [\App\Http\Controllers\Admin\PaymentLogsController::class, 'index'])->name('payment-logs');

    // Stream a payment receipt (image/PDF) from the storage disk â€” Railway-safe
    // (does not depend on the public/storage symlink). Admin auth + MFA required.
    Route::get('/receipts/{payment}', [\App\Http\Controllers\Admin\PaymentLogsController::class, 'showReceipt'])->name('receipts.show');

    // Incident Logs (admin)
    Route::get('/incident-logs', [\App\Http\Controllers\Admin\IncidentLogController::class, 'index'])->name('incident-logs');
    Route::post('/incident-logs', [\App\Http\Controllers\Admin\IncidentLogController::class, 'store'])->name('incident-logs.store');
    Route::get('/incident-logs/{id}', [\App\Http\Controllers\Admin\IncidentLogController::class, 'show'])->name('incident-logs.show');
    Route::post('/incident-logs/{id}', [\App\Http\Controllers\Admin\IncidentLogController::class, 'update'])->name('incident-logs.update');
    Route::delete('/incident-logs/{id}', [\App\Http\Controllers\Admin\IncidentLogController::class, 'destroy'])->name('incident-logs.destroy');

    // Audit Logs (admin) â€” read-only trail of every admin action.
    // Page access is granted through the 'audit-logs' page permission.
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    Route::get('/audit-logs/{log}', [AuditLogController::class, 'show'])->name('audit-logs.show');
});

// Logout Route (accessible to authenticated users)
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

Route::post('/fetch-reservation', [ReservationController::class, 'fetchReservation'])->middleware('throttle:20,1')->name('fetch.reservation');

// Public venue availability for the "Venues on <date>" panel on the patron and
// admin Make Reservation pages. Venue name, period and occupied flag only.
Route::get('/venue-availability', [\App\Http\Controllers\VenueAvailabilityController::class, 'index'])
    ->middleware('throttle:venue-availability')
    ->name('venue.availability');

Route::post('/submit-payment', [PaymentController::class, 'store'])
    ->middleware('throttle:payment-submit')
    ->name('payment.store');

Route::get('/calendar/availability', function () {
    // The scheduler that would run the waitlist expiry every minute is not
    // started by the deploy scripts, so the calendars also drive the sweep.
    // WaitlistService holds it to one run every five minutes. Run it AFTER the
    // response is flushed: the sweep can send mail over HTTPS, and the calendar
    // must not wait for it. A cache or mail failure must never take the
    // calendar down with it.
    defer(function () {
        try {
            app(\App\Services\WaitlistService::class)->sweepExpiredNotifications();
        } catch (\Throwable $e) {
            Log::warning('Waitlist: calendar sweep skipped: ' . $e->getMessage());
        }
    });

    // Same reason as the waitlist sweep: no scheduler process is started by
    // the deploy scripts. Each command is still held to one run per hour.
    defer(function () {
        try {
            app(\App\Support\LazyScheduler::class)->runDueTasks();
        } catch (\Throwable $e) {
            Log::warning('Lazy scheduler: calendar trigger skipped: ' . $e->getMessage());
        }
    });

    return response()->json(app(\App\Services\AvailabilityService::class)->calendarPayload());
});

// Landing Page
Route::get('/', LandingController::class)->name('landing');

// Search engine metadata. Both are generated per request so the sitemap and
// robots.txt always use the host the site is deployed on.
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');

// IT Management (super_admin only â€” inside admin guard)
Route::prefix('admin/it')->name('admin.it.')->middleware(['auth:admin', 'role.admin:super_admin'])->group(function () {
    Route::get('/dashboard', [AdminManagementController::class, 'index'])->name('dashboard');
    Route::post('/store', [AdminManagementController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [AdminManagementController::class, 'edit'])->name('edit');
    Route::post('/update/{id}', [AdminManagementController::class, 'update'])->name('update');
    Route::post('/deactivate/{id}', [AdminManagementController::class, 'deactivate'])->name('deactivate');
    Route::post('/restore/{id}', [AdminManagementController::class, 'restore'])->name('restore');
    Route::delete('/force-delete/{id}', [AdminManagementController::class, 'forceDelete'])->name('force-delete');

    // Permissions Management
    Route::get('/permissions/{id}', [AdminPermissionController::class, 'edit'])->name('permissions');
});

// Form Builder (super_admin only â€” separate from IT Management)
Route::prefix('admin/forms')->name('admin.forms.')->middleware(['auth:admin', 'role.admin:super_admin'])->group(function () {
    Route::get('/', [FormBuilderController::class, 'index'])->name('index');
    Route::get('/{form}/edit', [FormBuilderController::class, 'edit'])->name('edit');
    Route::post('/{form}/fields', [FormBuilderController::class, 'addField'])->name('fields.store');
    Route::put('/{form}/fields/{field}', [FormBuilderController::class, 'updateField'])->name('fields.update');
    Route::delete('/{form}/fields/{field}', [FormBuilderController::class, 'deleteField'])->name('fields.destroy');
    Route::post('/{form}/fields/reorder', [FormBuilderController::class, 'reorderFields'])->name('fields.reorder');
    Route::get('/{form}/preview', [FormBuilderController::class, 'preview'])->name('preview');
    Route::post('/{form}/publish', [FormBuilderController::class, 'publish'])->name('publish');
});

// Permissions API routes (super_admin only â€” outside admin it group but still gated by role)
Route::prefix('admin/permissions')->name('admin.permissions.')->middleware(['auth:admin', 'role.admin:super_admin'])->group(function () {
    Route::post('/{id}/update', [AdminPermissionController::class, 'update'])->name('update');
    Route::post('/{id}/preset', [AdminPermissionController::class, 'applyPreset'])->name('preset');
});
// -------------------------------------------------------------------
// Generic fallback route named 'login' â€” used by Authenticate middleware
// when no specific guard is matched
// -------------------------------------------------------------------
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');



// -------------------------------------------------------------------
// TEMPORARY deploy diagnostic (token-gated). Reports why the landing
// page fails in production and can apply the reviews migration on
// demand. Remove this block once the Railway 500 is resolved.
// -------------------------------------------------------------------
Route::get('/__diag/{token}', function (string $token) {
    abort_unless(hash_equals('vsdiag-8f2a1c9b47d6e305', $token), 404);

    $report = [
        'env' => config('app.env'),
        'debug' => (bool) config('app.debug'),
        'php' => PHP_VERSION,
        'app_key_set' => config('app.key') !== '',
    ];

    try {
        $report['tables'] = [
            'reviews' => \Illuminate\Support\Facades\Schema::hasTable('reviews'),
            'venues' => \Illuminate\Support\Facades\Schema::hasTable('venues'),
            'venue_photos' => \Illuminate\Support\Facades\Schema::hasTable('venue_photos'),
            'venue_rates' => \Illuminate\Support\Facades\Schema::hasTable('venue_rates'),
            'inquiry' => \Illuminate\Support\Facades\Schema::hasTable('inquiry'),
        ];
        $report['migrations'] = \Illuminate\Support\Facades\DB::table('migrations')
            ->whereIn('migration', [
                '2026_11_26_000001_create_reviews_table',
                '2026_11_27_000001_backfill_payment_settings_permission',
            ])->pluck('migration')->values();
        $report['inquiry_id_type'] = \Illuminate\Support\Facades\DB::selectOne(
            "select column_type from information_schema.columns where table_schema = database() and table_name = 'inquiry' and column_name = 'inquiry_id'"
        )->column_type ?? null;
    } catch (\Throwable $e) {
        $report['db_error'] = get_class($e) . ': ' . $e->getMessage();
    }

    if (request()->boolean('migrate') && ($report['tables']['reviews'] ?? false) === false) {
        try {
            \Illuminate\Support\Facades\Artisan::call('migrate', [
                '--force' => true,
                '--path' => 'database/migrations/2026_11_26_000001_create_reviews_table.php',
            ]);
            $report['migrate'] = trim(\Illuminate\Support\Facades\Artisan::output());
        } catch (\Throwable $e) {
            $report['migrate_error'] = get_class($e) . ': ' . $e->getMessage();
        }
    }

    try {
        app(\App\Http\Controllers\LandingController::class)()->render();
        $report['landing'] = 'ok (controller and view rendered)';
    } catch (\Throwable $e) {
        $report['landing_error'] = [
            'class' => get_class($e),
            'message' => $e->getMessage(),
            'at' => $e->getFile() . ':' . $e->getLine(),
            'sql' => $e instanceof \Illuminate\Database\QueryException ? $e->getSql() : null,
        ];
    }

    return response()->json($report, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});
