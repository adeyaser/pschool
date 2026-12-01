<?php

namespace App\Services;

use App\Exceptions\DomainError;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Klien REST API Eksternal untuk penyimpanan media (Image / Video) pada Feed Aktivitas:
 * - Upload multipart (POST) ke endpoint eksternal
 * - Tampil/Streaming terproteksi (GET proxy via signed URL `/m/ext/...`, menyisipkan API Key / Bearer Token di sisi server)
 * - Hapus media (DELETE / POST) saat posting atau lampiran dihapus di Feed Aktivitas
 */
final class ExternalMediaClient
{
    /** @var array<string, mixed> */
    private array $cfg;

    public function __construct()
    {
        $this->cfg = (new SettingService())->getExternalMediaConfig();
    }

    public function isEnabled(): bool
    {
        return ! empty($this->cfg['enabled']) && ! empty($this->cfg['upload_url']);
    }

    public static function isExternalKey(?string $key): bool
    {
        return is_string($key) && (str_starts_with($key, 'ext/id/') || str_starts_with($key, 'ext/url/'));
    }

    /**
     * Unggah file lokal (WebP / MP4 / WebM / MOV) ke REST API eksternal.
     *
     * @return array{storage_key:string, thumb_key:?string}
     */
    public function upload(string $localPath, string $mimeType, string $filename, string $schoolId): array
    {
        if (! $this->isEnabled()) {
            throw new DomainError('REST API Eksternal Media belum diaktifkan.');
        }
        if (! is_file($localPath)) {
            throw new DomainError('File sementara media tidak ditemukan.');
        }

        $uploadUrl = (string) $this->cfg['upload_url'];
        $fieldName = (string) ($this->cfg['file_field'] ?: 'file');

        $ch = curl_init($uploadUrl);
        if ($ch === false) {
            throw new DomainError('Gagal menginisialisasi koneksi ke REST API Media Eksternal.');
        }

        $postFields = [
            $fieldName      => new \CURLFile($localPath, $mimeType, $filename),
            'school_id'     => $schoolId,
            'mime_type'     => $mimeType,
            'original_name' => $filename,
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $this->authHeaders()),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $raw    = curl_exec($ch);
        $err    = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $status < 200 || $status >= 300) {
            log_message('error', 'ExternalMedia upload failed: HTTP {status} {err}', ['status' => $status, 'err' => $err]);
            throw new DomainError('Gagal mengunggah media ke REST API eksternal (HTTP ' . ($status ?: 0) . ').');
        }

        $json = json_decode((string) $raw, true);
        if (! is_array($json)) {
            throw new DomainError('Respons REST API media eksternal bukan JSON yang valid.');
        }

        $data     = is_array($json['data'] ?? null) ? $json['data'] : $json;
        $remoteId = trim((string) ($data['id'] ?? $data['file_id'] ?? $data['media_id'] ?? $data['key'] ?? ''));
        $directUrl = trim((string) ($data['url'] ?? $data['file_url'] ?? $data['media_url'] ?? ''));
        $thumbId   = trim((string) ($data['thumb_id'] ?? ''));
        $thumbUrl  = trim((string) ($data['thumb_url'] ?? ''));

        if ($remoteId !== '') {
            $storageKey = 'ext/id/' . self::b64e($remoteId);
        } elseif ($directUrl !== '' && preg_match('#^https?://#i', $directUrl) === 1) {
            $storageKey = 'ext/url/' . self::b64e($directUrl);
        } else {
            throw new DomainError('REST API media eksternal tidak mengembalikan field `id` maupun `url`.');
        }

        $thumbKey = null;
        if ($thumbId !== '') {
            $thumbKey = 'ext/id/' . self::b64e($thumbId);
        } elseif ($thumbUrl !== '' && preg_match('#^https?://#i', $thumbUrl) === 1) {
            $thumbKey = 'ext/url/' . self::b64e($thumbUrl);
        }

