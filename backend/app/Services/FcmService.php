<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman push notification Firebase Cloud Messaging (HTTP v1).
 *
 * Kredensial dibaca dari setting `fcm_service_account_path` (path absolut ke
 * file service account JSON) atau config services.fcm.credentials. Jika belum
 * dikonfigurasi, notifikasi tetap disimpan di database dan push dilewati.
 */
class FcmService
{
    public function isConfigured(): bool
    {
        return $this->credentials() !== null;
    }

    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        $credentials = $this->credentials();

        if ($credentials === null) {
            return;
        }

        $tokens = DeviceToken::query()->where('user_id', $user->id)->pluck('token');

        if ($tokens->isEmpty()) {
            return;
        }

        try {
            $accessToken = $this->accessToken($credentials);

            foreach ($tokens as $token) {
                $response = Http::withToken($accessToken)
                    ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                        'message' => [
                            'token' => $token,
                            'notification' => ['title' => $title, 'body' => $body],
                            'data' => array_map('strval', $data),
                            'android' => ['priority' => 'high'],
                        ],
                    ]);

                if ($response->status() === 404 || $response->status() === 400) {
                    DeviceToken::query()->where('token', $token)->delete();
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim push notification FCM: '.$e->getMessage());
        }
    }

    /** @return array<string, string>|null */
    private function credentials(): ?array
    {
        $path = Setting::get('fcm_service_account_path') ?? config('services.fcm.credentials');

        if (! $path || ! is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || empty($json['client_email']) || empty($json['private_key']) || empty($json['project_id'])) {
            return null;
        }

        return $json;
    }

    /** @param array<string, string> $credentials */
    private function accessToken(array $credentials): string
    {
        $cacheKey = 'fcm_access_token_'.$credentials['project_id'];

        return Cache::remember($cacheKey, 3000, function () use ($credentials) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signature = '';
            openssl_sign($header.'.'.$claims, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

            $jwt = $header.'.'.$claims.'.'.$this->base64UrlEncode($signature);

            $response = Http::asForm()->post($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Gagal mendapatkan access token FCM: '.$response->body());
            }

            return $response->json('access_token');
        });
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
