<?php

namespace App\Libraries;

use Config\Pschool;
use RuntimeException;

/**
 * Klien Firebase Cloud Messaging HTTP v1.
 * Autentikasi memakai service account (JWT RS256 -> OAuth2 access token) tanpa dependensi tambahan.
 */
final class FcmClient
{
    public const RESULT_OK      = 'ok';
    public const RESULT_INVALID = 'invalid'; // token tidak terdaftar lagi, hapus dari DB
    public const RESULT_ERROR   = 'error';   // gagal sementara

    private Pschool $cfg;

    public function __construct()
    {
        $this->cfg = config(Pschool::class);
    }

    /**
     * @param array<string, string> $data
     */
    public function send(string $token, string $title, string $body, array $data = [], ?string $link = null): string
    {
        $brand   = (new \App\Services\SettingService())->get();
        $iconUrl = (string) ($brand['icon_192_url'] ?: base_url('assets/icons/icon-192.png'));

        $message = [
            'token'        => $token,
            'notification' => ['title' => $title, 'body' => $body],
            'data'         => array_map('strval', $data) + ['icon' => $iconUrl],
            'android'      => ['priority' => 'high', 'notification' => ['channel_id' => 'default']],
            'apns'         => ['payload' => ['aps' => ['sound' => 'default']]],
        ];

        $webpush = [
            'headers'      => ['Urgency' => 'high'],
            'notification' => [
                'title' => $title,
                'body'  => $body,
                'icon'  => $iconUrl,
                'badge' => $iconUrl,
            ],
        ];

        if ($link !== null && $link !== '') {
            $absolute = preg_match('#^https?://#i', $link) === 1 ? $link : site_url($link);
            $message['data']['link'] = $absolute;
            // FCM hanya menerima link HTTPS untuk webpush fcm_options.
            if (str_starts_with($absolute, 'https://')) {
                $webpush['fcm_options'] = ['link' => $absolute];
            }
        }
        $message['webpush'] = $webpush;

        $response = service('curlrequest', ['timeout' => 10, 'http_errors' => false])->post(
            "https://fcm.googleapis.com/v1/projects/{$this->cfg->fcmProjectId}/messages:send",
            [
                'headers' => ['Authorization' => 'Bearer ' . $this->accessToken()],
                'json'    => ['message' => $message],
            ]
        );

        $status = $response->getStatusCode();
        if ($status === 200) {
            return self::RESULT_OK;
        }

        $error = json_decode($response->getBody(), true)['error'] ?? [];
        $code  = '';
        foreach ($error['details'] ?? [] as $detail) {
            $code = $detail['errorCode'] ?? $code;
        }
        if ($status === 404 || $code === 'UNREGISTERED' || ($status === 400 && $code === 'INVALID_ARGUMENT')) {
            return self::RESULT_INVALID;
        }

        log_message('error', 'FCM gagal: HTTP {status} {code}', ['status' => $status, 'code' => $code]);

        return self::RESULT_ERROR;
    }

    private function accessToken(): string
    {
        $cacheKey = 'fcm_access_token';
        $cached   = cache($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $sa = json_decode((string) file_get_contents($this->cfg->fcmServiceAccountFullPath()), true);
        if (! is_array($sa) || empty($sa['client_email']) || empty($sa['private_key'])) {
            throw new RuntimeException('File service account FCM tidak valid.');
        }

        $tokenUri = $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token';
        $now      = time();
        $segments = [
            self::b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
            self::b64(json_encode([
                'iss'   => $sa['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => $tokenUri,
                'iat'   => $now,
                'exp'   => $now + 3600,
            ])),
        ];
        if (! openssl_sign(implode('.', $segments), $signature, $sa['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani JWT FCM.');
        }
        $segments[] = self::b64($signature);

        $response = service('curlrequest', ['timeout' => 10, 'http_errors' => false])->post($tokenUri, [
            'form_params' => [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => implode('.', $segments),
            ],
        ]);
        $json = json_decode($response->getBody(), true);
        if ($response->getStatusCode() !== 200 || empty($json['access_token'])) {
            throw new RuntimeException('Gagal mendapatkan access token FCM (HTTP ' . $response->getStatusCode() . ').');
        }

        cache()->save($cacheKey, $json['access_token'], max(60, (int) ($json['expires_in'] ?? 3600) - 120));

        return $json['access_token'];
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
