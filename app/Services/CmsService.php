<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Layanan CMS Landing Page Company Profile (standar tema WordPress Astra).
 * Mengelola seksi konten (Hero, Montessori, Tentang, Visi & Misi, Kontak, Gaya Astra)
 * serta item berulang (Pilar Montessori, Program, Fasilitas, Galeri Kegiatan, Tim Pengajar).
 */
final class CmsService
{
    public const SECTION_KEYS = ['astra_style', 'hero', 'montessori', 'about', 'vision_mission', 'contact'];
    public const ITEM_TYPES   = [
        'montessori' => 'Pilar Montessori',
        'program'    => 'Program Pendidikan',
        'facility'   => 'Fasilitas Sekolah',
        'gallery'    => 'Galeri Kegiatan',
        'teacher'    => 'Tim Pengajar',
    ];

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Ambil seluruh data landing page siap tampil (publik & REST API).
     *
     * @return array<string, mixed>
     */
    public function getLandingData(): array
    {
        $sections = [];
        foreach (self::SECTION_KEYS as $k) {
            $sections[$k] = [
                'section_key' => $k,
                'title'       => '',
                'subtitle'    => '',
                'body'        => '',
                'image_path'  => null,
                'image_url'   => null,
                'meta'        => [],
                'is_visible'  => true,
            ];
        }

        try {
            $rows = $this->db->table('cms_sections')->get()->getResultArray();
            foreach ($rows as $row) {
                $k = (string) $row['section_key'];
                if (! isset($sections[$k])) {
                    continue;
                }
                $imgPath      = is_string($row['image_path'] ?? null) && $row['image_path'] !== '' ? $row['image_path'] : null;
                $hasImg       = $imgPath !== null && is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $imgPath));
                $meta         = is_string($row['meta_json'] ?? null) ? json_decode($row['meta_json'], true) : [];
                $sections[$k] = [
                    'section_key' => $k,
                    'title'       => (string) ($row['title'] ?? ''),
                    'subtitle'    => (string) ($row['subtitle'] ?? ''),
                    'body'        => (string) ($row['body'] ?? ''),
                    'image_path'  => $hasImg ? $imgPath : null,
                    'image_url'   => $hasImg ? asset($imgPath) : null,
                    'meta'        => is_array($meta) ? $meta : [],
                    'is_visible'  => (bool) ($row['is_visible'] ?? 1),
                ];
            }
        } catch (\Throwable) {
            // Aman bila tabel belum dimigrasi.
        }

        $grouped = [];
        foreach (array_keys(self::ITEM_TYPES) as $t) {
            $grouped[$t] = [];
        }

        try {
            $itemRows = $this->db->table('cms_items')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('created_at', 'ASC')
                ->get()->getResultArray();
            foreach ($itemRows as $it) {
                $t = (string) $it['item_type'];
                if (! isset($grouped[$t])) {
                    continue;
                }
                $grouped[$t][] = $this->hydrateItem($it);
            }
        } catch (\Throwable) {
        }

        // Ambil daftar cabang aktif untuk seksi Tentang / Lokasi Cabang (hanya informasi publik, tanpa PII).
        $branches = [];
        try {
            $branches = $this->db->table('schools')
                ->select('code, name, address, phone')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        return [
            'sections' => $sections,
            'items'    => $grouped,
            'branches' => $branches,
        ];
    }

    /**
     * Daftar seluruh item untuk manajemen CMS (termasuk yang nonaktif).
     *
     * @param array<string, mixed> $actor
     * @return list<array<string, mixed>>
     */
    public function listItemsForCms(array $actor, string $type): array
    {
        $this->assertAdminOrOwner($actor);
        if (! isset(self::ITEM_TYPES[$type])) {
            throw new DomainError('Kategori konten CMS tidak valid.');
        }

        $rows = $this->db->table('cms_items')
            ->where('item_type', $type)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('created_at', 'ASC')
            ->get()->getResultArray();

        return array_map(fn (array $r): array => $this->hydrateItem($r), $rows);
    }

    /**
     * @param array<string, mixed> $actor
     * @return ?array<string, mixed>
     */
    public function findItem(array $actor, string $id): ?array
    {
        $this->assertAdminOrOwner($actor);
        $row = $this->db->table('cms_items')->where('id', $id)->get()->getRowArray();

        return $row ? $this->hydrateItem($row) : null;
    }

    /**
     * Simpan perubahan pada salah satu seksi CMS (`hero`, `montessori`, `about`, `vision_mission`, `contact`, `astra_style`).
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function saveSection(array $actor, string $sectionKey, array $input, ?UploadedFile $imageFile = null): void
    {
        $this->assertAdminOrOwner($actor);
        if (! in_array($sectionKey, self::SECTION_KEYS, true)) {
            throw new DomainError('Seksi CMS tidak dikenal.');
        }

        $existing = $this->db->table('cms_sections')->where('section_key', $sectionKey)->get()->getRowArray();
        $oldMeta  = is_string($existing['meta_json'] ?? null) ? (json_decode($existing['meta_json'], true) ?: []) : [];
        $oldImg   = is_string($existing['image_path'] ?? null) ? $existing['image_path'] : null;

        $title     = trim((string) ($input['title'] ?? ($existing['title'] ?? '')));
        $subtitle  = trim((string) ($input['subtitle'] ?? ($existing['subtitle'] ?? '')));
        $body      = trim((string) ($input['body'] ?? ($existing['body'] ?? '')));
        $isVisible = $sectionKey === 'astra_style' ? 1 : (isset($input['is_visible']) ? 1 : 0);

        if ($sectionKey !== 'astra_style' && ($title === '' || mb_strlen($title) > 160)) {
            throw new DomainError('Judul seksi wajib diisi (maks. 160 karakter).');
        }

        $meta = $oldMeta;
        if (isset($input['meta']) && is_array($input['meta'])) {
            foreach ($input['meta'] as $mk => $mv) {
                $key = preg_replace('/[^a-z0-9_]/i', '', (string) $mk);
                if ($key === '') {
                    continue;
                }
                $val = trim((string) $mv);
                if (in_array($key, ['primary_color', 'accent_color', 'surface_tint'], true)) {
                    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $val) !== 1) {
                        throw new DomainError("Format warna HEX untuk {$key} tidak valid.");
                    }
                    $val = strtoupper($val);
                } elseif ($key === 'whatsapp' && $val !== '') {
                    $val = self::normalizeWhatsapp($val);
                }
                $meta[$key] = $val;
            }
        }

        $media   = new MediaService();
        $imgPath = $oldImg;
        if (! empty($input['remove_image']) && $imgPath !== null) {
            $media->deleteCmsImage($imgPath);
            $imgPath = null;
        }
        if ($imageFile !== null && $imageFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newPath = $media->storeCmsImage($imageFile);
            if ($imgPath !== null && $imgPath !== $newPath) {
                $media->deleteCmsImage($imgPath);
            }
            $imgPath = $newPath;
        }

        $payload = [
            'title'      => $title,
            'subtitle'   => $subtitle !== '' ? mb_substr($subtitle, 0, 255) : null,
            'body'       => $body !== '' ? $body : null,
            'image_path' => $imgPath,
            'meta_json'  => json_encode($meta, JSON_UNESCAPED_UNICODE),
            'is_visible' => $isVisible,
            'updated_by' => $actor['id'],
            'updated_at' => now_utc(),
        ];

        if ($existing) {
            $this->db->table('cms_sections')->where('section_key', $sectionKey)->update($payload);
        } else {
            $this->db->table('cms_sections')->insert(array_merge(['section_key' => $sectionKey], $payload));
        }

        audit('cms.save_section', 'cms_section', null, ['section' => $sectionKey], $actor['school_id'] ?? null);
    }

    /**
     * Tambah atau perbarui item berulang CMS (Montessori / Program / Fasilitas / Galeri / Tim Pengajar).
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function saveItem(array $actor, array $input, ?string $id = null, ?UploadedFile $imageFile = null): string
    {
        $this->assertAdminOrOwner($actor);

        $type = trim((string) ($input['item_type'] ?? ''));
        if (! isset(self::ITEM_TYPES[$type])) {
            throw new DomainError('Kategori item CMS tidak valid.');
        }

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 140) {
            throw new DomainError('Judul wajib diisi (maks. 140 karakter).');
        }

        $subtitle  = trim((string) ($input['subtitle'] ?? ''));
        $desc      = trim((string) ($input['description'] ?? ''));
        $badge     = trim((string) ($input['badge_text'] ?? ''));
        $sortOrder = max(0, min(999, (int) ($input['sort_order'] ?? 0)));
        $isActive  = isset($input['is_active']) ? 1 : 0;

        $existing = $id !== null ? $this->db->table('cms_items')->where('id', $id)->get()->getRowArray() : null;
        if ($id !== null && ! $existing) {
            throw new DomainError('Item konten CMS tidak ditemukan.');
        }

        $media   = new MediaService();
        $imgPath = is_string($existing['image_path'] ?? null) ? $existing['image_path'] : null;

        if (! empty($input['remove_image']) && $imgPath !== null) {
            $media->deleteCmsImage($imgPath);
            $imgPath = null;
        }
        if ($imageFile !== null && $imageFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newPath = $media->storeCmsImage($imageFile);
            if ($imgPath !== null && $imgPath !== $newPath) {
                $media->deleteCmsImage($imgPath);
            }
            $imgPath = $newPath;
        }

        $now     = now_utc();
        $payload = [
            'item_type'   => $type,
            'title'       => $title,
            'subtitle'    => $subtitle !== '' ? mb_substr($subtitle, 0, 140) : null,
            'description' => $desc !== '' ? $desc : null,
            'image_path'  => $imgPath,
            'badge_text'  => $badge !== '' ? mb_substr($badge, 0, 60) : null,
            'sort_order'  => $sortOrder,
            'is_active'   => $isActive,
            'updated_at'  => $now,
        ];

        if ($existing) {
            $this->db->table('cms_items')->where('id', $id)->update($payload);
            $savedId = (string) $id;
        } else {
            $savedId               = Uuid::v7();
            $payload['id']         = $savedId;
            $payload['created_by'] = $actor['id'];
            $payload['created_at'] = $now;
            $this->db->table('cms_items')->insert($payload);
        }

        audit('cms.save_item', 'cms_item', $savedId, ['type' => $type], $actor['school_id'] ?? null);

        return $savedId;
    }

    /**
     * @param array<string, mixed> $actor
     */
    public function deleteItem(array $actor, string $id): string
    {
        $this->assertAdminOrOwner($actor);
        $row = $this->db->table('cms_items')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            throw new DomainError('Item konten CMS tidak ditemukan.');
        }

        (new MediaService())->deleteCmsImage(is_string($row['image_path'] ?? null) ? $row['image_path'] : null);
        $this->db->table('cms_items')->where('id', $id)->delete();

        audit('cms.delete_item', 'cms_item', $id, ['type' => $row['item_type']], $actor['school_id'] ?? null);

        return (string) $row['item_type'];
    }

    /**
     * Normalisasi nomor WhatsApp Indonesia ke format internasional `wa.me` (`628...`).
     */
    public static function normalizeWhatsapp(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw new DomainError('Nomor WhatsApp tidak valid (gunakan 9–15 digit, mis. 081280009000 atau 6281280009000).');
        }

        return $digits;
    }

    /**
     * @param array<string, mixed> $actor
     */
    private function assertAdminOrOwner(array $actor): void
    {
        if (! in_array($actor['role'] ?? '', ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya Admin atau Direktris yang dapat mengelola CMS Landing Page.');
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateItem(array $row): array
    {
        $imgPath = is_string($row['image_path'] ?? null) && $row['image_path'] !== '' ? $row['image_path'] : null;
        $hasImg  = $imgPath !== null && is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $imgPath));

        return [
            'id'          => (string) $row['id'],
            'item_type'   => (string) $row['item_type'],
            'title'       => (string) $row['title'],
            'subtitle'    => (string) ($row['subtitle'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'image_path'  => $hasImg ? $imgPath : null,
            'image_url'   => $hasImg ? asset($imgPath) : null,
            'badge_text'  => (string) ($row['badge_text'] ?? ''),
            'sort_order'  => (int) ($row['sort_order'] ?? 0),
            'is_active'   => (bool) ($row['is_active'] ?? 1),
        ];
    }
}
