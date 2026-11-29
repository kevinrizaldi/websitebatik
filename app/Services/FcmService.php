<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Send push notification to a specific user using FCM token.
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): bool
    {
        if (empty($user->fcm_token)) {
            Log::info("FCM: User {$user->id} does not have an FCM token. Skipped push.");
            return false;
        }

        return $this->sendToToken($user->fcm_token, $title, $body, $data);
    }

    /**
     * Send push notification to a raw device token using FCM HTTP v1 API.
     */
    public function sendToToken(string $deviceToken, string $title, string $body, array $data = []): bool
    {
        // 1. Prioritaskan FCM HTTP v1 API via Service Account JSON
        $credentialsPath = storage_path('app/firebase/firebase_credentials.json');
        if (file_exists($credentialsPath)) {
            return $this->sendViaHttpV1($credentialsPath, $deviceToken, $title, $body, $data);
        }

        // 2. Fallback ke Legacy Server Key
        $serverKey = config('services.fcm.server_key') ?: env('FCM_SERVER_KEY');
        if (!empty($serverKey)) {
            return $this->sendViaLegacy($serverKey, $deviceToken, $title, $body, $data);
        }

        // 3. Simulasi log jika belum ada kredensial
        Log::info("FCM (Simulation/No Credentials): Push sent to token {$deviceToken}", [
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
        return true;
    }

    /**
     * Send push notification using modern Firebase Cloud Messaging HTTP v1 API.
     */
    protected function sendViaHttpV1(string $credentialsPath, string $deviceToken, string $title, string $body, array $data = []): bool
    {
        try {
            $json = json_decode(file_get_contents($credentialsPath), true);
            if (!is_array($json) || empty($json['project_id']) || empty($json['client_email']) || empty($json['private_key'])) {
                Log::error("FCM v1: Invalid service account credentials JSON.");
                return false;
            }

            $projectId = $json['project_id'];
            $accessToken = $this->getGoogleAccessToken($json);

            if (!$accessToken) {
                Log::error("FCM v1: Failed to acquire Google OAuth2 access token.");
                return false;
            }

            // Pastikan semua nilai pada array 'data' adalah string (persyaratan FCM v1)
            $stringData = [];
            foreach ($data as $key => $val) {
                $stringData[(string) $key] = is_scalar($val) ? (string) $val : json_encode($val);
            }

            $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->post($url, [
                'message' => [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $stringData,
                    'android' => [
                        'priority' => 'high',
                        'notification' => [
                            'sound' => 'default',
                            'channel_id' => 'high_importance_channel',
                        ],
                    ],
                ],
            ]);

            if ($response->successful()) {
                Log::info("FCM v1: Push notification sent successfully to token.", ['response' => $response->json()]);
                return true;
            }

            Log::warning("FCM v1: Push notification failed: {$response->body()}");
            return false;
        } catch (\Throwable $e) {
            Log::error("FCM v1 Exception: " . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }

    /**
     * Generate or fetch cached OAuth2 Access Token using Google Service Account JWT.
     */
    protected function getGoogleAccessToken(array $serviceAccount): ?string
    {
        $cacheKey = 'fcm_google_access_token_' . md5($serviceAccount['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($serviceAccount) {
            $now = time();
            $header = ['alg' => 'RS256', 'typ' => 'JWT'];
            $claim = [
                'iss' => $serviceAccount['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ];

            $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
            $base64UrlClaim = $this->base64UrlEncode(json_encode($claim));
            $signatureInput = $base64UrlHeader . '.' . $base64UrlClaim;

            $signature = '';
            $binaryKey = openssl_pkey_get_private($serviceAccount['private_key']);
            if (!$binaryKey) {
                Log::error("FCM v1: Invalid private key format in service account JSON.");
                return null;
            }

            if (!openssl_sign($signatureInput, $signature, $binaryKey, OPENSSL_ALGO_SHA256)) {
                Log::error("FCM v1: OpenSSL signing failed.");
                return null;
            }

            $jwt = $signatureInput . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->successful()) {
                return $response->json()['access_token'] ?? null;
            }

            Log::error("FCM v1: OAuth2 token exchange error: " . $response->body());
            return null;
        });
    }

    /**
     * Send push notification using legacy FCM server key.
     */
    protected function sendViaLegacy(string $serverKey, string $deviceToken, string $title, string $body, array $data = []): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $deviceToken,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'sound' => 'default',
                    'badge' => 1,
                ],
                'data' => $data,
                'priority' => 'high',
            ]);

            if ($response->successful()) {
                Log::info("FCM Legacy: Push notification sent successfully.", ['response' => $response->json()]);
                return true;
            }

            Log::warning("FCM Legacy failed: {$response->body()}");
            return false;
        } catch (\Throwable $e) {
            Log::error("FCM Legacy Exception: " . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }

    protected function base64UrlEncode(string $data): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }
}
