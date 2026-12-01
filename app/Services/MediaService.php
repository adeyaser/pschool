<?php

namespace App\Services;

use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Pschool;
use GdImage;

/**
 * Penyimpanan media anak. File disimpan di writable/media (di luar public) dan hanya
 * dapat dibuka lewat URL bertanda tangan berumur ≤15 menit (database.md).
 *
 * Gambar selalu di-encode ulang ke WebP di server: menghapus metadata EXIF (termasuk
 * lokasi GPS), menyeragamkan ukuran, dan membuat thumbnail untuk feed.
 */
final class MediaService
{
    private Pschool $cfg;
    private string $root;

    public function __construct()
    {
        $this->cfg  = config(Pschool::class);
        $this->root = WRITEPATH . 'media' . DIRECTORY_SEPARATOR;
    }

    /**
     * @return array{storage_key:string, thumb_key:string, mime_type:string, size_bytes:int, width:int, height:int, duration_ms:null}
     */
    public function storeImage(UploadedFile $file, string $schoolId): array
    {
        $this->assertUpload($file, $this->cfg->imageMimes, $this->cfg->imageMaxKb, 'Foto');

        $image = $this->load($file->getTempName());
        $main  = $this->resize($image, $this->cfg->imageMaxDimension);
        $thumb = $this->resize($image, $this->cfg->thumbDimension);

        $base     = $this->newKeyBase($schoolId);
        $mainKey  = $base . '.webp';
        $thumbKey = $base . '_t.webp';

        $this->writeWebp($main, $mainKey, 80);
        $this->writeWebp($thumb, $thumbKey, 70);
        $sizeBytes = (int) filesize($this->path($mainKey));
        $width     = imagesx($main);
        $height    = imagesy($main);

        // Jika REST API Eksternal Media Feed aktif di /settings, kirim file WebP ke server eksternal
        $ext = new ExternalMediaClient();
        if ($ext->isEnabled()) {
            $upMain  = $ext->upload($this->path($mainKey), 'image/webp', basename($mainKey), $schoolId);
            $extThumb = $upMain['thumb_key'];
            if ($extThumb === null) {
                $upThumb  = $ext->upload($this->path($thumbKey), 'image/webp', basename($thumbKey), $schoolId);
                $extThumb = $upThumb['storage_key'];
            }
            @unlink($this->path($mainKey));
            @unlink($this->path($thumbKey));

            return [
                'storage_key' => $upMain['storage_key'],
                'thumb_key'   => $extThumb,
                'mime_type'   => 'image/webp',
                'size_bytes'  => $sizeBytes,
                'width'       => $width,
                'height'      => $height,
                'duration_ms' => null,
            ];
        }

        return [
            'storage_key' => $mainKey,
            'thumb_key'   => $thumbKey,
            'mime_type'   => 'image/webp',
            'size_bytes'  => $sizeBytes,
            'width'       => $width,
            'height'      => $height,
            'duration_ms' => null,
        ];
    }

    /**
     * Video disimpan apa adanya (server tidak punya ffmpeg). Poster dibuat di browser
     * dari frame video lalu dikirim sebagai gambar.
     *
     * @return array{storage_key:string, thumb_key:?string, mime_type:string, size_bytes:int, width:?int, height:?int, duration_ms:?int}
     */
    public function storeVideo(UploadedFile $file, ?UploadedFile $poster, string $schoolId, ?int $durationMs, ?int $width, ?int $height): array
    {
        $this->assertUpload($file, $this->cfg->videoMimes, $this->cfg->videoMaxKb, 'Video');

        if ($durationMs !== null && $durationMs > $this->cfg->videoMaxSeconds * 1000) {
            throw new DomainError("Durasi video maksimal {$this->cfg->videoMaxSeconds} detik.");
        }

        $mime = $file->getMimeType();
        $ext  = match ($mime) {
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
            default           => 'mp4',
        };
        $base = $this->newKeyBase($schoolId);
        $key  = $base . '.' . $ext;

        $this->ensureDir($key);
        $file->move(dirname($this->path($key)), basename($key));

        $thumbKey = null;
        if ($poster !== null && $poster->isValid()) {
            $this->assertUpload($poster, $this->cfg->imageMimes, $this->cfg->thumbMaxKb, 'Poster video');
            $thumbKey = $base . '_t.webp';
            $this->writeWebp($this->resize($this->load($poster->getTempName()), $this->cfg->thumbDimension * 2), $thumbKey, 70);
        }

        $sizeBytes = (int) filesize($this->path($key));

        // Jika REST API Eksternal Media Feed aktif di /settings, kirim video (& poster) ke server eksternal
        $ext = new ExternalMediaClient();
        if ($ext->isEnabled()) {
            $upVid    = $ext->upload($this->path($key), $mime, basename($key), $schoolId);
            $extThumb = $upVid['thumb_key'];
            if ($thumbKey !== null && $extThumb === null && is_file($this->path($thumbKey))) {
                $upThumb  = $ext->upload($this->path($thumbKey), 'image/webp', basename($thumbKey), $schoolId);
                $extThumb = $upThumb['storage_key'];
            }
            @unlink($this->path($key));
            if ($thumbKey !== null && is_file($this->path($thumbKey))) {
                @unlink($this->path($thumbKey));
            }

            return [
                'storage_key' => $upVid['storage_key'],
                'thumb_key'   => $extThumb,
                'mime_type'   => $mime,
                'size_bytes'  => $sizeBytes,
                'width'       => $width,
                'height'      => $height,
                'duration_ms' => $durationMs,
            ];
        }

        return [
            'storage_key' => $key,
            'thumb_key'   => $thumbKey,
            'mime_type'   => $mime,
            'size_bytes'  => $sizeBytes,
            'width'       => $width,
            'height'      => $height,
            'duration_ms' => $durationMs,
        ];
    }

