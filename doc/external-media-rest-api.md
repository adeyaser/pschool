# REST API Eksternal — Media Feed Aktivitas (Image / Video) dengan CodeIgniter 4

Dokumen ini adalah kontrak API dan panduan lengkap membuat server **REST API Media Eksternal menggunakan CodeIgniter 4 (CI4)** yang terhubung langsung dengan fitur **Pengaturan Sistem → REST API Eksternal — Media Feed Aktivitas** (`/settings`) di **PSchool**.

---

## 1. Alur Kerja Integrasi dengan PSchool

```mermaid
sequenceDiagram
  participant User as Guru/Admin (Browser)
  participant PS as PSchool (/feed & /m/ext/...)
  participant Ext as CI4 Media Server Eksternal

  User->>PS: Upload Foto/Video di /feed
  PS->>PS: Validasi MIME/KB + Kompresi WebP (bebas EXIF)
  PS->>Ext: POST /api/v1/media/upload (multipart + Bearer/X-API-Key)
  Ext-->>PS: 201 JSON { ok: true, data: { id, url } }
  PS-->>User: Simpan storage_key = ext/id/<base64(id)>

  User->>PS: Tampil Foto/Video via Signed URL (/m/ext/id/...)
  PS->>Ext: GET /api/v1/media/{id} (+ Header Auth + Range)
  Ext-->>PS: 200 / 206 Binary Stream (WebP / MP4 / WebM)
  PS-->>User: Teruskan stream (API Key aman di server)

  User->>PS: Hapus Media / Posting di /feed
  PS->>Ext: DELETE /api/v1/media/{id} (+ Header Auth)
  Ext-->>PS: 200 JSON { ok: true }
```

---

## 2. Kontrak Endpoint yang Dibutuhkan PSchool

| Operasi | Method & Path | Header Auth | Request | Response Sukses |
|---|---|---|---|---|
| **Upload** | `POST /api/v1/media/upload` | `Authorization: Bearer <TOKEN>` atau `X-API-Key: <TOKEN>` | `multipart/form-data`: `file`, `school_id`, `mime_type`, `original_name` | `201 Created`: `{"ok":true,"data":{"id":"...","url":"..."}}` |
| **Tampil (GET)** | `GET /api/v1/media/{id}` | Sama dengan di atas (+ opsional `Range: bytes=0-...`) | Path param `{id}` | `200 OK` / `206 Partial Content` + binary file + `Content-Type` |
| **Hapus** | `DELETE /api/v1/media/{id}` (atau `POST` JSON `{"id":"..."}`) | Sama dengan di atas | Path param `{id}` | `200 OK`: `{"ok":true,"deleted":true}` |

---

## 3. Implementasi Server REST API Menggunakan CodeIgniter 4

### 3.1. Instalasi Proyek CI4 Baru
```bash
composer create-project codeigniter4/appstarter pschool-media-api
cd pschool-media-api
```

### 3.2. Konfigurasi `.env`
```ini
CI_ENVIRONMENT = production
app.baseURL = 'https://media.domain-anda.com/'
app.indexPage = ''

database.default.hostname = localhost
database.default.database = media_api_db
database.default.username = media_api_user
database.default.password = 'PASSWORD_KUAT'
database.default.DBDriver = MySQLi

# Token rahasia yang sama dimasukkan ke /settings PSchool
mediaApi.token = 'GANTI_DENGAN_64_CHAR_RANDOM_HEX'
```

### 3.3. Migrasi Database (`app/Database/Migrations/2026-12-01-000001_CreateMediaObjectsTable.php`)
```php
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMediaObjectsTable extends Migration
{
    public function up(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS media_objects (
            id CHAR(36) NOT NULL PRIMARY KEY,
            school_id VARCHAR(64) NULL,
            original_name VARCHAR(255) NOT NULL,
            mime_type VARCHAR(80) NOT NULL,
            size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
            storage_path VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_media_school (school_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->forge->dropTable('media_objects', true);
    }
}
```
Jalankan: `php spark migrate`

