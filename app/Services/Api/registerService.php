<?php

namespace App\Services\Api;

class registerService
{
    /**
     * Generate OTP and send SMS
     */
    public function generateOtp(string $phone): array
    {
        // STEP 1: Generate 4-digit OTP
        $otp = rand(1000, 9999);

        // STEP 2: Save OTP (STATIC FOR NOW)
        // -------------------------------
        // Later you will:
        // DB::table('user_otps')->insert([
        //     'phone' => $phone,
        //     'otp' => $otp,
        //     'expires_at' => now()->addMinutes(5),
        // ]);

        // STEP 3: Send OTP SMS (STATIC FOR NOW)
        // ------------------------------------
        // Later you will call:
        // $this->sendOtpSms($phone, $otp);

        return [
            'status'  => true,
            'message' => 'OTP generated successfully',
            'data'    => [
                'phone' => $phone,
                'otp'   => $otp // ⚠ REMOVE this in production
            ]
        ];
    }

    /**
     * Verify OTP
     */
    public function verifyOtp(string $phone, string $otp): array
    {
        // STEP 1: Fetch OTP from DB (STATIC)
        // ---------------------------------
        // Later:
        // $record = DB::table('user_otps')
        //     ->where('phone', $phone)
        //     ->where('otp', $otp)
        //     ->first();

        $staticOtp = '1234'; // temporary for testing

        if ($otp !== $staticOtp) {
            return [
                'status'  => false,
                'message' => 'Invalid OTP'
            ];
        }

        // STEP 2: OTP verified successfully
        // --------------------------------
        // Later:
        // - Mark OTP as used
        // - Create user if not exists
        // - Generate auth token

        return [
            'status'  => true,
            'message' => 'OTP verified successfully',
            'data'    => [
                'phone' => $phone
            ]
        ];
    }

    /**
     * SMS SENDING FUNCTION (PLACEHOLDER)
     */
    private function sendOtpSms(string $phone, int $otp): void
    {
        // LATER YOU WILL ADD:
        // - API Key
        // - cURL / HTTP client
        // - SMS gateway endpoint

        // Example message:
        // "Your OTP is 4821. Valid for 5 minutes."
    }
}
