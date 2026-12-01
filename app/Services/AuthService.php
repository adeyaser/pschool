<?php

namespace App\Services;

use App\Libraries\Uuid;
use Config\Pschool;

/**
 * Login (email atau no. HP + kata sandi) dan token REST API.
 * Token API bersifat opak; yang disimpan hanya hash SHA-256 sehingga kebocoran DB
 * tidak membocorkan token aktif.
 */
final class AuthService
{
    /** @return array<string, mixed>|null */
    public function attempt(string $login, string $password): ?array
    {
        $login = trim($login);
        $db    = db_connect();
        $query = $db->table('users')->where('deleted_at', null)->where('status', 'active');

        if (str_contains($login, '@')) {
            $query->where('email', mb_strtolower($login));
        } else {
            $query->where('phone', self::normalizePhone($login));
        }

        $user = $query->get()->getRowArray();

        // Selalu jalankan password_verify agar waktu respons tidak membocorkan keberadaan akun.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (! password_verify($password, $hash) || $user === null) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $db->table('users')->where('id', $user['id'])->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        $db->table('users')->where('id', $user['id'])->update(['last_login_at' => now_utc()]);

        return $user;
    }

    /** @return array<string, mixed>|null */
    public function findActiveUser(string $id): ?array
    {
        return db_connect()->table('users')
            ->select('id, school_id, role, full_name, phone, email, status')
            ->where('id', $id)->where('deleted_at', null)->where('status', 'active')
            ->get()->getRowArray();
    }

    /** @return array{access_token:string, refresh_token:string, token_type:string, expires_in:int} */
    public function issueTokens(string $userId, ?string $deviceName): array
    {
        $cfg     = config(Pschool::class);
        $access  = bin2hex(random_bytes(32));
        $refresh = bin2hex(random_bytes(32));

        db_connect()->table('api_tokens')->insert([
            'id'                 => Uuid::v7(),
            'user_id'            => $userId,
            'access_hash'        => hash('sha256', $access),
            'refresh_hash'       => hash('sha256', $refresh),
            'device_name'        => $deviceName !== null ? mb_substr($deviceName, 0, 100) : null,
            'access_expires_at'  => gmdate('Y-m-d H:i:s', time() + $cfg->accessTokenTtl),
            'refresh_expires_at' => gmdate('Y-m-d H:i:s', time() + $cfg->refreshTokenTtl),
            'created_at'         => now_utc(),
        ]);

        return [
            'access_token'  => $access,
            'refresh_token' => $refresh,
            'token_type'    => 'Bearer',
            'expires_in'    => $cfg->accessTokenTtl,
        ];
    }

    /** @return array<string, mixed>|null user */
    public function userFromAccessToken(string $token): ?array
    {
        $db  = db_connect();
        $row = $db->table('api_tokens')
            ->where('access_hash', hash('sha256', $token))
            ->where('revoked_at', null)
            ->where('access_expires_at >', now_utc())
            ->get()->getRowArray();

        if ($row === null) {
            return null;
        }

        // Kurangi tulis DB: perbarui last_used_at paling sering tiap 5 menit.
        if ($row['last_used_at'] === null || strtotime($row['last_used_at'] . ' UTC') < time() - 300) {
            $db->table('api_tokens')->where('id', $row['id'])->update(['last_used_at' => now_utc()]);
        }

        return $this->findActiveUser($row['user_id']);
    }

    /**
     * Rotasi refresh token: token lama dicabut, pasangan baru diterbitkan.
     *
     * @return array<string, mixed>|null
     */
    public function refresh(string $refreshToken): ?array
    {
        $db  = db_connect();
        $row = $db->table('api_tokens')
            ->where('refresh_hash', hash('sha256', $refreshToken))
            ->where('revoked_at', null)
            ->where('refresh_expires_at >', now_utc())
            ->get()->getRowArray();

        if ($row === null || $this->findActiveUser($row['user_id']) === null) {
            return null;
        }

        $db->table('api_tokens')->where('id', $row['id'])->update(['revoked_at' => now_utc()]);

        return $this->issueTokens($row['user_id'], $row['device_name']);
    }

    public function revoke(string $accessToken): void
    {
        db_connect()->table('api_tokens')
            ->where('access_hash', hash('sha256', $accessToken))
            ->update(['revoked_at' => now_utc()]);
    }