### 3.4. Filter Autentikasi API Key / Bearer Token (`app/Filters/MediaApiAuthFilter.php`)
```php
<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class MediaApiAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expected = trim((string) env('mediaApi.token', ''));
        if ($expected === '') {
            return service('response')->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'mediaApi.token belum dikonfigurasi di server.',
            ]);
        }

        $provided = '';
        $auth     = trim($request->getHeaderLine('Authorization'));
        if (str_starts_with($auth, 'Bearer ')) {
            $provided = trim(substr($auth, 7));
        }
        if ($provided === '') {
            $provided = trim($request->getHeaderLine('X-API-Key'));
        }

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return service('response')->setStatusCode(401)->setJSON([
                'ok'      => false,
                'message' => 'Unauthorized: API Key atau Bearer Token tidak valid.',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
```

Daftarkan alias filter di `app/Config/Filters.php`:
```php
public array $aliases = [
    // ...
    'mediaauth' => \App\Filters\MediaApiAuthFilter::class,
];
```
Dan pastikan `api/*` dikecualikan dari CSRF:
```php
public array $globals = [
    'before' => [
        'csrf' => ['except' => ['api/*']],
    ],
];
```

### 3.5. Controller REST API Media (`app/Controllers/Api/MediaApiController.php`)
```php
<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MediaApiController extends BaseController
{
    private const ALLOWED_MIMES = [
        'image/webp', 'image/jpeg', 'image/png',
        'video/mp4', 'video/webm', 'video/quicktime',
    ];

    private function storageRoot(): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'feed_media' . DIRECTORY_SEPARATOR;
    }

    /**
     * POST /api/v1/media/upload
     */
    public function upload(): ResponseInterface
    {
        $file = $this->request->getFile('file');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => 'Field multipart `file` wajib diisi dan valid.',
            ]);
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return $this->response->setStatusCode(415)->setJSON([
                'ok'      => false,
                'message' => 'Tipe file tidak diizinkan: ' . $mime,
            ]);
        }

        $ext = match ($mime) {
            'image/webp'      => 'webp',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'video/mp4'       => 'mp4',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
            default           => 'bin',
        };

        $id       = sprintf('%s-%s-%s-%s-%s', bin2hex(random_bytes(4)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)), bin2hex(random_bytes(6)));
        $subDir   = date('Y/m');
        $relPath  = $subDir . '/' . $id . '.' . $ext;
        $fullDir  = $this->storageRoot() . str_replace('/', DIRECTORY_SEPARATOR, $subDir);

        if (! is_dir($fullDir)) {
            mkdir($fullDir, 0755, true);
        }

        $file->move($fullDir, $id . '.' . $ext);
        $fullFile = $fullDir . DIRECTORY_SEPARATOR . $id . '.' . $ext;

        db_connect()->table('media_objects')->insert([
            'id'            => $id,
            'school_id'     => trim((string) ($this->request->getPost('school_id') ?? '')) ?: null,
            'original_name' => mb_substr((string) ($this->request->getPost('original_name') ?: $file->getClientName()), 0, 255),
            'mime_type'     => $mime,
            'size_bytes'    => (int) filesize($fullFile),
            'storage_path'  => $relPath,
            'created_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'ok'   => true,
            'data' => [
                'id'        => $id,
                'url'       => site_url('api/v1/media/' . $id),
                'mime_type' => $mime,
            ],
        ]);
    }

    /**
     * GET /api/v1/media/{id} — mendukung HTTP Range 206 untuk streaming video mulus.
     */
    public function show(string $id): ResponseInterface
    {
        $row = db_connect()->table('media_objects')->where('id', $id)->get()->getRowArray();
        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Media tidak ditemukan.']);
        }

        $path = realpath($this->storageRoot() . str_replace('/', DIRECTORY_SEPARATOR, (string) $row['storage_path']));
        $root = realpath($this->storageRoot());
        if ($path === false || $root === false || ! str_starts_with($path, $root) || ! is_file($path)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'File fisik tidak ditemukan.']);
        }

        $size  = (int) filesize($path);
        $start = 0;
        $end   = $size - 1;

        $this->response
            ->setHeader('Content-Type', (string) $row['mime_type'])
            ->setHeader('Accept-Ranges', 'bytes')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline');

        $range = $this->request->getHeaderLine('Range');
        if ($range !== '' && preg_match('/bytes=(\d*)-(\d*)/', $range, $m) === 1) {
            if ($m[1] === '' && $m[2] !== '') {
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                $end   = $m[2] !== '' ? min((int) $m[2], $size - 1) : min($start + 2_097_151, $size - 1);
            }
            if ($start > $end || $start >= $size) {
                return $this->response->setStatusCode(416)->setHeader('Content-Range', "bytes */{$size}");
            }
            $this->response->setStatusCode(206)->setHeader('Content-Range', "bytes {$start}-{$end}/{$size}");
        }

        $length = $end - $start + 1;
        $fh     = fopen($path, 'rb');
        fseek($fh, $start);
        $body = fread($fh, $length);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Length', (string) $length)
            ->setBody($body === false ? '' : $body);
    }

    /**
     * DELETE /api/v1/media/{id}
     */
    public function delete(string $id): ResponseInterface
    {
        $db  = db_connect();
        $row = $db->table('media_objects')->where('id', $id)->get()->getRowArray();
        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Media tidak ditemukan.']);
        }

        $path = $this->storageRoot() . str_replace('/', DIRECTORY_SEPARATOR, (string) $row['storage_path']);
        if (is_file($path)) {
            @unlink($path);
        }
        $db->table('media_objects')->where('id', $id)->delete();

        return $this->response->setJSON(['ok' => true, 'deleted' => true, 'id' => $id]);
    }
}
```

