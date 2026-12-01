<?php

/**
 * Helper tampilan & format lokal Indonesia.
 */

use App\Libraries\Auth;

if (! function_exists('rupiah')) {
    function rupiah(int|string|null $amount): string
    {
        return 'Rp ' . number_format((int) $amount, 0, ',', '.');
    }
}

if (! function_exists('local_dt')) {
    /** Konversi DATETIME UTC dari DB ke zona waktu lokal. */
    function local_dt(?string $utc, string $tz = 'Asia/Jakarta'): ?DateTimeImmutable
    {
        if ($utc === null || $utc === '') {
            return null;
        }

        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz));
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal "5 Mar 2027". Menerima DATE (lokal) atau DATETIME UTC. */
    function tgl(?string $value, bool $withTime = false, string $tz = 'Asia/Jakarta'): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $dt     = strlen($value) <= 10 ? new DateTimeImmutable($value) : local_dt($value, $tz);
        $out    = $dt->format('j') . ' ' . $months[(int) $dt->format('n')] . ' ' . $dt->format('Y');

        return $withTime ? $out . ', ' . $dt->format('H.i') : $out;
    }
}

if (! function_exists('relative_time')) {
    function relative_time(string $utc): string
    {
        $diff = time() - strtotime($utc . ' UTC');

        return match (true) {
            $diff < 60     => 'Baru saja',
            $diff < 3600   => intdiv($diff, 60) . ' menit lalu',
            $diff < 86400  => intdiv($diff, 3600) . ' jam lalu',
            $diff < 604800 => intdiv($diff, 86400) . ' hari lalu',
            default        => tgl($utc),
        };
    }
}

if (! function_exists('today_local')) {
    function today_local(string $tz = 'Asia/Jakarta'): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
    }
}

if (! function_exists('now_utc')) {
    function now_utc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if (! function_exists('role_label')) {
    function role_label(string $role): string
    {
        return ['owner' => 'Direktris', 'admin' => 'Admin', 'teacher' => 'Guru', 'parent' => 'Wali'][$role] ?? $role;
    }
}

if (! function_exists('attendance_label')) {
    /** @return array{0:string,1:string,2:string} [label, tone, ikon] */
    function attendance_label(?string $status): array
    {
        return match ($status) {
            'present' => ['Hadir', 'success', 'check'],
            'excused' => ['Izin', 'warning', 'clock'],
            'sick'    => ['Sakit', 'warning', 'medical'],
            'absent'  => ['Alpa', 'danger', 'x'],
            default   => ['Belum diabsen', 'neutral', 'minus'],
        };
    }
}

if (! function_exists('invoice_label')) {
    /** @return array{0:string,1:string,2:string} */
    function invoice_label(string $status): array
    {
        return match ($status) {
            'paid'           => ['Lunas', 'success', 'check'],
            'partially_paid' => ['Dibayar sebagian', 'warning', 'clock'],
            'overdue'        => ['Terlambat', 'danger', 'alert'],
            'void'           => ['Dibatalkan', 'neutral', 'x'],
            'draft'          => ['Draf', 'neutral', 'minus'],
            default          => ['Belum dibayar', 'warning', 'clock'],
        };
    }
}

if (! function_exists('chip')) {
    /** Chip status: selalu ikon + label, tidak hanya warna (design.md). */
    function chip(array $label): string
    {
        [$text, $tone, $icon] = $label;

        return '<span class="chip chip--' . esc($tone, 'attr') . '">' . icon($icon, 14) . esc($text) . '</span>';
    }
}

if (! function_exists('icon')) {
    function icon(string $name, int $size = 20): string
    {
        return '<svg class="ic" width="' . $size . '" height="' . $size . '" aria-hidden="true"><use href="#i-' . esc($name, 'attr') . '"/></svg>';
    }
}

if (! function_exists('asset')) {
    /** URL aset dengan versi berdasarkan waktu ubah file agar aman di-cache selamanya. */
    function asset(string $path): string
    {
        $file = FCPATH . ltrim($path, '/');
        $v    = is_file($file) ? filemtime($file) : '1';

        return base_url($path) . '?v=' . $v;
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out   = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $out;
    }
}

if (! function_exists('can')) {
    function can(string ...$roles): bool
    {
        return Auth::is(...$roles);
    }
}

if (! function_exists('app_brand')) {
    /** @return array<string, mixed> */
    function app_brand(): array
    {
        return (new App\Services\SettingService())->get();
    }
}

if (! function_exists('audit')) {
    /** Jejak audit. $meta tidak boleh memuat data pribadi anak/wali (agen.md). */
    function audit(string $action, string $entity, ?string $entityId = null, array $meta = [], ?string $schoolId = null): void
    {
        $user = Auth::user();
        db_connect()->table('audit_logs')->insert([
            'id'         => App\Libraries\Uuid::v7(),
            'school_id'  => $schoolId ?? ($user['school_id'] ?? null),
            'actor_id'   => $user['id'] ?? null,
            'action'     => $action,
            'entity'     => $entity,
            'entity_id'  => $entityId,
            'meta'       => $meta === [] ? null : json_encode($meta),
            'created_at' => now_utc(),
        ]);
    }
}
