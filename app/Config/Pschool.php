<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi khusus aplikasi. Semua nilai dapat ditimpa lewat .env
 * dengan prefix `pschool.` (contoh: pschool.imageMaxKb = 600).
 */
class Pschool extends BaseConfig
{
    public string $appName = 'PSchool';

    // Media
    public string $mediaSigningKey = '';
    public int $mediaUrlTtl        = 900; // detik, ≤15 menit (database.md)
    public int $imageMaxKb         = 600;
    public int $videoMaxKb         = 15360;
    public int $videoMaxSeconds    = 60;
    public int $docMaxKb           = 2048;
    public int $themeBgMaxKb       = 400;
    public int $logoMaxKb          = 300;
    public int $thumbMaxKb         = 200;
    public int $avatarMaxKb        = 200;
    public int $maxFilesPerPost    = 10;
    public int $imageMaxDimension  = 1600;
    public int $thumbDimension     = 480;

    /** @var list<string> */
    public array $imageMimes = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var list<string> */
    public array $videoMimes = ['video/mp4', 'video/webm', 'video/quicktime'];

    /** @var list<string> */
    public array $docMimes = ['application/pdf'];

    // API token
    public int $accessTokenTtl  = 3600;        // 1 jam
    public int $refreshTokenTtl = 2592000;     // 30 hari

    // FCM
    public string $fcmProjectId          = '';
    public string $fcmServiceAccountPath = '';
    public string $fcmPushMode           = 'sync'; // sync | queue
    public string $fcmWebApiKey          = '';
    public string $fcmWebAuthDomain      = '';
    public string $fcmWebMessagingSenderId = '';
    public string $fcmWebAppId           = '';
    public string $fcmWebVapidKey        = '';

    // Pembayaran
    public string $midtransServerKey = '';
    public bool $midtransProduction  = false;

    // CORS API (dipisah koma)
    public string $apiAllowedOrigins = '';

    // Feed
    public int $feedPageSize = 10;

    public function fcmServiceAccountFullPath(): string
    {
        $path = trim($this->fcmServiceAccountPath);
        if ($path === '') {
            return '';
        }
        if (is_file($path)) {
            return $path;
        }
        $fromRoot = ROOTPATH . ltrim($path, '/\\');

        return is_file($fromRoot) ? $fromRoot : $path;
    }

    public function fcmEnabled(): bool
    {
        $full = $this->fcmServiceAccountFullPath();

        return $this->fcmProjectId !== '' && $full !== '' && is_file($full);
    }

    public function fcmWebEnabled(): bool
    {
        return $this->fcmWebApiKey !== '' && $this->fcmWebVapidKey !== '' && $this->fcmWebAppId !== '';
    }

    public function midtransEnabled(): bool
    {
        return $this->midtransServerKey !== '';
    }
}