    /**
     * Simpan lampiran dokumen PDF (PRD F4: foto/video/file) dengan batas KB ketat.
     *
     * @return array{storage_key:string, thumb_key:null, mime_type:string, size_bytes:int, width:null, height:null, duration_ms:null}
     */
    public function storeDocument(UploadedFile $file, string $schoolId): array
    {
        $this->assertUpload($file, $this->cfg->docMimes, $this->cfg->docMaxKb, 'Dokumen PDF');
        $key = $this->newKeyBase($schoolId) . '.pdf';
        $this->ensureDir($key);
        $file->move(dirname($this->path($key)), basename($key));

        return [
            'storage_key' => $key,
            'thumb_key'   => null,
            'mime_type'   => 'application/pdf',
            'size_bytes'  => (int) filesize($this->path($key)),
            'width'       => null,
            'height'      => null,
            'duration_ms' => null,
        ];
    }

    /**
     * Simpan gambar latar tema Hari Nasional (bukan data pribadi anak):
     * divalidasi <= themeBgMaxKb, diperkecil maks. 1920px, dan dikonversi ke WebP ringan di public/assets/themes/custom/.
     */
    public function storeThemeBackground(UploadedFile $file): string
    {
        $this->assertUpload($file, $this->cfg->imageMimes, $this->cfg->themeBgMaxKb, 'Gambar latar tema');
        $image = $this->resize($this->load($file->getTempName()), 1920);
        $rel   = 'assets/themes/custom/' . Uuid::v7() . '.webp';
        $dest  = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (! is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        imagepalettetotruecolor($image);
        if (! imagewebp($image, $dest, 80)) {
            throw new DomainError('Gagal menyimpan gambar latar tema.');
        }

        return $rel;
    }

    public function deleteThemeBackground(?string $relPath): void
    {
        if ($relPath === null || ! str_starts_with($relPath, 'assets/themes/custom/')) {
            return;
        }
        $full = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Simpan logo sistem (identitas yayasan, bukan data anak) ke public/assets/branding/{uuid}/:
     *  - logo.webp           : maks. 512px, transparansi dipertahankan (sidebar, topbar, login, kuitansi)
     *  - icon-192/512.png    : ikon PWA persegi berlatar putih dengan zona aman maskable
     *  - apple-touch-icon.png: 180px untuk layar utama iPhone
     * SVG sengaja tidak diterima (risiko skrip tersisip). Mengembalikan path folder relatif.
     */
    public function storeLogo(UploadedFile $file): string
    {
        $this->assertUpload($file, $this->cfg->imageMimes, $this->cfg->logoMaxKb, 'Logo');
        $src = $this->load($file->getTempName());
        imagepalettetotruecolor($src);
        imagealphablending($src, false);
        imagesavealpha($src, true);

        $rel = 'assets/branding/' . Uuid::v7();
        $dir = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new DomainError('Folder logo tidak dapat dibuat.');
        }

        $logo = $this->resize($src, 512);
        imagesavealpha($logo, true);
        if (! imagewebp($logo, $dir . DIRECTORY_SEPARATOR . 'logo.webp', 88)) {
            throw new DomainError('Gagal menyimpan logo.');
        }

        foreach (['icon-192.png' => 192, 'icon-512.png' => 512, 'apple-touch-icon.png' => 180] as $name => $size) {
            imagepng($this->squareIcon($src, $size), $dir . DIRECTORY_SEPARATOR . $name, 9);
        }
        imagepng($this->squareIcon($src, 64, true), $dir . DIRECTORY_SEPARATOR . 'favicon.png', 9);

        return $rel;
    }

    public function deleteLogo(?string $relDir): void
    {
        if ($relDir === null || preg_match('#^assets/branding/[0-9a-f\-]{36}$#', $relDir) !== 1) {
            return;
        }
        $dir = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
        foreach (['logo.webp', 'favicon.png', 'icon-192.png', 'icon-512.png', 'apple-touch-icon.png'] as $name) {
            $f = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($f)) {
                @unlink($f);
            }
        }
        if (is_dir($dir)) {
            @rmdir($dir);
        }
    }

