<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\SchemeController;
use App\Http\Controllers\Web\AddschemeController;
use App\Http\Controllers\Web\EditschemeController;
use App\Http\Controllers\Web\UserReportController;
use App\Http\Controllers\Web\CustomerSchemeController;
use App\Http\Controllers\Web\SchemeinfoController;
use App\Http\Controllers\Web\UserPaymentReportController;
use App\Http\Controllers\Web\ExchangeApprovalController;
use App\Http\Controllers\Web\GoldRateController;
use App\Http\Controllers\Web\WebsiteSettingsController;
use App\Http\Controllers\Web\AdminManagementController;
use App\Http\Controllers\Web\CustomerManagementController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\GoldenFamilyCustomerController;
use App\Http\Controllers\Web\GoldenFamilyDashboardController;
use App\Http\Controllers\Web\GoldenFamilyMemberController;
use App\Http\Controllers\Web\GoldenFamilyPurchaseController;
use App\Http\Controllers\Web\GoldenFamilyLedgerController;
use App\Http\Controllers\Web\GoldenFamilyRedemptionRuleController;
use App\Http\Controllers\Web\GoldenFamilyRedemptionController;
use App\Http\Controllers\Web\GoldenFamilySettingController;
use App\Http\Controllers\Web\GoldenFamilyReportController;
use Illuminate\Support\Facades\Http;

// =====================
// FRONTEND
// =====================
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('gold-rate', [HomeController::class, 'goldRate'])->name('gold-rate');

// =====================
// LOCAL-ONLY UPI INTENT TEST PAGE
// =====================
// Registered only in the local environment — never exists in production.
// Pure display/testing page: no order creation, no Razorpay call, no
// payment/customer record is touched. See config('services.local_upi_test').
if (app()->environment('local')) {
    Route::get('local-upi-test', function () {
        return view('local-upi-test', [
            'payeeName' => config('services.local_upi_test.payee_name'),
            'vpa' => config('services.local_upi_test.vpa'),
            'amount' => '1.00',
        ]);
    })->name('local-upi-test');
}

// =====================
// ADMIN
// =====================

