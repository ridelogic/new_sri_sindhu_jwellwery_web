<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\UserAuthController;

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