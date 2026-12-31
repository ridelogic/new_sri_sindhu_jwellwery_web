<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Scheme;
use App\Models\UserScheme;
use App\Models\SiteInfo;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use App\Models\PaymentGateway;
use App\Models\PaymentFeeRate;
use App\Services\Api\RazorpayService;
use App\Models\SchemePayment;
use App\Models\UserWallet;
use App\Models\WalletTransaction;
use App\Models\PaymentNotification;
use Razorpay\Api\Api;
use GrahamCampbell\ResultType\Success;
use Illuminate\Support\Facades\Hash;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\DB;
use Validator;

class UserAuthController extends ApiController
{
    public function checkMobile(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'mobile_no' => 'required|digits:10'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => '0',
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }
        $user = User::where('mobile_no', $request->mobile_no)->first();
        if ($user) {
            $otp = rand(1000, 9999);
            $user->update(['otp' => $otp, 'verified_status' => 0]);

            // Optional SMS
            // $this->sendSms($request->mobile_no, $otp);
            return response()->json([
                'status' => '1',
                'message' => 'User exists',
                'user_type' => '1',
                'otp' => (string) $otp,
                'verified_status' => '0'
            ]);
        }
        return response()->json([
            'status' => '1',
            'message' => 'New user',
            'user_type' => '0',
            'data' => (object) []
        ]);
    }

    public function sendOtp(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'mobile_no' => 'required|digits:10'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => '0',
                'message' => implode(', ', $validator->errors()->all()),
                'data' => (object) []
            ], 422);
        }
        $user = User::where('mobile_no', $request->mobile_no)->first();
        if (!$user) {
            return response()->json([
                'status' => '0',
                'message' => 'User not found',
                'otp' => '',
                'verified_status' => ''
            ], 404);
        }
        $otp = rand(1000, 9999);
        $user->update(['otp' => $otp, 'verified_status' => 0]);
        // $this->sendSms($request->mobile_no, $otp);
        return response()->json([
            'status' => '1',
            'message' => 'OTP sent successfully',
            'otp' => (string) $otp,
            'verified_status' => (string) $user->verified_status
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'mobile_no' => 'required|digits:10',
            'otp' => 'required|digits:4'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => '0',
                'message' => implode(', ', $validator->errors()->all()),
                'data' => (object) []
            ], 422);
        }
        $user = User::where('mobile_no', $request->mobile_no)
            ->where('otp', $request->otp)
            ->first();
        if (!$user) {
            return response()->json([
                'status' => '0',
                'message' => 'Invalid OTP',
                'data' => (object) []
            ], 401);
        }
        // Issued here, at the existing OTP-verify step — no new login
        // screen or endpoint. This is the only credential the new Golden
        // Family Club customer endpoints accept; they never trust a
        // client-supplied user_id/customer_id/membership_id. Every other
        // existing endpoint is untouched and keeps trusting user_id as
        // before — this column is additive and nothing else reads it.
        $apiToken = bin2hex(random_bytes(32));

        $user->update([
            'verified_status' => 1,
            'api_token' => $apiToken,
        ]);
        return response()->json([
            'status' => '1',
            'message' => 'OTP verified successfully',
            'data' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'mobile_no' => $user->mobile_no,
                'api_token' => $apiToken,
            ]
        ]);
    }
    public function signup(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'mobile_no' => 'required|digits:10|unique:users,mobile_no',
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'email' => 'nullable|email|unique:users,email'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => '0',
                'message' => implode(', ', $validator->errors()->all()),
                'data' => (object) []
            ], 422);
        }
        $otp = rand(1000, 9999);
        $user = User::create([
            'mobile_no' => $request->mobile_no,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'otp' => $otp,
            'verified_status' => 0
        ]);
        if (!$user) {
            return response()->json([
                'status' => '0',
                'message' => 'Signup failed. Please try again.',
                'data' => (object) []
            ], 500);
        }
        // Send OTP
        // $this->sendSms($request->mobile_no, $otp);
        return response()->json([
            'status' => '1',
            'message' => 'Signup successful. OTP sent to mobile number.',
            'data' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'mobile_no' => $user->mobile_no,
                'otp' => $otp,
            ]
        ]);
    }

    public function uploadDocuments(Request $request)
    {
        $imageUrls = [];
        if (!$request->user_id) {
            return response()->json([
                'status' => 0,
                'message' => 'invalid_input'
            ]);
        }
        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'User not found'
            ]);
        }
        $imageKeys = [
            'pan_image',
            'aadhar_front_image',
            'aadhar_back_image',
            'nominee_pan_image',
            'nominee_aadhar_front',
            'nominee_aadhar_back_image',
            'profile_image'
        ];
        $uploadedFiles = [];
        foreach ($imageKeys as $key) {
            if ($request->hasFile($key)) {
                $file = $request->file($key);
                // Allow only images
                if (
                    !in_array($file->getMimeType(), [
                        'image/jpeg',
                        'image/png',
                        'image/jpg',
                        'image/webp'
                    ])
                ) {
                    return response()->json([
                        'status' => 0,
                        'message' => "Invalid file type for {$key}. Only images allowed."
                    ]);
                }
                // Size limit (5MB)
                // if ($file->getSize() > 5 * 1024 * 1024) {
                //     return response()->json([
                //         'status'  => 0,
                //         'message' => "{$key} image size should be less than 5MB"
                //     ]);
                // }
                $filename = $this->uploadImage($file, $key, $user->id);
                $uploadedFiles[$key] = $filename;
                $imageUrls['img_url'] = $filename;
            }
        }
        if (empty($uploadedFiles)) {
            return response()->json([
                'status' => 0,
                'message' => 'No valid image uploaded',
                'data' => (object) []
            ]);
        }
        return response()->json([
            'status' => 1,
            'message' => 'success',
            'url' => $imageUrls
        ]);
    }

    private function uploadImage($file, $key, $userId)
    {
        $extension = strtolower($file->getClientOriginalExtension());
        // Example: 1_pan_image.png
        $filename = $userId . '_' . $key . '.' . $extension;
        $path = public_path('uploads/users/' . $userId);
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }
        $file->move($path, $filename);
        @chmod($path . '/' . $filename, 0777);
        return $filename;
    }

    public function addProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'dob' => 'nullable|date',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'landmark' => 'nullable|string',
            'pan_image' => 'nullable|string',
            'aadhar_front_image' => 'nullable|string',
            'aadhar_back_image' => 'nullable|string',
            'nominee_pan_image' => 'nullable|string',
            'nominee_aadhar_front' => 'nullable|string',
            'nominee_aadhar_back_image' => 'nullable|string',
            'nominee_name' => 'nullable|string',
            'nominee_phone' => 'nullable|digits:10',
            'nominee_address' => 'nullable|string',
            'nominee_relation' => 'nullable|string',
            'nominee_dob' => 'nullable|date',
            'profile_image' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }
        $user = User::find($request->user_id);
        // Fields allowed to update
        $fields = [
            'dob',
            'address',
            'city',
            'state',
            'landmark',
            'profile_image',
            'pan_image',
            'aadhar_front_image',
            'aadhar_back_image',
            'nominee_pan_image',
            'nominee_aadhar_front',
            'nominee_aadhar_back_image',
            'nominee_name',
            'nominee_phone',
            'nominee_address',
            'nominee_relation',
            'nominee_dob'
        ];
        foreach ($fields as $field) {
            if ($request->filled($field) && $user->$field != $request->$field) {
                $user->$field = $request->$field;
                $updated = true;
            }
        }
        if (!$updated) {
            return response()->json([
                'status' => 0,
                'message' => 'No changes detected to update',
                'data' => (object) []
            ], 400);
        }
        $user->save();
        return response()->json([
            'status' => 1,
            'message' => 'Profile updated successfully',
            'data' => $user
        ]);
    }
    public function updateuserProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'mobile_no' => 'sometimes|digits:10',
            'first_name' => 'sometimes|string',
            'last_name' => 'sometimes|string',
            'email' => ['sometimes','email', Rule::unique('users','email')->ignore($request->user_id)],
            'dob' => 'sometimes|date',
            'address' => 'sometimes|string',
            'city' => 'sometimes|string',
            'state' => 'sometimes|string',
            'landmark' => 'sometimes|string',
            'profile_image' => 'sometimes|string',
            'pan_image' => 'sometimes|string',
            'aadhar_front_image' => 'sometimes|string',
            'aadhar_back_image' => 'sometimes|string',
            'nominee_name' => 'sometimes|string',
            'nominee_phone' => 'sometimes|digits:10',
            'nominee_address' => 'sometimes|string',
            'nominee_relation' => 'sometimes|string',
            'nominee_dob' => 'sometimes|date',
            'nominee_pan_image' => 'sometimes|string',
            'nominee_aadhar_front' => 'sometimes|string',
            'nominee_aadhar_back_image' => 'sometimes|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all()),
                'data' => (object)[]
            ], 422);
        }
        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'User not found',
                'data' => (object)[]
            ], 404);
        }
        $fields = [
            'mobile_no',
            'first_name',
            'last_name',
            'email',
            'dob',
            'address',
            'city',
            'state',
            'landmark',
            'profile_image',
            'pan_image',
            'aadhar_front_image',
            'aadhar_back_image',
            'nominee_name',
            'nominee_phone',
            'nominee_address',
            'nominee_relation',
            'nominee_dob',
            'nominee_pan_image',
            'nominee_aadhar_front',
            'nominee_aadhar_back_image'
        ];
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $user->$field = $request->$field;
            }
        }
        if (!$user->isDirty()) {
            return response()->json([
                'status' => 0,
                'message' => 'No profile changes detected',
                'data' => (object)[]
            ], 400);
        }
        $user->save();
        return response()->json([
            'status' => 1,
            'message' => 'Profile updated successfully',
            'data' => $user
        ]);
    }
    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'mobile_no' => 'required|digits:10',
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($request->user_id),],
            'dob' => 'nullable|date',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'landmark' => 'nullable|string',
            'profile_image' => 'nullable|string',
            'pan_image' => 'nullable|string',
            'aadhar_front_image' => 'nullable|string',
            'aadhar_back_image' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all()),
                'data' => (object) []
            ], 422);
        }
        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'User not found',
                'data' => (object) []
            ], 404);
        }
        $fields = [
            'mobile_no',
            'first_name',
            'last_name',
            'email',
            'dob',
            'address',
            'city',
            'state',
            'landmark',
            'profile_image',
            'pan_image',
            'aadhar_front_image',
            'aadhar_back_image'
        ];
        $updated = false;
        foreach ($fields as $field) {
            if ($request->filled($field) && $user->$field != $request->$field) {
                $user->$field = $request->$field;
                $updated = true;
            }
        }
        if (!$updated) {
            return response()->json([
                'status' => 0,
                'message' => 'No profile changes detected',
                'data' => (object) []
            ], 400);
        }
        $user->save();
        return response()->json([
            'status' => 1,
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'mobile_no' => $user->mobile_no,
                'dob' => $user->dob,
                'city' => $user->city,
                'state' => $user->state,
                'landmark' => $user->landmark,
                'profile_image' => $user->profile_image,
                'pan_image' => $user->pan_image,
                'aadhar_front_image' => $user->aadhar_front_image,
                'aadhar_back_image' => $user->aadhar_back_image
            ]
        ]);
    }
    public function updateNominee(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'nominee_name' => 'nullable|string',
            'nominee_phone' => 'nullable|digits:10',
            'nominee_address' => 'nullable|string',
            'nominee_relation' => 'nullable|string',
            'nominee_dob' => 'nullable|date',
            'nominee_pan_image' => 'nullable|string',
            'nominee_aadhar_front' => 'nullable|string',
            'nominee_aadhar_back_image' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }
        $user = User::find($request->user_id);
        $fields = [
            'nominee_name',
            'nominee_phone',
            'nominee_address',
            'nominee_relation',
            'nominee_dob',
            'nominee_pan_image',
            'nominee_aadhar_front',
            'nominee_aadhar_back_image'
        ];
        $updated = false;
        foreach ($fields as $field) {
            if ($request->filled($field) && $user->$field != $request->$field) {
                $user->$field = $request->$field;
                $updated = true;
            }
        }
        if (!$updated) {
            return response()->json([
                'status' => 0,
                'message' => 'No nominee changes detected',
                'data' => (object) []
            ], 400);
        }
        $user->save();
        return response()->json([
            'status' => 1,
            'message' => 'Nominee details updated successfully',
            'data' => [
                'nominee_name' => $user->nominee_name,
                'nominee_phone' => $user->nominee_phone,
                'nominee_address' => $user->nominee_address,
                'nominee_relation' => $user->nominee_relation,
                'nominee_dob' => $user->nominee_dob,
                'nominee_pan_image' => $user->nominee_pan_image,
                'nominee_aadhar_front' => $user->nominee_aadhar_front,
                'nominee_aadhar_back_image' => $user->nominee_aadhar_back_image
            ]
        ]);
    }
    public function getProfile(Request $request)
    {
        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'User not found',
                'data' => (object) []
            ], 404);
        }
        $baseUrl = url('uploads/users/' . $user->id);
        return response()->json([
            'status' => 1,
            'message' => 'User profile fetched successfully',
            'data' => [
                'user_id' => $user->id,
                'first_name' => $user->first_name ?? '',
                'last_name' => $user->last_name ?? '',
                'email' => $user->email ?? '',
                'phone' => $user->mobile_no ?? '',
                'dob' => $user->dob ?? '',
                'address' => $user->address ?? '',
                'city' => $user->city ?? '',
                'state' => $user->state ?? '',
                'landmark' => $user->landmark ?? '',
                'profile_image' => $user->profile_image ? "$baseUrl/{$user->profile_image}" : '',
                'pan_image' => $user->pan_image ? "$baseUrl/{$user->pan_image}" : '',
                'aadhar_front_image' => $user->aadhar_front_image ? "$baseUrl/{$user->aadhar_front_image}" : '',
                'aadhar_back_image' => $user->aadhar_back_image ? "$baseUrl/{$user->aadhar_back_image}" : '',
                'nominee_name' => $user->nominee_name ?? '',
                'nominee_phone' => $user->nominee_phone ?? '',
                'nominee_address' => $user->nominee_address ?? '',
                'nominee_relation' => $user->nominee_relation ?? '',
                'nominee_dob' => $user->nominee_dob ?? '',
                'nominee_pan_image' => $user->nominee_pan_image ? "$baseUrl/{$user->nominee_pan_image}" : '',
                'nominee_aadhar_front' => $user->nominee_aadhar_front ? "$baseUrl/{$user->nominee_aadhar_front}" : '',
                'nominee_aadhar_back_image' => $user->nominee_aadhar_back_image ? "$baseUrl/{$user->nominee_aadhar_back_image}" : ''
            ]
        ]);
    }
    public function scheme(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|string|in:scheme'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all()),
                'data' => (object) []
            ], 422);
        }
        try {
            if ($request->type === 'scheme') {

                $schemes = Scheme::where('plan_status', 1)
                    ->orderBy('id', 'DESC')
                    ->get();
                if ($schemes->isEmpty()) {
                    return response()->json([
                        'status' => 0,
                        'message' => 'No active schemes found',
                        'data' => (object) []
                    ]);
                }
                return response()->json([
                    'status' => 1,
                    'message' => 'Active schemes list fetched successfully',
                    'data' => $schemes
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function getSchemeById(Request $request)
    {
        try {
            if (empty($request->scheme_id)) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Invalid scheme id',
                    'data' => (object) []
                ], 400);
            }
            $scheme = Scheme::where('id', $request->scheme_id)
                ->where('plan_status', 1)
                ->first();
            if (!$scheme) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Scheme not found',
                    'data' => (object) []
                ], 404);
            }

            return response()->json([
                'status' => 1,
                'message' => 'Scheme details fetched successfully',
                'data' => [
                    "id" => $scheme->id ?? '',
                    "plan_name" => $scheme->plan_name ?? '',
                    "scheme_type" => $scheme->scheme_type ?? '',
                    "exchange_type" => $scheme->exchange_type ?? '',
                    "saving_frequency" => $scheme->saving_frequency ?? '',
                    "min_amount" => $scheme->min_amount ?? '',
                    "max_amount" => $scheme->max_amount ?? '',
                    "min_gold" => $scheme->min_gold ?? '',
                    "max_gold" => $scheme->max_gold ?? '',
                    "plan_tenure" => $scheme->plan_tenure ?? '',
                    "plan_tenure_unit" => $scheme->plan_tenure_unit ?? '',
                    "max_tenure" => $scheme->max_tenure ?? '',
                    "bonus_applicable" => $scheme->bonus_applicable ?? '',
                    "bonus_type" => $scheme->bonus_type ?? '',
                    "gift_description" => $scheme->gift_description ?? '',
                    "bonus_value" => $scheme->bonus_value ?? '',
                    "output_type" => $scheme->output_type ?? '',
                    "early_exit_allowed" => $scheme->early_exit_allowed ?? '',
                    "lock_in_period" => $scheme->lock_in_period ?? '',
                    "plan_status" => $scheme->plan_status ?? '',
                    "created_at" => $scheme->created_at ?? '',
                    "updated_at" => $scheme->updated_at ?? '',
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function getRates()
    {
        $siteInfo = SiteInfo::orderBy('id', 'DESC')->first();
        if (!$siteInfo) {
            return response()->json([
                'status' => 0,
                'message' => 'Rates not available',
                'data' => (object) []
            ]);
        }
        // Legacy key names preserved exactly for existing app versions
        // (Android backward compatibility), but gold_rate's value now mirrors
        // gold_rate_22k: the Website Daily Rates page (gold_rate_22k/
        // gold_rate_24k/silver_rate) is the single source of truth for all
        // gold/silver rates, so updating Gold 22K there updates this field
        // automatically — no separate mobile-only entry. Falls back to the
        // old frozen siteinfo.gold_rate value only if gold_rate_22k has
        // never been set, so older app builds never see a null where a
        // numeric string was always guaranteed.
        $goldRate = $siteInfo->gold_rate_22k ?? $siteInfo->gold_rate;
        $silverRate = $siteInfo->silver_rate;

        return response()->json([
            'status' => 1,
            'message' => 'Rates fetched successfully',
            'data' => [
                'gold_rate' => $goldRate,
                'silver_rate' => $silverRate,
                // Selling price always equals its corresponding rate — read
                // mapping only, no separate selling-price configuration and
                // no database write, so siteinfo.gold_selling_price /
                // silver_selling_price are never touched by this endpoint.
                'gold_selling_price' => $goldRate,
                'silver_selling_price' => $silverRate,
                'banner_image' => $siteInfo->banner_image ? url($siteInfo->banner_image) : '',
                'banner_image1' => $siteInfo->banner_image1 ? url($siteInfo->banner_image1) : '',
                'banner_image2' => $siteInfo->banner_image2 ? url($siteInfo->banner_image2) : '',
                'banner_image3' => $siteInfo->banner_image3 ? url($siteInfo->banner_image3) : '',
                'updated_date' => Carbon::parse($siteInfo->updated_at)->timezone('Asia/Kolkata')->format('d-m-Y h:i A'),

                // New keys — the same 22K/24K/Silver public rates shown on the
                // website header and the public Gold Rate page.
                'gold_rate_22k' => $siteInfo->gold_rate_22k,
                'gold_rate_22k_updated_at' => $siteInfo->gold_rate_22k_updated_at
                    ? $siteInfo->gold_rate_22k_updated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A')
                    : null,
                'gold_rate_24k' => $siteInfo->gold_rate_24k,
                'gold_rate_24k_updated_at' => $siteInfo->gold_rate_24k_updated_at
                    ? $siteInfo->gold_rate_24k_updated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A')
                    : null,
                'silver_rate_updated_at' => $siteInfo->silver_rate_updated_at
                    ? $siteInfo->silver_rate_updated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A')
                    : null,
            ]
        ]);
    }
    private function isFilled($model, array $fields)
    {
        foreach ($fields as $field) {
            if (empty($model->$field)) {
                return false;
            }
        }
        return true;
    }
    public function mySchemes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }
        $data = UserScheme::with('scheme')
            ->where('user_id', $request->user_id)
            // ->where('status', 1) // only completed schemes
            ->get();
        if ($data->isEmpty()) {   // important fix
            return response()->json([
                'status' => 0,
                'message' => 'No schemes found',
                'data' => []
            ]);
        }
        return response()->json([
            'status' => 1,
            'message' => 'Schemes fetched successfully',
            'data' => $data
        ]);
    }
    public function mySchemeById(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'user_scheme_id' => 'required|exists:user_schemes,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }
        $data = UserScheme::with('scheme')
            ->where('id', $request->user_scheme_id)
            ->where('user_id', $request->user_id) // security check
            ->first();
        if (!$data) {
            return response()->json([
                'status' => 0,
                'message' => 'Scheme not found',
                'data' => null
            ]);
        }
        return response()->json([
            'status' => 1,
            'message' => 'Scheme fetched successfully',
            'data' => $data
        ]);
    }
     //payment function
    public static function defaultPaymentGateway()
    {
        return PaymentGateway::where('is_default', 1)
            ->where('status', 1)
            ->first();
    }
    public function joinScheme(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'scheme_id' => 'required',
        ]);
        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'User ID not found'
            ], 404);
        }
        $scheme = Scheme::find($request->scheme_id);
        if (!$scheme) {
            return response()->json([
                'status' => 0,
                'message' => 'Scheme ID not found'
            ], 404);
        }
        if ($user->isBlocked()) {
            return response()->json([
                'status' => 0,
                'message' => 'Your account has been blocked. Please contact support.'
            ], 403);
        }
        $userRequiredFields = [
            'first_name',
            'last_name',
            'mobile_no',
            'dob',
            'address',
            'city',
            'state',
            'landmark'
            // 'aadhar_front_image',
            // 'aadhar_back_image'
        ];
        $nomineeRequiredFields = [
            'nominee_name',
            'nominee_phone',
            'nominee_address',
            'nominee_relation',
            'nominee_dob'
            // 'nominee_aadhar_front',
            // 'nominee_aadhar_back_image'
        ];
        $userFilled = $this->isFilled($user, $userRequiredFields);
        $nomineeFilled = $this->isFilled($user, $nomineeRequiredFields);
        if (!$userFilled || !$nomineeFilled) {
            return response()->json([
                'status' => 0,
                'message' => 'Profile incomplete',
                'data' => [
                    'user_details' => $userFilled ? 'FILLED' : 'NOT_FILLED',
                    'nominee_details' => $nomineeFilled ? 'FILLED' : 'NOT_FILLED'
                ]
            ], 400);
        }
        $userScheme = UserScheme::where('user_id', $user->id)
            ->where('scheme_id', $scheme->id)
            ->first();

        if ($userScheme ) {//&& $userScheme->status == 1
            return response()->json([
                'status' => 0,
                'message' => 'Already joined this scheme',
                'data' => [
                    'user_scheme_id' => $userScheme->id,
                    'scheme_id' => $scheme->id,
                    'plan_name' => $scheme->plan_name,
                    'join_amount' => $userScheme->join_amount,
                    'installments_paid' => $userScheme->installments_paid
                ]
            ]);
        }

        // Create or reuse PENDING user_scheme
        if (!$userScheme) {
            $userScheme = UserScheme::create([
                'user_id' => $user->id,
                'scheme_id' => $scheme->id,
                'join_amount' => $scheme->min_amount,
                'saving_frequency' => $scheme->saving_frequency ?? 'monthly',
                'plan_tenure' => $scheme->plan_tenure,
                'plan_tenure_unit' => $scheme->plan_tenure_unit,
                'total_paid' => 0,
                'installments_paid' => 0,
                'status' => 0,
                'joined_at' => now(),
            ]);
        }
        return response()->json([
            'status' => 1,
            'message' => 'Payment required to join scheme',
            'data' => [
                'user_scheme_id' => $userScheme->id,
                'scheme_id' => $scheme->id,
                'plan_name' => $scheme->plan_name,
                'join_amount' => $scheme->min_amount,
                'currency' => 'INR',
                'action' => 'PAY_TO_JOIN',
                'user_details' => $userFilled ? 'FILLED' : 'NOT_FILLED',
                'nominee_details' => $nomineeFilled ? 'FILLED' : 'NOT_FILLED'
            ]
        ]);
    }

    public function getOrderId(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'scheme_id' => 'required|exists:schemes,id',
            'amount' => 'required|numeric|min:1',
            'payment_mode' => 'nullable|string'
        ]);
        $user = User::find($request->user_id);
        if (!$user || $user->isBlocked()) {
            return response()->json([
                'status' => 0,
                'message' => 'Your account has been blocked. Please contact support.'
            ], 403);
        }
        // Get user scheme
        $userScheme = UserScheme::where('user_id', $request->user_id)
            ->where('scheme_id', $request->scheme_id)
            // ->whereIn('status', [0, 1]) // active or running
            // ->where('status', 0)
            ->first();
        if (!$userScheme) {
            return response()->json([
                'status' => 0,
                'message' => 'User has not joined this scheme'
            ], 400);
        }
        // Get scheme master
        $scheme = Scheme::find($request->scheme_id);
        if (!$scheme || $scheme->plan_status != 'Active')  {
            return response()->json([
                'status' => 0,
                'message' => 'Scheme is not active'
            ], 400);
        }
        // Joining and paying are separate operations: a customer joins a
        // scheme once, then can make any number of payments into it. New
        // payments are blocked only once the membership itself has actually
        // been closed — by the customer (Close Plan) or an admin — never by
        // how many payments have already been made. installments_paid is a
        // running counter only; it is never compared against plan_tenure/
        // max_tenure here.
        if ($userScheme->status == 1) {
            return response()->json([
                'status' => 0,
                'message' => 'Scheme already completed'
            ], 400);
        }
        if ($userScheme->status == 2) {
            return response()->json([
                'status' => 0,
                'message' => 'Scheme already early exited'
            ], 400);
        }
        // Amount validation: min_amount is always a floor (every payment,
        // first or repeat, must meet it); max_amount is enforced only when
        // the admin has actually configured one — left blank, there is no
        // ceiling, so the customer may pay any amount above the minimum.
        if ($scheme->min_amount !== null && $request->amount < $scheme->min_amount) {
            return response()->json([
                'status' => 0,
                'message' => 'Minimum payment amount is ' . $scheme->min_amount
            ], 400);
        }
        if ($scheme->max_amount !== null && $request->amount > $scheme->max_amount) {
            return response()->json([
                'status' => 0,
                'message' => 'Maximum payment amount is ' . $scheme->max_amount
            ], 400);
        }
        // Block payment initiation if the gold selling price used to credit
        // the wallet is not configured — money must never be captured by the
        // gateway before the grams it buys can actually be calculated.
        $siteInfo = SiteInfo::latest()->first();
        if (!$siteInfo || !$siteInfo->effectiveGoldSellingPrice() || $siteInfo->effectiveGoldSellingPrice() <= 0) {
            return response()->json([
                'status' => 0,
                'message' => 'Gold selling price is not configured. Please try again later.'
            ], 400);
        }

        //  Get default gateway
        $gateway = $this->defaultPaymentGateway();
        if (!$gateway) {
            return response()->json([
                'status' => 0,
                'message' => 'Payment gateway not configured'
            ], 500);
        }
        $key = $gateway->payment_method === 'T'
            ? $gateway->test_key
            : $gateway->live_key;
        $secret = $gateway->payment_method === 'T'
            ? $gateway->test_secret
            : $gateway->live_secret;

        // Optional customer-fee pass-through. Entirely backend-driven: the
        // rate is looked up here from payment_fee_rates, never trusted from
        // the request.
        //
        // Android no longer asks the customer to pick a payment method
        // before Checkout — Checkout itself shows every method, and the
        // order (with its gross-up'd amount) must already exist before
        // Checkout opens. So the backend cannot price by the method the
        // customer will actually choose. When payment_mode isn't given
        // (today's only caller), the single payment_fee_rates row marked
        // is_default is used as the blind, pre-Checkout basis instead of
        // guessing or silently applying an arbitrary active rate. If no
        // row is both active and default, no fee is applied at all — the
        // legacy no-fee path — rather than charging something unresolved.
        // A caller that *does* know the method (payment_mode explicitly
        // given) still gets priced by that exact method's own rate.
        //
        // The global EXTRA_COLLECTION/NET_CREDIT mode is read once here and
        // frozen onto the payment row (calculation_mode) rather than
        // re-read at verification time, so an admin changing the setting
        // later never changes how an already-created order is verified.
        $mode = SiteInfo::latest()->value('payment_calculation_mode') ?? 'NET_CREDIT';
        $gatewayFee = null;
        $gatewayGst = null;
        $chargeAmount = (float) $request->amount;
        $resolvedPaymentMode = null;

        if ($request->filled('payment_mode')) {
            $feeRate = PaymentFeeRate::where('method', $request->payment_mode)
                ->where('is_active', true)
                ->first();

            if (!$feeRate) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Selected payment method is not available'
                ], 400);
            }
        } else {
            $feeRate = PaymentFeeRate::where('is_active', true)
                ->where('is_default', true)
                ->first();
        }

        if ($feeRate) {
            $resolvedPaymentMode = $request->payment_mode ?? $feeRate->method;

            if ($mode === 'EXTRA_COLLECTION') {
                // Customer pays more; gold is still credited on the base.
                $breakdown = RazorpayService::calculateGrossUp(
                    (float) $request->amount,
                    $feeRate->fee_percent,
                    $feeRate->gst_percent
                );
                $gatewayFee = $breakdown['fee'];
                $gatewayGst = $breakdown['gst'];
                $chargeAmount = $breakdown['total'];
            } else {
                // NET_CREDIT: customer pays exactly the base amount; the
                // fee/gst shown here are a pre-payment estimate only (for
                // display) — the figures actually used to reduce the gold
                // credit are computed at verification time from Razorpay's
                // own reported fee/tax where available.
                $breakdown = RazorpayService::calculateNetDeduction(
                    (float) $request->amount,
                    $feeRate->fee_percent,
                    $feeRate->gst_percent
                );
                $gatewayFee = $breakdown['fee'];
                $gatewayGst = $breakdown['gst'];
                $chargeAmount = (float) $request->amount;
            }
        }

        //  Prevent multiple pending payments
        $existing = SchemePayment::where('user_scheme_id', $userScheme->id)
            ->where('payment_status', 0)
            ->first();

        if ($existing) {
            // If the base amount, resolved payment method, or the global
            // calculation mode differs from when this pending order was
            // created, it no longer matches what we're about to charge for
            // — cancel it rather than reuse a stale amount/fee. The mode
            // check matters even when amount/payment_mode are identical,
            // since EXTRA_COLLECTION and NET_CREDIT charge different totals
            // for the same base amount and method.
            $existingMode = $existing->payment_mode ? $existing->calculation_mode : null;
            $requestedMode = $resolvedPaymentMode ? $mode : null;

            if ((float)$existing->amount !== (float)$request->amount
                || $existing->payment_mode !== $resolvedPaymentMode
                || $existingMode !== $requestedMode) {
                $existing->update([
                    'payment_status' => 3 // cancelled
                ]);
            } else {
                return response()->json([
                    'status' => 1,
                    'order_id' => $existing->razorpay_order_id,
                    'key' => $key,
                    'amount' => $existing->amount,
                    'mode' => $existing->calculation_mode,
                    'gateway_fee' => $existing->gateway_fee,
                    'gateway_gst' => $existing->gateway_gst,
                    'total_amount' => $existing->total_charged_amount ?? $existing->amount
                ]);
            }
        }
        $api = new Api($key, $secret);
        DB::beginTransaction();
        try {
            // Create Razorpay order
            $order = $api->order->create([
                'receipt' => 'scheme_' . $userScheme->id . '_' . uniqid(),
                'amount' => (int) round($chargeAmount * 100),
                'currency' => 'INR'
            ]);
            // Store in DB — 'amount' stays the gold-purchase base amount;
            // the fee/gst/total columns are an additional breakdown only.
            // calculation_mode is frozen here so verifyPayment() always
            // knows, unambiguously, which rule applied to this payment.
            SchemePayment::create([
                'user_scheme_id' => $userScheme->id,
                'user_id' => $request->user_id,
                'scheme_id' => $request->scheme_id,
                'amount' => $request->amount,
                'payment_type' => 'razorpay',
                'payment_mode' => $resolvedPaymentMode,
                'calculation_mode' => $feeRate ? $mode : null,
                'gateway_fee' => $gatewayFee,
                'gateway_gst' => $gatewayGst,
                'total_charged_amount' => $gatewayFee !== null ? $chargeAmount : null,
                'payment_status' => 0,
                'razorpay_order_id' => $order->id
            ]);
            DB::commit();
            return response()->json([
            'status' => 1,
            'order_id' => $order->id,
            'key' => $key,
            'amount' => $request->amount,
            'mode' => $feeRate ? $mode : null,
            'gateway_fee' => $gatewayFee,
            'gateway_gst' => $gatewayGst,
            'total_amount' => $chargeAmount
        ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 0,
                'message' => 'Payment initialization failed',
                'error' => $e->getMessage() // remove in production
            ], 500);
        }
    }

    /**
     * Read-only preview of every currently active payment method's total
     * for a given base amount — no order is created, nothing is persisted.
     * Used by the client to show the fee/GST breakdown transparently before
     * the customer picks a method. While no payment_fee_rates row is
     * is_active, this simply returns an empty list.
     */
    public function previewPaymentFees(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1'
        ]);

        $mode = SiteInfo::latest()->value('payment_calculation_mode') ?? 'NET_CREDIT';

        return response()->json([
            'status' => 1,
            'mode' => $mode,
            'methods' => RazorpayService::previewActiveMethods((float) $request->amount, $mode)
        ]);
    }

    public function getInstallmentOrderId(Request $request)
    {
        $request->validate([
            'user_id'   => 'required|exists:users,id',
            'scheme_id' => 'required|exists:schemes,id',
            'amount'    => 'required|numeric|min:1'
        ]);
        $user = User::find($request->user_id);
        if (!$user || $user->isBlocked()) {
            return response()->json([
                'status' => 0,
                'message' => 'Your account has been blocked. Please contact support.'
            ], 403);
        }
        // Get user scheme (OLD USER ONLY)
        $userScheme = UserScheme::where('user_id', $request->user_id)
            ->where('scheme_id', $request->scheme_id)
            ->where('status', 0) // only running schemes
            ->first();

        if (!$userScheme) {
            return response()->json([
                'status' => 0,
                'message' => 'No active scheme found for installment payment'
            ], 400);
        }

        // Completion/closure is already excluded by the status=0 filter
        // above — not by installment count, so unlimited repeat payments of
        // any amount above the minimum are allowed for as long as the
        // membership stays active.
        $scheme = Scheme::find($request->scheme_id);
        if ($scheme && $scheme->min_amount !== null && $request->amount < $scheme->min_amount) {
            return response()->json([
                'status' => 0,
                'message' => 'Minimum payment amount is ' . $scheme->min_amount
            ], 400);
        }
        if ($scheme && $scheme->max_amount !== null && $request->amount > $scheme->max_amount) {
            return response()->json([
                'status' => 0,
                'message' => 'Maximum payment amount is ' . $scheme->max_amount
            ], 400);
        }

        // Block payment initiation if the gold selling price used to credit
        // the wallet is not configured — money must never be captured by the
        // gateway before the grams it buys can actually be calculated.
        $siteInfo = SiteInfo::latest()->first();
        if (!$siteInfo || !$siteInfo->effectiveGoldSellingPrice() || $siteInfo->effectiveGoldSellingPrice() <= 0) {
            return response()->json([
                'status' => 0,
                'message' => 'Gold selling price is not configured. Please try again later.'
            ], 400);
        }

        // Get Default Gateway
        $gateway = PaymentGateway::where('is_default', 1)
            ->where('status', 1)
            ->first();

        if (!$gateway) {
            return response()->json([
                'status' => 0,
                'message' => 'Payment gateway not configured'
            ], 500);
        }

        $key = $gateway->payment_method === 'T'
            ? $gateway->test_key
            : $gateway->live_key;

        $secret = $gateway->payment_method === 'T'
            ? $gateway->test_secret
            : $gateway->live_secret;

        //  Cancel old pending payments
        SchemePayment::where('user_scheme_id', $userScheme->id)
            ->where('payment_status', 0)
            ->update(['payment_status' => 3]); // cancelled

        DB::beginTransaction();

        try {
            $api = new Api($key, $secret);
            // $api = new \Razorpay\Api\Api($key, $secret);
            $order = $api->order->create([
                'receipt'  => 'scheme_' . $userScheme->id . '_' . uniqid(),
                'amount'   => $request->amount * 100,
                'currency' => 'INR'
            ]);
            SchemePayment::create([
                'user_scheme_id'     => $userScheme->id,
                'user_id'            => $request->user_id,
                'scheme_id'          => $request->scheme_id,
                'amount'             => $request->amount,
                'payment_type'       => 'razorpay',
                'payment_status'     => 0,
                'razorpay_order_id'  => $order->id
            ]);

            DB::commit();

            return response()->json([
                'status'   => 1,
                'order_id' => $order->id,
                'key'      => $key,
                'amount'   => $request->amount
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status'  => 0,
                'message' => 'Installment order creation failed',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string'
        ]);
        DB::beginTransaction();

        try {

            $payment = SchemePayment::where(
                'razorpay_order_id',
                $request->razorpay_order_id
            )->lockForUpdate()->first();
            if (!$payment) {
                DB::rollBack();
                return response()->json([
                    'status' => false,
                    'message' => 'Order not found'
                ], 404);
            }
            // Prevent double verification
            if ($payment->payment_status == 1) {
                DB::rollBack();
                return response()->json([
                    'status' => 1,
                    'message' => 'Payment already verified'
                ]);
            }
            $gateway = PaymentGateway::where('is_default', 1)
                ->where('status', 1)
                ->firstOrFail();

            $key = $gateway->payment_method === 'T'
                ? $gateway->test_key
                : $gateway->live_key;
            $secret = $gateway->payment_method === 'T'
                ? $gateway->test_secret
                : $gateway->live_secret;
            // Verify Razorpay Signature
            $generatedSignature = hash_hmac(
                'sha256',
                $request->razorpay_order_id . '|' . $request->razorpay_payment_id,
                $secret
            );
            if (!hash_equals($generatedSignature, $request->razorpay_signature)) {
                DB::rollBack();
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid payment signature'
                ], 400);
            }
            // Block completing a payment for a customer blocked after the
            // order was created. Checked only after the signature is
            // verified, so an unauthenticated caller can't use this to probe
            // whether a given order belongs to a blocked account.
            $payer = User::find($payment->user_id);
            if (!$payer || $payer->isBlocked()) {
                DB::rollBack();
                return response()->json([
                    'status' => false,
                    'message' => 'This customer account is blocked. Payment cannot be completed.'
                ], 403);
            }
            // Get scheme
            $scheme = Scheme::findOrFail($payment->scheme_id);
            // Get today's gold rate
            $siteInfo = SiteInfo::latest()->first();
            if (!$siteInfo || !$siteInfo->effectiveGoldSellingPrice() || $siteInfo->effectiveGoldSellingPrice() <= 0) {
                throw new \Exception('Gold rate not available');
            }
            $pricePerGram = $siteInfo->effectiveGoldSellingPrice();
            // GOLD ONLY
            $metalType = 'gold';

            // NET_CREDIT: the amount gold is credited on is the base amount
            // minus the gateway's actual fee/GST, not the base amount
            // itself. EXTRA_COLLECTION and every legacy/no-fee payment
            // (calculation_mode or payment_mode null) are unaffected — gold
            // is credited on $payment->amount exactly as before.
            $creditedAmount = (float) $payment->amount;
            $reconciliationStatus = null;
            $feeIsEstimated = false;
            $actualFee = $payment->gateway_fee;
            $actualGst = $payment->gateway_gst;

            if ($payment->calculation_mode === 'NET_CREDIT') {
                // Prefer the exact method's rate if one was recorded
                // (an explicit payment_mode was given at order time);
                // otherwise fall back to the same is_default rate the
                // order was actually priced with — never a guess, since
                // it's the same resolution getOrderId() itself used.
                $feeRate = $payment->payment_mode
                    ? PaymentFeeRate::where('method', $payment->payment_mode)->where('is_active', true)->first()
                    : PaymentFeeRate::where('is_active', true)->where('is_default', true)->first();

                if ($feeRate) {
                    $fetched = RazorpayService::fetchActualFeeAndTax(
                        $request->razorpay_payment_id,
                        $key,
                        $secret
                    );

                    if ($fetched !== null) {
                        // Ground truth from Razorpay itself.
                        $actualFee = $fetched['fee'];
                        $actualGst = $fetched['tax'];
                        $reconciliationStatus = 'confirmed';
                        $feeIsEstimated = false;
                    } else {
                        // Not yet available from Razorpay — use the
                        // configured rate as an explicitly-flagged
                        // estimate, never silently final.
                        $estimate = RazorpayService::calculateNetDeduction(
                            (float) $payment->amount,
                            $feeRate->fee_percent,
                            $feeRate->gst_percent
                        );
                        $actualFee = $estimate['fee'];
                        $actualGst = $estimate['gst'];
                        $reconciliationStatus = 'pending';
                        $feeIsEstimated = true;
                    }

                    $creditedAmount = round((float) $payment->amount - $actualFee - $actualGst, 2);
                    if ($creditedAmount < 0) {
                        $creditedAmount = 0;
                    }
                }
            }

            $grams = $creditedAmount / $pricePerGram;
            $grams = round($grams, 6);
            //  Update payment record
            $payment->update([
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'payment_status' => 1,
                'paid_at' => now(),
                'credited_grams' => $grams,
                'credited_amount' => $creditedAmount,
                'gateway_fee' => $actualFee,
                'gateway_gst' => $actualGst,
                'reconciliation_status' => $reconciliationStatus,
                'fee_is_estimated' => $feeIsEstimated,
            ]);
            // Update User Scheme
            $userScheme = UserScheme::lockForUpdate()
                ->findOrFail($payment->user_scheme_id);

            $userScheme->increment('installments_paid');
            $userScheme->refresh();
            $userScheme->increment('total_paid', $payment->amount);

            // installments_paid/total_paid above is a running contribution
            // counter only. A scheme is never auto-completed here just
            // because a payment was made — completion follows the actual
            // configured maturity/end-date (see UserScheme::isMatured()) and
            // is applied only through the customer's own Close Plan action
            // or an explicit admin action, never as a side effect of paying.
            // Update Wallet
            $wallet = UserWallet::firstOrCreate(
                ['user_id' => $payment->user_id],
                ['gold_balance' => 0]
            );
            $wallet->increment('gold_balance', $grams);
            // Wallet Transaction Entry
            WalletTransaction::create([
                'user_id' => $payment->user_id,
                'scheme_payment_id' => $payment->id,
                'metal_type' => 'gold',
                'grams' => $grams,
                'type' => 'credit',
                'remarks' => 'Scheme installment credit'
            ]);

            // Admin notification — only once gold credit above is final.
            // Keyed uniquely on scheme_payment_id so a retried/duplicate
            // callback (already blocked by the payment_status==1 check at
            // the top of this method) can never create a second one.
            PaymentNotification::firstOrCreate(
                ['scheme_payment_id' => $payment->id],
                [
                    'user_id' => $payment->user_id,
                    'user_scheme_id' => $payment->user_scheme_id,
                    'scheme_id' => $payment->scheme_id,
                    'customer_name' => trim($payer->first_name . ' ' . $payer->last_name),
                    'customer_mobile' => $payer->mobile_no,
                    'plan_name' => $scheme->plan_name,
                    'amount' => $payment->amount,
                    'gateway_fee' => $actualFee,
                    'gateway_gst' => $actualGst,
                    'credited_amount' => $creditedAmount,
                    'credited_grams' => $grams,
                    'payment_reference' => $request->razorpay_payment_id,
                    'paid_at' => now(),
                ]
            );

            DB::commit();
            return response()->json([
                'status' => 1,
                'message' => 'Payment verified & gold credited successfully',
                'data' => [
                    'credited_grams' => $grams,
                    'credited_amount' => $creditedAmount,
                    'gateway_fee' => $actualFee,
                    'gateway_gst' => $actualGst,
                    'fee_is_estimated' => $feeIsEstimated,
                    'reconciliation_status' => $reconciliationStatus,
                    'gold_rate_used' => $pricePerGram,
                    'installments_paid' => $userScheme->installments_paid,
                    'total_paid' => $userScheme->total_paid,
                    'wallet_balance' => $wallet->gold_balance
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Payment Verification Error', [
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'Server error during verification'
            ], 500);
        }
        // catch (\Exception $e) {
        //     DB::rollBack();
        //     return response()->json([
        //         'status'  => false,
        //         'message' => $e->getMessage(),
        //         'line'    => $e->getLine(),
        //         'file'    => $e->getFile()
        //     ], 500);
        // }
    }
    public function closeScheme(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'user_scheme_id' => 'required|exists:user_schemes,id'
        ]);
        DB::beginTransaction();
        try {
            $userScheme = UserScheme::lockForUpdate()
                ->where('id', $request->user_scheme_id)
                ->where('user_id', $request->user_id)
                ->first();
            if (!$userScheme) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Scheme not found'
                ], 404);
            }
            if ($userScheme->status == 1) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Scheme already completed'
                ]);
            }
            if ($userScheme->status == 2) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Scheme already closed'
                ]);
            }
            $scheme = Scheme::findOrFail($userScheme->scheme_id);
            /*
            ====================================
            CASE 1: MATURITY CLOSE
            ====================================
            */
            if ($userScheme->isMatured()) {
                $userScheme->update([
                    'status' => 1,
                    'closed_at' => now()
                ]);
                DB::commit();
                return response()->json([
                    'status' => 1,
                    'message' => 'Scheme closed successfully at maturity',
                    'type' => 'maturity'
                ]);
            }
            /*
            ====================================
             CASE 2: EARLY EXIT
            ====================================
            */
            // Check if early exit allowed
            if ($scheme->early_exit_allowed !== 'Yes') {
                return response()->json([
                    'status' => 0,
                    'message' => 'Early exit not allowed for this scheme'
                ]);
            }
            // Lock-in period check
            if (!empty($scheme->lock_in_period)) {
                if ($userScheme->installments_paid < $scheme->lock_in_period) {
                    return response()->json([
                        'status' => 0,
                        'message' => 'Lock-in period not completed'
                    ]);
                }
            }
            /*
             Optional: Early Exit Penalty Logic
            Example: 2% deduction
            */
            // $penaltyPercent = 2; // you can store in DB later
            // $penaltyAmount = ($userScheme->total_paid * $penaltyPercent) / 100;
            // $finalAmount = $userScheme->total_paid - $penaltyAmount;
            $userScheme->update([
                'status' => 2,
                'closed_at' => now()
            ]);
            DB::commit();
            return response()->json([
                'status' => 1,
                'message' => 'Scheme closed before maturity',
                'type' => 'early_exit',
                'total_paid' => $userScheme->total_paid
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function paymentHistory(Request $request)
    {
        try {
            $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
            $schemeId = $request->filled('scheme_id') ? (int) $request->input('scheme_id') : null;
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            $query = \App\Models\SchemePayment::with(['user.wallet', 'scheme'])
             ->where('payment_status', 1);

            if ($userId !== null && $userId > 0) {
                if (!\App\Models\User::where('id', $userId)->exists()) {
                    return response()->json([
                        'status' => 0,
                        'message' => 'User not found'
                    ], 404);
                }
                $query->where('user_id', $userId);
            }
            if ($schemeId !== null && $schemeId > 0) {
                if (!\App\Models\Scheme::where('id', $schemeId)->exists()) {
                    return response()->json([
                        'status' => 0,
                        'message' => 'Scheme not found'
                    ], 404);
                }
                $query->where('scheme_id', $schemeId);
            }
            // Date filter (only if both provided)
            if ($fromDate && $toDate) {
                if (strtotime($fromDate) > strtotime($toDate)) {
                    return response()->json([
                        'status' => 0,
                        'message' => 'to_date must be greater than or equal to from_date'
                    ], 422);
                }
                $query->whereBetween('paid_at', [$fromDate, $toDate]);
            }
            // If only from_date provided
            if ($fromDate && !$toDate) {
                $query->whereDate('paid_at', '>=', $fromDate);
            }
            // If only to_date provided
            if (!$fromDate && $toDate) {
                $query->whereDate('paid_at', '<=', $toDate);
            }
            $payments = $query->orderBy('paid_at', 'DESC')->get();
            if ($payments->isEmpty()) {
                return response()->json([
                    'status' => 0,
                    'message' => 'No payment records found',
                    'data' => []
                ]);
            }
            $data = $payments->map(function ($payment) {
                  $totalGramsForScheme = \App\Models\WalletTransaction::whereHas('schemePayment', function ($q) use ($payment) {
                        $q->where('user_scheme_id', $payment->user_scheme_id);
                    })
                    ->where('type', 'credit') // important
                    ->sum('grams');
                return [
                    'payment_details' => [
                        'payment_id' => (int) $payment->id,
                        'user_scheme_id' => (int) $payment->user_scheme_id,
                        'amount' => (float) $payment->amount,
                        'calculation_mode' => $payment->calculation_mode,
                        'gateway_fee' => $payment->gateway_fee,
                        'gateway_gst' => $payment->gateway_gst,
                        'credited_amount' => $payment->credited_amount ?? (float) $payment->amount,
                        'reconciliation_status' => $payment->reconciliation_status,
                        'fee_is_estimated' => (bool) $payment->fee_is_estimated,
                        'credited_grams' => (float) $payment->credited_grams,
                        'total_grams_in_scheme' => round($totalGramsForScheme, 6),
                        'payment_type' => $payment->payment_type,
                        'payment_status' => (int) $payment->payment_status,
                        'razorpay_order_id' => $payment->razorpay_order_id,
                        'razorpay_payment_id' => $payment->razorpay_payment_id,
                        'paid_at' => $payment->paid_at,
                        'created_at' => $payment->created_at,
                        'updated_at' => $payment->updated_at,
                    ],
                    'user_details' => [
                        'user_id' => (int) ($payment->user->id ?? 0),
                        'first_name' => $payment->user->first_name ?? '',
                        'last_name' => $payment->user->last_name ?? '',
                        'email' => $payment->user->email ?? '',
                        'mobile_no' => $payment->user->mobile_no ?? '',
                        'wallet_gold_balance' => (float) ($payment->user->wallet->gold_balance ?? 0),
                    ],
                    'scheme_details' => [
                        'scheme_id' => (int) ($payment->scheme->id ?? 0),
                        'scheme_name' => $payment->scheme->plan_name ?? '',
                        'minimum_amount' => $payment->scheme->min_amount ?? '',
                        'maximum_amount' => $payment->scheme->max_amount ?? '',
                        'plan_tenure' => $payment->scheme->plan_tenure ?? '',
                        'plan_tenure_unit' => $payment->scheme->plan_tenure_unit ?? '',
                    ]
                ];
            });
            return response()->json([
                'status' => 1,
                'message' => 'Payment history fetched successfully',
                'total_records' => $payments->count(),
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // user not joined scheme
    public function availableSchemes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }

        //  Get schemes already joined by user
        $joinedSchemeIds = UserScheme::where('user_id', $request->user_id)
            ->where('installments_paid', '>', 0)
            ->pluck('scheme_id')
            ->toArray();

        //  Get schemes NOT joined
        $schemes = Scheme::whereNotIn('id', $joinedSchemeIds)
            ->where('plan_status', 1) // optional: only active schemes
            ->get();

        if ($schemes->isEmpty()) {
            return response()->json([
                'status' => 0,
                'message' => 'No available schemes found',
                'data' => []
            ]);
        }

        return response()->json([
            'status' => 1,
            'message' => 'Available schemes fetched successfully',
            'data' => $schemes
        ]);
    }
    public function myExchangeSchemeById(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'user_scheme_id' => 'required|exists:user_schemes,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }
        $data = UserScheme::with('scheme')
            ->where('id', $request->user_scheme_id)
            ->where('user_id', $request->user_id) // security check
            // ->where('installments_paid', '>', 0)
            ->first();
        if (!$data) {
            return response()->json([
                'status' => 0,
                'message' => 'Scheme not found',
                'data' => null
            ]);
        }
        $exchangeStatusMap = [
            0 => 'Pending',
            1 => 'Approved',
            2 => 'Rejected'
        ];
        $data->exchange_status_label = $exchangeStatusMap[$data->exchange_status] ?? 'Unknown';
        return response()->json([
            'status' => 1,
            'message' => 'Scheme fetched successfully',
            'data' => $data
        ]);
    }
    public function joinExchangeScheme(Request $request)
    {
        $request->validate([
            'user_id'   => 'required|exists:users,id',
            'scheme_id' => 'required|exists:schemes,id',
        ]);
        $user = User::find($request->user_id);
        $scheme = Scheme::find($request->scheme_id);
        // Check scheme exists and is Exchange type
        if (!$scheme || $scheme->scheme_type !== 'Exchange') {
            return response()->json([
                'status'  => 0,
                'message' => 'Invalid exchange scheme'
            ], 400);
        }
        // Check if already joined
        $existing = UserScheme::where('user_id', $user->id)
            ->where('scheme_id', $scheme->id)
            ->first();

        if ($existing) {
            return response()->json([
                'status'  => 0,
                'message' => 'Already applied for this exchange scheme',
                'data'    => [
                    'user_scheme_id'  => $existing->id,
                    'scheme_id'       => $scheme->id,
                    'scheme_name'     => $scheme->plan_name,
                    'exchange_status' => $existing->exchange_status
                ]
            ]);
        }
          $userRequiredFields = [
            'first_name',
            'last_name',
            'mobile_no',
            'dob',
            'address',
            'city',
            'state',
            'landmark'
            // 'aadhar_front_image',
            // 'aadhar_back_image'
        ];
        $nomineeRequiredFields = [
            'nominee_name',
            'nominee_phone',
            'nominee_address',
            'nominee_relation',
            'nominee_dob'
            // 'nominee_aadhar_front',
            // 'nominee_aadhar_back_image'
        ];
        $userFilled = $this->isFilled($user, $userRequiredFields);
        $nomineeFilled = $this->isFilled($user, $nomineeRequiredFields);
        if (!$userFilled || !$nomineeFilled) {
            return response()->json([
                'status' => 0,
                'message' => 'Profile incomplete',
                'data' => [
                    'user_details' => $userFilled ? 'FILLED' : 'NOT_FILLED',
                    'nominee_details' => $nomineeFilled ? 'FILLED' : 'NOT_FILLED'
                ]
            ], 400);
        }
        // Create exchange entry
        $userScheme = UserScheme::create([
            'user_id'            => $user->id,
            'scheme_id'          => $scheme->id,
            'join_amount'        => 0,
            'saving_frequency'   => null,
            'plan_tenure'        => null,
            'plan_tenure_unit'   => null,
            'total_paid'         => 0,
            'installments_paid'  => 0,
            'status'             => 0, // normal scheme status
            'exchange_status'    => 0, // IMPORTANT (Pending)
            'joined_at'          => now(),
        ]);

        return response()->json([
            'status'  => 1,
            'message' => 'Exchange scheme request submitted successfully',
            'data'    => [
                'user_scheme_id' => $userScheme->id,
                'scheme_id'      => $scheme->id,
                'scheme_name'    => $scheme->plan_name,
                'exchange_status'=> 'Pending',
                'user_details' => $userFilled ? 'FILLED' : 'NOT_FILLED',
                'nominee_details' => $nomineeFilled ? 'FILLED' : 'NOT_FILLED'
            ]
        ]);
    }
    public function saveDeviceToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'device_token' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => implode(', ', $validator->errors()->all())
            ], 422);
        }

        $user = User::find($request->user_id);

        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'User not found'
            ], 404);
        }

        // Update device token
        $user->device_token = $request->device_token;
        // $user->device_type = $request->device_type;
        $user->save();
        return response()->json([
            'status' => 1,
            'message' => 'Device token saved successfully',
            'data' => [
                'user_id' => $user->id,
                'device_token' => $user->device_token
            ]
        ]);
    }
    
}