Route::prefix('admin')->name('admin.')->group(function () {

    // =====================
    // AUTH (NO MIDDLEWARE)
    // =====================
    Route::get('login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('login', [LoginController::class, 'doLogin'])->name('login.submit');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    // =====================
    // PROTECTED ROUTES
    // =====================
    Route::middleware('admin.auth')->group(function () {

        // Dashboard (view is shared; it also updates gold/silver rate fields,
        // so saving it is gated to Super Admin alongside Daily Rates below)
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Website Settings
        Route::get('website-settings', [WebsiteSettingsController::class, 'index'])->name('settings');
        Route::put('website-settings', [WebsiteSettingsController::class, 'update'])->name('settings.update');

        // Payment Notifications — shared by Super Admin and Admin alike
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

        // Schemes — list/view is shared; create/edit is Super Admin only
        Route::get('schemes', [SchemeController::class, 'index'])->name('schemes');
        Route::get('admin/schemes/{id}/view', [SchemeinfoController::class, 'show'])->name('schemes.view');

        // Reports
        Route::get('reports/users', [UserReportController::class, 'index'])->name('users');
        Route::post('users/status', [UserReportController::class, 'updateStatus'])->name('users.toggle-status');
        Route::get('/customer-schemes', [CustomerSchemeController::class, 'index'])->name('customer.schemes');
        Route::get('users/{id}/profile', [UserReportController::class, 'profile'])->name('reports.profile');
        Route::get('/payment-history', [UserPaymentReportController::class, 'index'])->name('reports.payment-history');
        Route::post('pay-by-shop', [CustomerSchemeController::class, 'payByShop'])->name('payByShop');

        // Customer Management — walk-in customer onboarding (Admin + Super Admin)
        Route::get('customers/create', [CustomerManagementController::class, 'create'])->name('customers.create');
        Route::post('customers', [CustomerManagementController::class, 'store'])->name('customers.store');
        Route::get('customers/enroll', [CustomerSchemeController::class, 'enrollForm'])->name('customers.enroll.form');
        Route::post('customers/enroll', [CustomerSchemeController::class, 'enrollStore'])->name('customers.enroll.store');
        Route::get('customers/cash-payment', [CustomerSchemeController::class, 'cashPaymentForm'])->name('customers.cash-payment.form');

        // Unified Add Payment screen (Cash + UPI in one form) — the single
        // staff-facing entry point; it posts to payByShop()/upiPaymentStore() below.
        Route::get('payments/add', [CustomerSchemeController::class, 'addPaymentForm'])->name('payments.add.form');

        // UPI payment entry — recording only; verification/reject below is Admin + Super Admin
        Route::get('customers/upi-payment', [CustomerSchemeController::class, 'upiPaymentForm'])->name('customers.upi-payment.form');
        Route::post('upi-payment', [CustomerSchemeController::class, 'upiPaymentStore'])->name('upiPaymentStore');
        Route::get('upi-verifications', [CustomerSchemeController::class, 'upiVerificationQueue'])->name('upi.verifications');
        Route::post('upi-payments/{id}/approve', [CustomerSchemeController::class, 'approveUpiPayment'])->name('upi.approve');
        Route::post('upi-payments/{id}/reject', [CustomerSchemeController::class, 'rejectUpiPayment'])->name('upi.reject');
        Route::get('upi-payments/{id}/resubmit', [CustomerSchemeController::class, 'resubmitUpiForm'])->name('upi.resubmit.form');
        Route::post('upi-payments/{id}/resubmit', [CustomerSchemeController::class, 'resubmitUpiStore'])->name('upi.resubmit.store');

        // Exchange Approval — viewing the queue is shared; approving/rejecting is Super Admin only
        Route::get('exchange-approval', [ExchangeApprovalController::class, 'index'])->name('exchange.approval');

        // Mobile App Banners — the four banner images are Admin + Super Admin
        // (logo/splash and the public 22K/24K/Silver rates remain Super Admin
        // only below, via dashboard.update / dashboard.rates.update).
        Route::put('dashboard/banners', [DashboardController::class, 'updateBanners'])->name('dashboard.banners.update');

        // =====================
        // SUPER ADMIN ONLY
        // =====================
        Route::middleware('role:super_admin')->group(function () {

            // Daily Rates Management (independent Gold 22K, Gold 24K, Silver)
            Route::get('rates', [GoldRateController::class, 'index'])->name('rates');
            Route::post('rates/gold-22k', [GoldRateController::class, 'updateGold22k'])->name('rates.gold22k.update');
            Route::post('rates/gold-24k', [GoldRateController::class, 'updateGold24k'])->name('rates.gold24k.update');
            Route::post('rates/silver', [GoldRateController::class, 'updateSilver'])->name('rates.silver.update');

            // Mobile App Rates & Banner — consolidated public rates (22K/24K/Silver)
            // plus banner/logo images; wallet-credit selling price is separate.
            Route::put('dashboard/rates', [DashboardController::class, 'updateRates'])->name('dashboard.rates.update');
            Route::put('dashboard/siteinfo', [DashboardController::class, 'update'])->name('dashboard.update');
            Route::put('dashboard/selling-price', [DashboardController::class, 'updateSellingPrice'])->name('dashboard.sellingprice.update');

            // Scheme create / edit / activate-deactivate
            Route::get('schemes/add', [AddschemeController::class, 'index'])->name('schemes.add');
            Route::post('schemes/store', [AddschemeController::class, 'store'])->name('schemes.store');
            Route::get('schemes/edit/{id}', [EditschemeController::class, 'edit'])->name('schemes.edit');
            Route::put('schemes/update/{id}', [EditschemeController::class, 'update'])->name('schemes.update');

            // Exchange approval/rejection
            Route::post('exchange-approve/{id}', [ExchangeApprovalController::class, 'approve'])->name('exchange.approve');
            Route::post('exchange-reject/{id}', [ExchangeApprovalController::class, 'reject'])->name('exchange.reject');

            // Cash payment verification
            Route::post('payments/{id}/verify', [CustomerSchemeController::class, 'verifyPayment'])->name('payments.verify');

            // Admin account management
            Route::get('admins', [AdminManagementController::class, 'index'])->name('admins');
            Route::post('admins', [AdminManagementController::class, 'store'])->name('admins.store');
            Route::post('admins/{id}/status', [AdminManagementController::class, 'updateStatus'])->name('admins.toggle-status');
        });

        // =====================
        // GOLDEN FAMILY CLUB (GFC)
        // =====================
        Route::prefix('gfc')->name('gfc.')->group(function () {

            Route::get('/', [GoldenFamilyDashboardController::class, 'index'])->name('dashboard');
            Route::get('reports', [GoldenFamilyDashboardController::class, 'reports'])->name('reports');
            Route::get('reports/export', [GoldenFamilyDashboardController::class, 'exportPurchases'])->name('reports.export');
            Route::get('reports/members', [GoldenFamilyReportController::class, 'members'])->name('reports.members');
            Route::get('reports/members/export', [GoldenFamilyReportController::class, 'exportMembers'])->name('reports.members.export');

            // GFC's own, independent customer management — Admin + Super Admin
            Route::get('customers', [GoldenFamilyCustomerController::class, 'index'])->name('customers');
            Route::get('customers/create', [GoldenFamilyCustomerController::class, 'create'])->name('customers.create');
            Route::post('customers', [GoldenFamilyCustomerController::class, 'store'])->name('customers.store');
            Route::get('customers/{id}', [GoldenFamilyCustomerController::class, 'show'])->name('customers.show');
            Route::get('customers/{id}/edit', [GoldenFamilyCustomerController::class, 'edit'])->name('customers.edit');
            Route::put('customers/{id}', [GoldenFamilyCustomerController::class, 'update'])->name('customers.update');
            Route::post('customers/{id}/status', [GoldenFamilyCustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

            // Membership management — created only from a customer's profile; Admin + Super Admin
            Route::get('members', [GoldenFamilyMemberController::class, 'index'])->name('members');
            Route::post('members', [GoldenFamilyMemberController::class, 'store'])->name('members.store');
            Route::post('members/{id}/status', [GoldenFamilyMemberController::class, 'updateStatus'])->name('members.toggle-status');

            // Purchase management — Admin + Super Admin
            Route::get('purchases/create', [GoldenFamilyPurchaseController::class, 'create'])->name('purchases.create');
            Route::post('purchases', [GoldenFamilyPurchaseController::class, 'store'])->name('purchases.store');

            // Points ledger — Admin + Super Admin
            Route::get('ledger', [GoldenFamilyLedgerController::class, 'index'])->name('ledger');
            Route::get('ledger/export', [GoldenFamilyLedgerController::class, 'export'])->name('ledger.export');

            // Redemption rule configuration — Admin + Super Admin
            Route::get('redemption-rules', [GoldenFamilyRedemptionRuleController::class, 'index'])->name('redemption-rules');
            Route::post('redemption-rules', [GoldenFamilyRedemptionRuleController::class, 'store'])->name('redemption-rules.store');
            Route::put('redemption-rules/{id}', [GoldenFamilyRedemptionRuleController::class, 'update'])->name('redemption-rules.update');
            Route::post('redemption-rules/{id}/status', [GoldenFamilyRedemptionRuleController::class, 'toggleStatus'])->name('redemption-rules.toggle-status');

            // Actual points redemption — Admin + Super Admin (both process it)
            Route::get('redemption', [GoldenFamilyRedemptionController::class, 'create'])->name('redemption.create');
            Route::post('redemption', [GoldenFamilyRedemptionController::class, 'store'])->name('redemption.store');
            Route::get('redemption/member/{member}', [GoldenFamilyRedemptionController::class, 'memberInfo'])->name('redemption.member-info');

            // Global reward percentage — Super Admin only, enforced here AND
            // again inside the controller (not by hiding the sidebar link alone).
            Route::middleware('role:super_admin')->group(function () {
                Route::get('settings', [GoldenFamilySettingController::class, 'index'])->name('settings');
                Route::put('settings', [GoldenFamilySettingController::class, 'update'])->name('settings.update');
            });
        });

        // push notification
Route::get('push-notification',
    [DashboardController::class, 'pushNotificationForm']
)->name('push.notification');

Route::post('send-push',
    [DashboardController::class, 'sendPush']
)->name('send.push');
    });
});
Route::get('/test-fcm', function () {

    $tokens = [
        "e11Ko3shS_2cDyffEEqiS7:APA91bG-lOzACKIXqyEXwYaBFOZKnYyOG8-BQw62VG0HBhsAtlE02x7tb3Jr33GDAYc8KUVtJH3GAbhXGcmSM7ScqNYUMPbNFlsEMocoxECsNmKkmPS6h_A"
    ];

    $responses = App\Services\FirebaseService::send(
        $tokens,
        "Test Notification",
        "Hello 🚀 Firebase test from Laravel!"
    );

    return $responses;
});