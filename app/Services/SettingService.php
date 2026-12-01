<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Pschool;

/**
 * Pengelolaan identitas sistem (white-label): nama sistem, nama singkat PWA, tagline, dan logo.
 * Di-cache per-request agar tidak menambah beban kueri pada setiap halaman.
 */
final class SettingService
{
    /** @var ?array<string, mixed> */
    private static ?array $cache = null;

    private BaseConnection $db;
    private Pschool $cfg;

    public function __construct()
    {
        $this->db  = db_connect();
        $this->cfg = config(Pschool::class);
    }

    public static function forget(): void
    {
        self::$cache = null;
    }

    /**
     * Ambil identitas sistem aktif (selalu aman walau tabel belum terisi).
     *
     * @return array{
     *   app_name: string,
     *   app_short_name: string,
     *   app_tagline: string,
     *   initials: string,
     *   logo_dir: ?string,
     *   logo_url: ?string,
     *   icon_192_url: string,
     *   icon_512_url: string,
     *   apple_touch_icon_url: string
     * }
     */
    public function get(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $map = [];
        try {
            $rows = $this->db->table('app_settings')->get()->getResultArray();
            foreach ($rows as $row) {
                $map[(string) $row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable) {
            // Fallback ke nilai bawaan bila tabel belum dimigrasi.
        }

        $appName   = trim((string) ($map['app_name'] ?? '')) ?: $this->cfg->appName;
        $shortName = trim((string) ($map['app_short_name'] ?? '')) ?: mb_substr($appName, 0, 24);
        $tagline   = trim((string) ($map['app_tagline'] ?? '')) ?: 'Operasional Preschool & Daycare Multi-Cabang';
        $logoDir   = isset($map['logo_path']) && is_string($map['logo_path']) && trim($map['logo_path']) !== ''
            ? trim($map['logo_path'])
            : null;

        $logoRel = $logoDir !== null ? $logoDir . '/logo.webp' : null;
        $hasLogo = $logoRel !== null && is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logoRel));
        if (! $hasLogo) {
            $logoDir = null;
        }

        $hasFavicon = $hasLogo && is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logoDir . '/favicon.png'));
        $tawkProp   = trim((string) ($map['tawk_property_id'] ?? ''));
        $tawkWidget = trim((string) ($map['tawk_widget_id'] ?? '')) ?: 'default';
        $tawkScope  = in_array((string) ($map['tawk_scope'] ?? 'landing'), ['landing', 'all', 'off'], true)
            ? (string) ($map['tawk_scope'] ?? 'landing')
            : 'landing';
        $tawkUrl = ($tawkProp !== '' && $tawkScope !== 'off')
            ? 'https://embed.tawk.to/' . $tawkProp . '/' . $tawkWidget
            : null;

        $brand = [
            'app_name'                => $appName,
            'app_short_name'          => $shortName,
            'app_tagline'             => $tagline,
            'initials'                => $this->makeInitials($shortName ?: $appName),
            'logo_dir'                => $logoDir,
            'logo_url'                => $hasLogo ? asset($logoRel) : null,
            'favicon_url'             => $hasFavicon
                ? asset($logoDir . '/favicon.png')
                : ($hasLogo ? asset($logoDir . '/icon-192.png') : asset('assets/icons/icon-192.png')),
            'icon_192_url'            => $hasLogo ? asset($logoDir . '/icon-192.png') : asset('assets/icons/icon-192.png'),
            'icon_512_url'            => $hasLogo ? asset($logoDir . '/icon-512.png') : asset('assets/icons/icon-512.png'),
            'apple_touch_icon_url'    => $hasLogo ? asset($logoDir . '/apple-touch-icon.png') : asset('assets/icons/apple-touch-icon.png'),
            'tawk_property_id'        => $tawkProp,
            'tawk_widget_id'          => $tawkWidget,
            'tawk_scope'              => $tawkScope,
            'tawk_embed_url'          => $tawkUrl,
            'ext_media_enabled'       => ((string) ($map['ext_media_enabled'] ?? '0')) === '1',
            'ext_media_upload_url'    => trim((string) ($map['ext_media_upload_url'] ?? '')),
            'ext_media_get_url'       => trim((string) ($map['ext_media_get_url'] ?? '')),
            'ext_media_delete_url'    => trim((string) ($map['ext_media_delete_url'] ?? '')),
            'ext_media_delete_method' => in_array(strtoupper((string) ($map['ext_media_delete_method'] ?? 'DELETE')), ['DELETE', 'POST'], true)
                ? strtoupper((string) ($map['ext_media_delete_method'] ?? 'DELETE'))
                : 'DELETE',
            'ext_media_auth_type'     => in_array((string) ($map['ext_media_auth_type'] ?? 'bearer'), ['bearer', 'x-api-key', 'none'], true)
                ? (string) ($map['ext_media_auth_type'] ?? 'bearer')
                : 'bearer',
            'ext_media_file_field'    => trim((string) ($map['ext_media_file_field'] ?? '')) ?: 'file',
            'ext_media_has_key'       => trim((string) ($map['ext_media_api_key'] ?? '')) !== '',
        ];

        self::$cache = $brand;

        return $brand;
    }

    /**
     * Ambil konfigurasi lengkap REST API Eksternal Media termasuk API Key terdekripsi
     * (khusus pemakaian internal server oleh `ExternalMediaClient`, tidak pernah dikirim ke browser).
     *
     * @return array<string, mixed>
     */
    public function getExternalMediaConfig(): array
    {
        $brand  = $this->get();
        $apiKey = '';
        try {
            $row = $this->db->table('app_settings')
                ->select('setting_value')
                ->where('setting_key', 'ext_media_api_key')
                ->get()->getRowArray();
            $enc = trim((string) ($row['setting_value'] ?? ''));
            if ($enc !== '') {
                $raw = base64_decode($enc, true);
                if (is_string($raw) && $raw !== '') {
                    $apiKey = (string) \Config\Services::encrypter()->decrypt($raw);
                }
            }
        } catch (\Throwable) {
            $apiKey = '';
        }

        return [
            'enabled'       => $brand['ext_media_enabled'],
            'upload_url'    => $brand['ext_media_upload_url'],
            'get_url'       => $brand['ext_media_get_url'],
            'delete_url'    => $brand['ext_media_delete_url'],
            'delete_method' => $brand['ext_media_delete_method'],
            'auth_type'     => $brand['ext_media_auth_type'],
            'file_field'    => $brand['ext_media_file_field'],
            'api_key'       => $apiKey,
        ];
    }

    /**
     * Simpan perubahan nama sistem, nama singkat, tagline, dan/atau logo.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function save(array $actor, array $input, ?UploadedFile $logoFile = null): array
    {
        if (! in_array($actor['role'] ?? '', ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya Admin atau Direktris yang dapat mengubah pengaturan sistem.');
        }

        $appName   = trim((string) ($input['app_name'] ?? ''));
        $shortName = trim((string) ($input['app_short_name'] ?? ''));
        $tagline   = trim((string) ($input['app_tagline'] ?? ''));

        if ($appName === '' || mb_strlen($appName) < 2 || mb_strlen($appName) > 80) {
            throw new DomainError('Nama sistem wajib diisi (2–80 karakter).');
        }
        if ($shortName === '') {
            $shortName = mb_substr($appName, 0, 20);
        } elseif (mb_strlen($shortName) > 24) {
            throw new DomainError('Nama singkat maksimal 24 karakter.');
        }
        if (mb_strlen($tagline) > 160) {
            throw new DomainError('Tagline maksimal 160 karakter.');
        }

        $current = $this->get();
        $logoDir = $current['logo_dir'];
        $media   = new MediaService();

        if (! empty($input['remove_logo']) && $logoDir !== null) {
            $media->deleteLogo($logoDir);
            $logoDir = null;
        }

        if ($logoFile !== null && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newDir = $media->storeLogo($logoFile);
            if ($logoDir !== null && $logoDir !== $newDir) {
                $media->deleteLogo($logoDir);
            }
            $logoDir = $newDir;
        }

        $now   = now_utc();
        $pairs = [
            'app_name'       => $appName,
            'app_short_name' => $shortName,
            'app_tagline'    => $tagline,
            'logo_path'      => $logoDir,
        ];

        // Simpan konfigurasi Live Chat Tawk.to (aman XSS: hanya mengekstrak & memvalidasi ID resmi embed.tawk.to).
        if (array_key_exists('tawk_input', $input) || array_key_exists('tawk_property_id', $input) || array_key_exists('tawk_scope', $input)) {
            [$tawkProp, $tawkWidget] = $this->parseTawkConfig(
                (string) ($input['tawk_input'] ?? ''),
                (string) ($input['tawk_property_id'] ?? $current['tawk_property_id']),
                (string) ($input['tawk_widget_id'] ?? $current['tawk_widget_id'])
            );
            $tawkScope = in_array((string) ($input['tawk_scope'] ?? $current['tawk_scope']), ['landing', 'all', 'off'], true)
                ? (string) ($input['tawk_scope'] ?? $current['tawk_scope'])
                : 'landing';

            $pairs['tawk_property_id'] = $tawkProp;
            $pairs['tawk_widget_id']   = $tawkWidget;
            $pairs['tawk_scope']       = $tawkScope;
        }

        // Simpan konfigurasi REST API Eksternal Media Feed (Image / Video)
        if (array_key_exists('ext_media_enabled', $input) || array_key_exists('ext_media_upload_url', $input)) {
            $extEnabled   = ((string) ($input['ext_media_enabled'] ?? '0')) === '1';
            $uploadUrl    = trim((string) ($input['ext_media_upload_url'] ?? ''));
            $getUrl       = trim((string) ($input['ext_media_get_url'] ?? ''));
            $deleteUrl    = trim((string) ($input['ext_media_delete_url'] ?? ''));
            $deleteMethod = strtoupper(trim((string) ($input['ext_media_delete_method'] ?? 'DELETE')));
            if (! in_array($deleteMethod, ['DELETE', 'POST'], true)) {
                $deleteMethod = 'DELETE';
            }
            $authType = trim((string) ($input['ext_media_auth_type'] ?? 'bearer'));
            if (! in_array($authType, ['bearer', 'x-api-key', 'none'], true)) {
                $authType = 'bearer';
            }
            $fileField = preg_replace('/[^a-zA-Z0-9_\-]/', '', trim((string) ($input['ext_media_file_field'] ?? 'file'))) ?: 'file';

            foreach (['URL Upload' => $uploadUrl, 'URL Tampil (GET)' => $getUrl, 'URL Hapus' => $deleteUrl] as $lbl => $u) {
                if ($u !== '' && preg_match('#^https?://#i', $u) !== 1) {
                    throw new DomainError("{$lbl} REST API Eksternal harus diawali http:// atau https://.");
                }
            }
            if ($extEnabled && $uploadUrl === '') {
                throw new DomainError('URL Upload REST API Eksternal wajib diisi saat status Aktif.');
            }

            $pairs['ext_media_enabled']       = $extEnabled ? '1' : '0';
            $pairs['ext_media_upload_url']    = $uploadUrl;
            $pairs['ext_media_get_url']       = $getUrl;
            $pairs['ext_media_delete_url']    = $deleteUrl;
            $pairs['ext_media_delete_method'] = $deleteMethod;
            $pairs['ext_media_auth_type']     = $authType;
            $pairs['ext_media_file_field']    = $fileField;

            $newApiKey = trim((string) ($input['ext_media_api_key'] ?? ''));
            if (! empty($input['ext_media_clear_key'])) {
                $pairs['ext_media_api_key'] = '';
            } elseif ($newApiKey !== '') {
                $pairs['ext_media_api_key'] = base64_encode(\Config\Services::encrypter()->encrypt($newApiKey));
            }
        }

        foreach ($pairs as $key => $val) {
            $exists = $this->db->table('app_settings')->where('setting_key', $key)->countAllResults() > 0;
            if ($exists) {
                $this->db->table('app_settings')->where('setting_key', $key)->update([
                    'setting_value' => $val,
                    'updated_by'    => $actor['id'],
                    'updated_at'    => $now,
                ]);
            } else {
                $this->db->table('app_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_by'    => $actor['id'],
                    'updated_at'    => $now,
                ]);
            }
        }

        audit('settings.update_branding', 'app_settings', null, [
            'has_logo' => $logoDir !== null,
        ], $actor['school_id'] ?? null);

        self::forget();

        return $this->get();
    }

    /**
     * Ekstrak & validasi Property ID + Widget ID Tawk.to dari URL/snippet atau input manual.
     * Menolak kode/skrip tidak sah agar bebas celah XSS.
     *
     * @return array{0: string, 1: string}
     */
    private function parseTawkConfig(string $rawSnippet, string $propInput, string $widgetInput): array
    {
        $snippet = trim($rawSnippet);
        if ($snippet !== '') {
            if (preg_match('#(?:embed\.tawk\.to|tawk\.to/chat)/([a-f0-9]{20,32})/([a-z0-9_-]{3,32})#i', $snippet, $m) === 1) {
                return [strtolower($m[1]), $m[2]];
            }
            if (preg_match('#^([a-f0-9]{20,32})/([a-z0-9_-]{3,32})$#i', $snippet, $m) === 1) {
                return [strtolower($m[1]), $m[2]];
            }
            throw new DomainError('Format Tawk.to tidak dikenali. Tempel URL/kode dari tawk.to (mis. https://embed.tawk.to/PROPERTY_ID/WIDGET_ID).');
        }

        $prop   = trim($propInput);
        $widget = trim($widgetInput) ?: 'default';
        if ($prop === '') {
            return ['', 'default'];
        }
        if (preg_match('/^[a-f0-9]{20,32}$/i', $prop) !== 1) {
            throw new DomainError('Property ID Tawk.to tidak valid (20–32 karakter heksadesimal).');
        }
        if (preg_match('/^[a-z0-9_-]{3,32}$/i', $widget) !== 1) {
            throw new DomainError('Widget ID Tawk.to tidak valid (gunakan huruf/angka, mis. default atau 1i...).');
        }

        return [strtolower($prop), $widget];
    }

    private function makeInitials(string $name): string
    {
        $clean = trim($name);
        if ($clean === '') {
            return 'PS';
        }
        $parts = preg_split('/\s+/', $clean) ?: [];
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($clean, 0, 2));
    }
}
