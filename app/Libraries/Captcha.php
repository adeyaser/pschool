<?php

namespace App\Libraries;

/**
 * CAPTCHA visual SVG mandiri (tanpa layanan pihak ketiga / tanpa pelacakan cookie):
 * - Menghasilkan soal hitung sederhana dengan distorsi rotasi & garis acak dalam SVG
 * - Jawaban disimpan di sesi server (berlaku 10 menit, sekali pakai / one-time use)
 */
final class Captcha
{
    private const TTL_SECONDS = 600;

    /**
     * Buat tantangan CAPTCHA baru untuk ruang lingkup tertentu (`login` atau `pdb`).
     *
     * @return array{data_uri:string}
     */
    public static function generate(string $scope = 'login'): array
    {
        $scope = self::sanitizeScope($scope);
        $op    = random_int(0, 1) === 0 ? '+' : '-';

        if ($op === '+') {
            $a      = random_int(4, 29);
            $b      = random_int(2, 19);
            $answer = (string) ($a + $b);
            $expr   = "{$a} + {$b} = ?";
        } else {
            $a      = random_int(12, 39);
            $b      = random_int(2, $a - 2);
            $answer = (string) ($a - $b);
            $expr   = "{$a} - {$b} = ?";
        }

        session()->set(self::sessionKey($scope), [
            'hash'       => hash('sha256', $scope . '|' . $answer),
            'expires_at' => time() + self::TTL_SECONDS,
        ]);

        return [
            'data_uri' => 'data:image/svg+xml;base64,' . base64_encode(self::renderSvg($expr)),
        ];
    }

    /**
     * Verifikasi jawaban CAPTCHA (sekali pakai: langsung dihapus setelah dicek).
     */
    public static function verify(string $scope, ?string $input): bool
    {
        $scope  = self::sanitizeScope($scope);
        $key    = self::sessionKey($scope);
        $stored = session()->get($key);
        session()->remove($key);

        if (! is_array($stored) || empty($stored['hash']) || empty($stored['expires_at'])) {
            return false;
        }
        if (time() > (int) $stored['expires_at']) {
            return false;
        }

        $clean = trim((string) $input);
        if ($clean === '' || ! ctype_digit($clean)) {
            return false;
        }

        return hash_equals((string) $stored['hash'], hash('sha256', $scope . '|' . $clean));
    }

    private static function sanitizeScope(string $scope): string
    {
        return in_array($scope, ['login', 'pdb'], true) ? $scope : 'login';
    }

    private static function sessionKey(string $scope): string
    {
        return 'ps_captcha_' . $scope;
    }

    private static function renderSvg(string $text): string
    {
        $w     = 176;
        $h     = 48;
        $noise = '';

        for ($i = 0; $i < 5; $i++) {
            $x1 = random_int(0, $w);
            $y1 = random_int(0, $h);
            $x2 = random_int(0, $w);
            $y2 = random_int(0, $h);
            $noise .= sprintf(
                '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#94A3B8" stroke-width="1" opacity="0.45"/>',
                $x1,
                $y1,
                $x2,
                $y2
            );
        }
        for ($i = 0; $i < 16; $i++) {
            $cx = random_int(4, $w - 4);
            $cy = random_int(4, $h - 4);
            $r  = random_int(1, 2);
            $noise .= sprintf('<circle cx="%d" cy="%d" r="%d" fill="#64748B" opacity="0.3"/>', $cx, $cy, $r);
        }

        $chars  = str_split($text);
        $glyphs = '';
        $x      = 14;
        $colors = ['#0F172A', '#1E3A5F', '#245855', '#334155', '#7C2D12'];

        foreach ($chars as $ch) {
            if ($ch === ' ') {
                $x += 9;
                continue;
            }
            $rot = random_int(-11, 11);
            $y   = random_int(29, 36);
            $clr = $colors[random_int(0, count($colors) - 1)];
            $glyphs .= sprintf(
                '<text x="%d" y="%d" fill="%s" font-family="ui-monospace,Consolas,monospace" font-size="22" font-weight="700" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $clr,
                $rot,
                $x,
                $y,
                htmlspecialchars($ch, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            );
            $x += 16;
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
            . '<rect width="100%" height="100%" rx="6" fill="#F1F5F9"/>'
            . $noise
            . $glyphs
            . '</svg>';
    }
}