        return [
            'storage_key' => $storageKey,
            'thumb_key'   => $thumbKey,
        ];
    }

    /**
     * Ambil & teruskan (proxy stream) gambar/video dari REST API eksternal ke browser
     * sambil menyisipkan API Key / Bearer Token secara aman di sisi server + mendukung HTTP Range.
     */
    public function stream(string $key, int $exp, RequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $targetUrl = $this->resolveGetUrl($key);
        if ($targetUrl === null) {
            return $response->setStatusCode(404);
        }

        $headers = $this->authHeaders();
        $range   = trim($request->getHeaderLine('Range'));
        if ($range !== '') {
            $headers[] = 'Range: ' . $range;
        }

        $respHeaders = [];
        $ch          = curl_init($targetUrl);
        if ($ch === false) {
            return $response->setStatusCode(502);
        }

        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$respHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ctype  = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: ($respHeaders['content-type'] ?? 'application/octet-stream'));
        curl_close($ch);

        if ($body === false || $status < 200 || $status >= 400) {
            return $response->setStatusCode($status >= 400 ? $status : 502);
        }

        $isDownload = $request->getGet('dl') === '1';
        $ext        = match (strtolower(explode(';', $ctype)[0])) {
            'image/webp'      => 'webp',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'video/mp4'       => 'mp4',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
            default           => 'bin',
        };
        $disp = $isDownload
            ? 'attachment; filename="aktivitas-' . substr(md5($key), 0, 8) . '.' . $ext . '"'
            : 'inline';

        $response->setStatusCode($status)
            ->setHeader('Content-Type', $ctype)
            ->setHeader('Cache-Control', 'private, max-age=' . max(0, $exp - time()))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', $disp);

        if (! empty($respHeaders['accept-ranges'])) {
            $response->setHeader('Accept-Ranges', $respHeaders['accept-ranges']);
        }
        if (! empty($respHeaders['content-range'])) {
            $response->setHeader('Content-Range', $respHeaders['content-range']);
        }
        $response->setHeader('Content-Length', (string) strlen((string) $body));

        return $response->setBody((string) $body);
    }

    /**
     * Hapus gambar/video di REST API eksternal saat posting atau lampiran dihapus.
     */
    public function delete(string $key): void
    {
        $deleteUrl = $this->resolveDeleteUrl($key);
        if ($deleteUrl === null) {
            return;
        }

        $method = strtoupper((string) ($this->cfg['delete_method'] ?? 'DELETE'));
        if (! in_array($method, ['DELETE', 'POST'], true)) {
            $method = 'DELETE';
        }

        $ch = curl_init($deleteUrl);
        if ($ch === false) {
            return;
        }

        $opts = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $this->authHeaders()),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
        ];
        if ($method === 'POST') {
            $remoteId            = $this->extractId($key);
            $opts[CURLOPT_POST]  = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode(['id' => $remoteId]);
            $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }

        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        curl_close($ch);
    }

    private function resolveGetUrl(string $key): ?string
    {
        if (str_starts_with($key, 'ext/url/')) {
            $url = self::b64d(substr($key, 8));

            return preg_match('#^https?://#i', $url) === 1 ? $url : null;
        }
        if (str_starts_with($key, 'ext/id/')) {
            $id  = self::b64d(substr($key, 7));
            $tpl = trim((string) ($this->cfg['get_url'] ?? ''));
            if ($id === '' || $tpl === '') {
                return null;
            }

            return str_contains($tpl, '{id}')
                ? str_replace('{id}', rawurlencode($id), $tpl)
                : rtrim($tpl, '/') . '/' . rawurlencode($id);
        }

        return null;
    }

    private function resolveDeleteUrl(string $key): ?string
    {
        $id  = $this->extractId($key);
        $tpl = trim((string) ($this->cfg['delete_url'] ?? ''));
        if ($id === '' || $tpl === '') {
            return null;
        }

        return str_contains($tpl, '{id}')
            ? str_replace('{id}', rawurlencode($id), $tpl)
            : rtrim($tpl, '/') . '/' . rawurlencode($id);
    }

    private function extractId(string $key): string
    {
        if (str_starts_with($key, 'ext/id/')) {
            return self::b64d(substr($key, 7));
        }
        if (str_starts_with($key, 'ext/url/')) {
            $url = self::b64d(substr($key, 8));

            return basename((string) parse_url($url, PHP_URL_PATH));
        }

        return '';
    }

    /** @return list<string> */
    private function authHeaders(): array
    {
        $type = (string) ($this->cfg['auth_type'] ?? 'bearer');
        $key  = (string) ($this->cfg['api_key'] ?? '');
        if ($key === '' || $type === 'none') {
            return [];
        }
        if ($type === 'x-api-key') {
            return ['X-API-Key: ' . $key];
        }

        return ['Authorization: Bearer ' . $key];
    }

    private static function b64e(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function b64d(string $enc): string
    {
        $pad = strlen($enc) % 4;
        if ($pad > 0) {
            $enc .= str_repeat('=', 4 - $pad);
        }
        $dec = base64_decode(strtr($enc, '-_', '+/'), true);

        return is_string($dec) ? $dec : '';
    }
}