### 3.6. Routing (`app/Config/Routes.php`)
```php
$routes->group('api/v1', ['filter' => 'mediaauth'], static function ($routes) {
    $routes->post('media/upload', 'Api\MediaApiController::upload');
    $routes->get('media/(:segment)', 'Api\MediaApiController::show/$1');
    $routes->delete('media/(:segment)', 'Api\MediaApiController::delete/$1');
});
```

---

## 4. Cara Mengisi Pengaturan di PSchool (`/settings`)

Buka **`http://localhost/pschool/settings`** (atau `https://cliper.kalibaru.my.id/settings`), lalu isi bagian **REST API Eksternal — Media Feed Aktivitas (Image / Video)**:

| Field Pengaturan di PSchool | Nilai Contoh |
|---|---|
| **Status REST API Media Eksternal** | `Aktif (Gunakan REST API Eksternal)` |
| **Tipe Autentikasi** | `Authorization: Bearer <token>` (atau `X-API-Key`) |
| **Nama Field File Multipart** | `file` |
| **Service Upload Image / Video** | `https://media.domain-anda.com/api/v1/media/upload` |
| **Service Tampil / GET Image / Video** | `https://media.domain-anda.com/api/v1/media/{id}` |
| **Service Hapus Image / Video** | `https://media.domain-anda.com/api/v1/media/{id}` |
| **Metode Hapus** | `DELETE` |
| **API Key / Bearer Token** | Nilai `mediaApi.token` yang sama dengan `.env` server media CI4 |

---

## 5. Uji Cepat Menggunakan `curl`

```bash
# 1. Uji Upload
curl -X POST "https://media.domain-anda.com/api/v1/media/upload" \
  -H "Authorization: Bearer TOKEN_ANDA" \
  -F "file=@contoh.webp" \
  -F "school_id=KBT"

# 2. Uji Tampil (GET)
curl -I "https://media.domain-anda.com/api/v1/media/{ID_HASIL_UPLOAD}" \
  -H "Authorization: Bearer TOKEN_ANDA"

# 3. Uji Hapus (DELETE)
curl -X DELETE "https://media.domain-anda.com/api/v1/media/{ID_HASIL_UPLOAD}" \
  -H "Authorization: Bearer TOKEN_ANDA"
```
