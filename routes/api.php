<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\UserAuthController;
use App\Http\Controllers\Api\GoldenFamilyCustomerApiController;

Route::post('/admin/login', [AdminAuthController::class, 'login']);
Route::post('auth/check-mobile', [UserAuthController::class, 'checkMobile']);
Route::post('auth/resend-otp', [UserAuthController::class, 'sendOtp']);
Route::post('auth/verify-otp', [UserAuthController::class, 'verifyOtp']);
Route::post('auth/signup', [UserAuthController::class, 'signup']);
Route::post('user/upload-images', [UserAuthController::class, 'uploadDocuments']);
Route::post('user/profile-update', [UserAuthController::class, 'addProfile']);
Route::put('profile/update', [UserAuthController::class, 'updateProfile']);
Route::put('nominee/update', [UserAuthController::class, 'updateNominee']);
Route::put('update/userDetails', [UserAuthController::class, 'updateuserProfile']);
Route::post('user/getuser', [UserAuthController::class, 'getProfile']);
Route::post('/schemes', [UserAuthController::class, 'scheme']);
Route::post('/get_scheme', [UserAuthController::class, 'getSchemeById']);
Route::get('/gold-rate', [UserAuthController::class, 'getRates']);
Route::post('/join_scheme', [UserAuthController::class, 'joinScheme']);
Route::post('/my-schemes', [UserAuthController::class, 'mySchemes']);
Route::post('/myschemesById', [UserAuthController::class, 'mySchemeById']);
Route::post('closeScheme', [UserAuthController::class, 'closeScheme']);
Route::post('razorpay/order', [UserAuthController::class, 'getOrderId']);
Route::post('razorpay/createorderid', [UserAuthController::class, 'getInstallmentOrderId']);
Route::post('razorpay/verify', [UserAuthController::class, 'verifyPayment']);
Route::post('razorpay/fee-preview', [UserAuthController::class, 'previewPaymentFees']);
Route::post('payment-history', [UserAuthController::class, 'paymentHistory']);
Route::post('availableSchemes', [UserAuthController::class, 'availableSchemes']);
Route::post('/myexchangeschemesById', [UserAuthController::class, 'myExchangeSchemeById']);
Route::post('/join_exchange_scheme', [UserAuthController::class, 'joinExchangeScheme']);
Route::post('save-device-token', [UserAuthController::class, 'saveDeviceToken']);

// Golden Family Club — customer-facing. The only authenticated routes in
// this file: every GFC method resolves the member from the bearer token's
// own identity, never from a request parameter. See
// AuthenticateCustomerToken and GoldenFamilyCustomerApiController.
Route::middleware('customer.auth')->prefix('gfc')->group(function () {
    Route::get('membership', [GoldenFamilyCustomerApiController::class, 'membership']);
    Route::get('points-balance', [GoldenFamilyCustomerApiController::class, 'pointsBalance']);
    Route::get('purchases', [GoldenFamilyCustomerApiController::class, 'purchases']);
    Route::get('points-ledger', [GoldenFamilyCustomerApiController::class, 'pointsLedger']);
    Route::get('redemption-rules', [GoldenFamilyCustomerApiController::class, 'redemptionRules']);
    Route::post('redeem', [GoldenFamilyCustomerApiController::class, 'redeem']);
    Route::get('redemptions', [GoldenFamilyCustomerApiController::class, 'redemptions']);
});