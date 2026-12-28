<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;

class FirebaseService
{
    public static function send($tokens, $title, $body, $imageUrl = null)
    {
        $credentials = new \Google\Auth\Credentials\ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/firebase.messaging'],
            storage_path('app/firebase.json')
        );

        $accessToken = $credentials->fetchAuthToken()['access_token'];

        $projectId = config('app.firebase_project_id');

        $responses = [];

        foreach ($tokens as $token) {

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'image' => $imageUrl
                    ],
                    'data' => [
                        'title' => $title,
                        'message' => $body,
                        'image' => $imageUrl ?? ''
                    ]
                ]
            ];

            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", $payload);

            $responses[] = [
                'token' => $token,
                'status' => $response->status(),
                'response' => $response->json()
            ];
        }

        return $responses;
    }
}