    public function changePassword(string $userId, string $current, string $new): bool
    {
        $db   = db_connect();
        $hash = $db->table('users')->select('password_hash')->where('id', $userId)->get()->getRow('password_hash');
        if ($hash === null || ! password_verify($current, $hash)) {
            return false;
        }
        $db->table('users')->where('id', $userId)->update([
            'password_hash' => password_hash($new, PASSWORD_DEFAULT),
            'updated_at'    => now_utc(),
        ]);
        // Cabut semua token API agar perangkat lain harus login ulang.
        $db->table('api_tokens')->where('user_id', $userId)->where('revoked_at', null)->update(['revoked_at' => now_utc()]);

        return true;
    }

    /**
     * Terbitkan kode OTP 6 digit (berlaku 5 menit) ke email/nomor HP terdaftar (PRD F1).
     *
     * @return array{sent:bool, channel:string, dev_code?:string}
     */
    public function requestOtp(string $login): array
    {
        $user = $this->lookupActiveByLogin($login);
        $channel = str_contains(trim($login), '@') ? 'email' : 'phone';

        // Jawaban seragam bila akun tidak ditemukan agar tidak membocorkan daftar akun.
        if ($user === null) {
            return ['sent' => true, 'channel' => $channel];
        }

        $db     = db_connect();
        $recent = $db->table('otp_codes')
            ->where('user_id', $user['id'])
            ->where('created_at >=', gmdate('Y-m-d H:i:s', time() - 300))
            ->countAllResults();
        if ($recent >= 3) {
            throw new \App\Exceptions\DomainError('Kode OTP baru saja dikirim. Tunggu beberapa menit sebelum meminta ulang.');
        }

        $code = (string) random_int(100000, 999999);
        $db->table('otp_codes')->insert([
            'id'         => Uuid::v7(),
            'user_id'    => $user['id'],
            'code_hash'  => hash('sha256', $code),
            'channel'    => $channel,
            'attempts'   => 0,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 300),
            'created_at' => now_utc(),
        ]);

        // Kirim via SMTP bila dikonfigurasi pada Config\Email.
        $emailCfg = config('Email');
        if (! empty($user['email']) && ! empty($emailCfg->SMTPHost)) {
            try {
                $mailer = service('email');
                $mailer->setTo($user['email']);
                $mailer->setSubject('Kode Masuk PSchool');
                $mailer->setMessage("Kode OTP masuk PSchool Anda: {$code} (berlaku 5 menit). Jangan bagikan kode ini kepada siapa pun.");
                @$mailer->send();
            } catch (\Throwable) {
                // Jangan membocorkan alamat email di log.
            }
        }

        $out = ['sent' => true, 'channel' => $channel];
        if (ENVIRONMENT !== 'production') {
            $out['dev_code'] = $code;
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public function verifyOtp(string $login, string $code): ?array
    {
        $user = $this->lookupActiveByLogin($login);
        $code = preg_replace('/\D+/', '', $code) ?? '';
        if ($user === null || strlen($code) !== 6) {
            return null;
        }

        $db  = db_connect();
        $otp = $db->table('otp_codes')
            ->where('user_id', $user['id'])
            ->where('consumed_at', null)
            ->where('expires_at >', now_utc())
            ->orderBy('created_at', 'DESC')
            ->get()->getRowArray();

        if ($otp === null || (int) $otp['attempts'] >= 5) {
            return null;
        }

        if (! hash_equals($otp['code_hash'], hash('sha256', $code))) {
            $db->table('otp_codes')->where('id', $otp['id'])->set('attempts', 'attempts + 1', false)->update();

            return null;
        }

        $db->table('otp_codes')->where('id', $otp['id'])->update(['consumed_at' => now_utc()]);
        $db->table('users')->where('id', $user['id'])->update(['last_login_at' => now_utc()]);

        return $user;
    }

    /** @return array<string, mixed>|null */
    private function lookupActiveByLogin(string $login): ?array
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }
        $q = db_connect()->table('users')->where('deleted_at', null)->where('status', 'active');
        if (str_contains($login, '@')) {
            $q->where('email', mb_strtolower($login));
        } else {
            $q->where('phone', self::normalizePhone($login));
        }

        return $q->get()->getRowArray();
    }

    /** 0812-3456-789 / +62812... / 62812... -> 0812... */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }
}