    /** Ikon persegi: latar putih + margin 12% untuk PWA, atau transparan penuh untuk favicon tab browser. */
    private function squareIcon(GdImage $src, int $size, bool $transparent = false): GdImage
    {
        $canvas = imagecreatetruecolor($size, $size);
        if ($transparent) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $bg = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $size, $size, $bg);
            imagealphablending($canvas, true);
            $box = (int) round($size * 0.92);
        } else {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagealphablending($canvas, true);
            $box = (int) round($size * 0.76);
        }

        $w     = imagesx($src);
        $h     = imagesy($src);
        $ratio = min($box / $w, $box / $h);
        $nw    = max(1, (int) round($w * $ratio));
        $nh    = max(1, (int) round($h * $ratio));
        imagecopyresampled($canvas, $src, intdiv($size - $nw, 2), intdiv($size - $nh, 2), 0, 0, $nw, $nh, $w, $h);

        return $canvas;
    }

    /**
     * Simpan gambar konten CMS Landing Page (Hero, Tentang, Program, Fasilitas, Galeri, Tim Pengajar)
     * ke public/assets/cms/{uuid}.webp dengan validasi batas KB & kompresi WebP bebas EXIF.
     */
    public function storeCmsImage(UploadedFile $file): string
    {
        $this->assertUpload($file, $this->cfg->imageMimes, $this->cfg->imageMaxKb, 'Gambar CMS');
        $image = $this->resize($this->load($file->getTempName()), 1440);
        $rel   = 'assets/cms/' . Uuid::v7() . '.webp';
        $dest  = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (! is_dir(dirname($dest)) && ! mkdir(dirname($dest), 0775, true) && ! is_dir(dirname($dest))) {
            throw new DomainError('Folder gambar CMS tidak dapat dibuat.');
        }
        imagepalettetotruecolor($image);
        if (! imagewebp($image, $dest, 82)) {
            throw new DomainError('Gagal menyimpan gambar CMS.');
        }

        return $rel;
    }

    public function deleteCmsImage(?string $relPath): void
    {
        if ($relPath === null || preg_match('#^assets/cms/[0-9a-f\-]{36}\.webp$#', $relPath) !== 1) {
            return;
        }
        $full = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (is_file($full)) {
            @unlink($full);
        }
    }

    public function delete(?string $key): void
    {
        if ($key === null || $key === '') {
            return;
        }
        if (ExternalMediaClient::isExternalKey($key)) {
            (new ExternalMediaClient())->delete($key);

            return;
        }
        if (is_file($this->path($key))) {
            unlink($this->path($key));
        }
    }

    /**
     * Waktu kedaluwarsa dibulatkan ke blok 5 menit sehingga URL yang sama dipakai ulang
     * beberapa menit dan cache browser bekerja (gambar tidak diunduh ulang tiap halaman).
     * Rentang umur: 10–15 menit.
     */
    public function signedUrl(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }
        $exp = (intdiv(time(), 300) + 3) * 300;

        return base_url('m/' . $key) . '?e=' . $exp . '&s=' . $this->signature($key, $exp);
    }

    public function verify(string $key, int $exp, string $sig): bool
    {
        return $exp >= time()
            && $exp <= time() + $this->cfg->mediaUrlTtl
            && hash_equals($this->signature($key, $exp), $sig);
    }

    /**
     * Kirim file dengan dukungan HTTP Range (wajib untuk seek video di Safari/iPhone)
     * dan ETag/304 agar tidak mengunduh ulang.
     */
    public function stream(string $key, int $exp, RequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        if (ExternalMediaClient::isExternalKey($key)) {
            return (new ExternalMediaClient())->stream($key, $exp, $request, $response);
        }

        $path = realpath($this->path($key));
        $root = realpath($this->root);
        if ($path === false || $root === false || ! str_starts_with($path, $root) || ! is_file($path)) {
            return $response->setStatusCode(404);
        }

        $size  = filesize($path);
        $mtime = filemtime($path);
        $etag  = '"' . md5($key . $mtime . $size) . '"';
        $mime  = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'webp'  => 'image/webp',
            'mp4'   => 'video/mp4',
            'webm'  => 'video/webm',
            'mov'   => 'video/quicktime',
            'pdf'   => 'application/pdf',
            default => 'application/octet-stream',
        };

        $isDownload = $request->getGet('dl') === '1';
        $ext        = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'bin';
        $disp       = $isDownload
            ? 'attachment; filename="aktivitas-' . substr(md5($key), 0, 8) . '.' . $ext . '"'
            : 'inline';

        $response->setHeader('Content-Type', $mime)
            ->setHeader('Accept-Ranges', 'bytes')
            ->setHeader('ETag', $etag)
            ->setHeader('Cache-Control', 'private, max-age=' . max(0, $exp - time()))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', $disp);

        if (trim($request->getHeaderLine('If-None-Match')) === $etag) {
            return $response->setStatusCode(304);
        }

        $start = 0;
        $end   = $size - 1;
        $range = $request->getHeaderLine('Range');
        if ($range !== '' && preg_match('/bytes=(\d*)-(\d*)/', $range, $m) === 1) {
            if ($m[1] === '' && $m[2] !== '') {
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                // Range terbuka ("bytes=0-") dijawab per potongan 2 MB: video mulai diputar
                // lebih cepat dan memori PHP tetap kecil.
                $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : min($start + 2_097_151, $size - 1);
            }
            if ($start > $end || $start >= $size) {
                return $response->setStatusCode(416)->setHeader('Content-Range', "bytes */{$size}");
            }
            $response->setStatusCode(206)->setHeader('Content-Range', "bytes {$start}-{$end}/{$size}");
        }

        $length = $end - $start + 1;
        $response->setHeader('Content-Length', (string) $length);

        $fh = fopen($path, 'rb');
        fseek($fh, $start);
        $body = fread($fh, $length);
        fclose($fh);

        return $response->setBody($body === false ? '' : $body);
    }

    public function path(string $key): string
    {
        return $this->root . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }

    private function signature(string $key, int $exp): string
    {
        return substr(hash_hmac('sha256', $key . '|' . $exp, $this->cfg->mediaSigningKey), 0, 32);
    }

    /** @param list<string> $mimes */
    private function assertUpload(UploadedFile $file, array $mimes, int $maxKb, string $label): void
    {
        if (! $file->isValid()) {
            throw new DomainError("{$label} gagal diunggah: " . $file->getErrorString());
        }
        if ($file->getSize() > $maxKb * 1024) {
            $actual = (int) ceil($file->getSize() / 1024);
            throw new DomainError("{$label} {$actual} KB melebihi batas {$maxKb} KB.");
        }
        // getMimeType() memakai finfo (isi file), bukan ekstensi/header dari klien.
        if (! in_array($file->getMimeType(), $mimes, true)) {
            throw new DomainError("Format {$label} tidak didukung.");
        }
    }

    private function load(string $tmpPath): GdImage
    {
        $data  = file_get_contents($tmpPath);
        $image = $data === false ? false : @imagecreatefromstring($data);
        if (! $image instanceof GdImage) {
            throw new DomainError('File gambar rusak atau tidak dapat dibaca.');
        }

        // Foto JPEG kamera: putar sesuai EXIF sebelum metadata dibuang.
        if (function_exists('exif_read_data') && str_starts_with($data, "\xFF\xD8")) {
            $exif        = @exif_read_data($tmpPath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated     = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
            $image = $rotated instanceof GdImage ? $rotated : $image;
        }

        return $image;
    }

    private function resize(GdImage $src, int $max): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if (max($w, $h) <= $max) {
            return $src;
        }
        $ratio = $max / max($w, $h);
        $nw    = max(1, (int) round($w * $ratio));
        $nh    = max(1, (int) round($h * $ratio));
        $dst   = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $dst;
    }

    private function writeWebp(GdImage $image, string $key, int $quality): void
    {
        $this->ensureDir($key);
        imagepalettetotruecolor($image);
        if (! imagewebp($image, $this->path($key), $quality)) {
            throw new DomainError('Gagal menyimpan gambar.');
        }
    }

    private function newKeyBase(string $schoolId): string
    {
        return $schoolId . '/' . gmdate('Y/m') . '/' . Uuid::v7();
    }

    private function ensureDir(string $key): void
    {
        $dir = dirname($this->path($key));
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }
}
