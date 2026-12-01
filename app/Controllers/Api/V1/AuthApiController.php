<?php

namespace App\Controllers\Api\V1;

use App\Libraries\Auth;
use App\Services\AuthService;
use App\Services\NotificationService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Pschool;

class AuthApiController extends ApiController
{
    public function health(): ResponseInterface
    {
        $cfg   = config(Pschool::class);
        $brand = (new \App\Services\SettingService())->get();

        return $this->ok([
            'status'      => 'ok',
            'server_time' => now_utc(),
            'version'     => '1.0.0',
            'branding'    => [
                'app_name'       => $brand['app_name'],
                'app_short_name' => $brand['app_short_name'],
                'app_tagline'    => $brand['app_tagline'],
                'logo_url'       => $brand['logo_url'],
                'icon_192_url'   => $brand['icon_192_url'],
            ],
            'limits'      => [
                'image_max_kb'       => $cfg->imageMaxKb,
                'video_max_kb'       => $cfg->videoMaxKb,
                'video_max_seconds'  => $cfg->videoMaxSeconds,
                'doc_max_kb'         => $cfg->docMaxKb,
                'thumb_max_kb'       => $cfg->thumbMaxKb,
                'logo_max_kb'        => $cfg->logoMaxKb,
                'max_files_per_post' => $cfg->maxFilesPerPost,
            ],
            'theme'       => (new \App\Services\ThemeService())->resolve(null),
        ]);
    }

    public function activeTheme(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $date = $this->request->getGet('date');

            return $this->ok((new \App\Services\ThemeService())->resolve(Auth::user(), is_string($date) && $date !== '' ? $date : null));
        });
    }

    public function landing(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $brand   = (new \App\Services\SettingService())->get();
            $landing = (new \App\Services\CmsService())->getLandingData();

            return $this->ok([
                'branding' => [
                    'app_name'       => $brand['app_name'],
                    'app_short_name' => $brand['app_short_name'],
                    'app_tagline'    => $brand['app_tagline'],
                    'logo_url'       => $brand['logo_url'],
                ],
                'active_theme' => (new \App\Services\ThemeService())->resolve(null),
                'sections'     => $landing['sections'],
                'items'        => $landing['items'],
                'branches'     => $landing['branches'],
            ]);
        });
    }

    public function requestOtp(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in    = $this->body();
            $login = trim((string) ($in['login'] ?? ''));
            if ($login === '') {
                return $this->failApi('validation_error', 'Email atau nomor HP wajib diisi.', 422);
            }

            return $this->ok((new AuthService())->requestOtp($login));
        });
    }

    public function verifyOtp(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in     = $this->body();
            $login  = trim((string) ($in['login'] ?? ''));
            $code   = (string) ($in['code'] ?? '');
            $device = isset($in['device_name']) ? (string) $in['device_name'] : 'Mobile App';

            $authSvc = new AuthService();
            $user    = $authSvc->verifyOtp($login, $code);
            if ($user === null) {
                return $this->failApi('invalid_otp', 'Kode OTP tidak valid atau sudah kedaluwarsa.', 401);
            }

            $tokens = $authSvc->issueTokens($user['id'], $device);
            if (! empty($in['fcm_token']) && is_string($in['fcm_token']) && strlen($in['fcm_token']) >= 20) {
                $platform = in_array($in['platform'] ?? '', ['android', 'ios', 'web'], true) ? (string) $in['platform'] : 'android';
                (new NotificationService())->registerDevice($user['id'], $in['fcm_token'], $platform);
            }

            Auth::set($user);
            audit('auth.api_login_otp', 'user', $user['id'], ['device' => $device], $user['school_id']);

            return $this->ok($tokens + [
                'user' => [
                    'id'        => $user['id'],
                    'role'      => $user['role'],
                    'full_name' => $user['full_name'],
                    'phone'     => $user['phone'],
                    'email'     => $user['email'],
                    'school_id' => $user['school_id'],
                ],
            ]);
        });
    }

    public function login(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in       = $this->body();
            $login    = trim((string) ($in['login'] ?? ''));
            $password = (string) ($in['password'] ?? '');
            $device   = isset($in['device_name']) ? (string) $in['device_name'] : 'Mobile App';

            if ($login === '' || $password === '') {
                return $this->failApi('validation_error', 'Email/nomor HP dan kata sandi wajib diisi.', 422);
            }

            $rateKey  = 'api_login_fail_' . md5((string) $this->request->getIPAddress());
            $attempts = (int) (cache($rateKey) ?? 0);
            if ($attempts >= 10) {
                return $this->failApi('rate_limited', 'Terlalu banyak percobaan masuk. Coba lagi dalam 5 menit.', 429);
            }

            $authSvc = new AuthService();
            $user    = $authSvc->attempt($login, $password);
            if ($user === null) {
                cache()->save($rateKey, $attempts + 1, 300);

                return $this->failApi('invalid_credentials', 'Email/nomor HP atau kata sandi tidak sesuai.', 401);
            }

            cache()->delete($rateKey);
            $tokens = $authSvc->issueTokens($user['id'], $device);

            if (! empty($in['fcm_token']) && is_string($in['fcm_token']) && strlen($in['fcm_token']) >= 20) {
                $platform = in_array($in['platform'] ?? '', ['android', 'ios', 'web'], true) ? (string) $in['platform'] : 'android';
                (new NotificationService())->registerDevice($user['id'], $in['fcm_token'], $platform);
            }

            Auth::set($user);
            audit('auth.api_login', 'user', $user['id'], ['device' => $device], $user['school_id']);

            return $this->ok($tokens + [
                'user' => [
                    'id'        => $user['id'],
                    'role'      => $user['role'],
                    'full_name' => $user['full_name'],
                    'phone'     => $user['phone'],
                    'email'     => $user['email'],
                    'school_id' => $user['school_id'],
                ],
            ]);
        });
    }

    public function refresh(): ResponseInterface
    {
        $in      = $this->body();
        $refresh = (string) ($in['refresh_token'] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $refresh) !== 1) {
            return $this->failApi('invalid_token', 'Refresh token tidak valid.', 401);
        }

        $tokens = (new AuthService())->refresh($refresh);
        if ($tokens === null) {
            return $this->failApi('invalid_token', 'Refresh token kedaluwarsa atau sudah dicabut.', 401);
        }

        return $this->ok($tokens);
    }

    public function logout(): ResponseInterface
    {
        $header = $this->request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $header, $m) === 1) {
            (new AuthService())->revoke($m[1]);
        }
        $in = $this->body();
        if (! empty($in['fcm_token']) && is_string($in['fcm_token'])) {
            (new NotificationService())->unregisterDevice(Auth::id(), $in['fcm_token']);
        }

        return $this->ok(['logged_out' => true]);
    }

    public function me(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user      = Auth::require();
            $schoolSvc = new SchoolService();
            $cfg       = config(Pschool::class);

            return $this->ok([
                'user'               => $user,
                'branches'           => $schoolSvc->listBranches($user),
                'classes'            => $user['role'] !== 'parent' ? $schoolSvc->listClasses($user) : [],
                'children'           => $user['role'] === 'parent' ? $schoolSvc->listStudents($user) : [],
                'unread_notif_count' => (new NotificationService())->unreadCount($user['id']),
                'upload_limits'      => [
                    'image_max_kb'       => $cfg->imageMaxKb,
                    'video_max_kb'       => $cfg->videoMaxKb,
                    'video_max_seconds'  => $cfg->videoMaxSeconds,
                    'doc_max_kb'         => $cfg->docMaxKb,
                    'max_files_per_post' => $cfg->maxFilesPerPost,
                ],
                'notification_preferences' => (new NotificationService())->getPreferences($user['id']),
                'branding'                 => (static function (): array {
                    $b = (new \App\Services\SettingService())->get();

                    return [
                        'app_name'       => $b['app_name'],
                        'app_short_name' => $b['app_short_name'],
                        'app_tagline'    => $b['app_tagline'],
                        'logo_url'       => $b['logo_url'],
                        'icon_192_url'   => $b['icon_192_url'],
                    ];
                })(),
                'active_theme'             => (new \App\Services\ThemeService())->resolve($user),
            ]);
        });
    }

    /**
     * Spesifikasi OpenAPI 3.1.0 lengkap agar tim mobile (Flutter/Android/iOS) dapat men-generate klien.
     */
    public function openApi(): ResponseInterface
    {
        $cfg  = config(Pschool::class);
        $spec = [
            'openapi' => '3.1.0',
            'info'    => [
                'title'       => 'PSchool REST API',
                'version'     => '1.0.0',
                'description' => 'REST API multi-cabang untuk aplikasi mobile & web PSchool (Direktris, Admin, Guru, Wali). Media selalu disajikan via signed URL ≤15 menit.',
            ],
            'servers' => [
                ['url' => site_url('api/v1'), 'description' => 'Server Aktif'],
            ],
            'components' => [
                'securitySchemes' => [
                    'BearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'Opaque-64Hex'],
                ],
            ],
            'paths' => [
                '/health' => [
                    'get' => ['summary' => 'Status server & batas KB unggah media', 'tags' => ['System'], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/auth/login' => [
                    'post' => [
                        'summary'     => 'Login dengan email/nomor HP & kata sandi (+ opsional fcm_token)',
                        'tags'        => ['Auth'],
                        'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => [
                            'type' => 'object', 'required' => ['login', 'password'],
                            'properties' => [
                                'login'       => ['type' => 'string', 'example' => 'budi.santoso@gmail.com'],
                                'password'    => ['type' => 'string', 'example' => 'Pschool2026!'],
                                'device_name' => ['type' => 'string', 'example' => 'Android Pixel 8'],
                                'fcm_token'   => ['type' => 'string'],
                                'platform'    => ['type' => 'string', 'enum' => ['android', 'ios', 'web']],
                            ],
                        ]]]],
                        'responses' => ['200' => ['description' => 'Pasangan access_token & refresh_token'], '401' => ['description' => 'Kredensial salah']],
                    ],
                ],
                '/auth/refresh' => [
                    'post' => ['summary' => 'Rotasi refresh_token menjadi pasangan token baru', 'tags' => ['Auth'], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/auth/logout' => [
                    'post' => ['summary' => 'Cabut access_token & opsional hapus fcm_token', 'tags' => ['Auth'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/me' => [
                    'get' => ['summary' => 'Profil pengguna aktif, cabang terjangkau, anak/kelas, & batas KB media', 'tags' => ['Auth'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/dashboard' => [
                    'get' => ['summary' => 'Ringkasan dasbor sesuai peran RBAC (owner/admin/teacher/parent)', 'tags' => ['Dashboard'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/branches' => [
                    'get'  => ['summary' => 'Daftar cabang sekolah sesuai hak akses', 'tags' => ['Academic'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Tambah cabang baru (khusus Direktris / owner)', 'tags' => ['Academic'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/classes' => [
                    'get' => ['summary' => 'Daftar kelas terjangkau', 'tags' => ['Academic'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/students' => [
                    'get' => ['summary' => 'Daftar siswa/anak sesuai isolasi tenant & wali', 'tags' => ['Academic'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/students/{id}' => [
                    'get' => ['summary' => 'Detail siswa (termasuk catatan kesehatan terdekripsi bagi yang berhak)', 'tags' => ['Academic'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/students/{id}/attendance' => [
                    'get' => ['summary' => 'Rekap absensi bulanan siswa (?month=YYYY-MM)', 'tags' => ['Attendance'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/attendance/{classId}' => [
                    'get'  => ['summary' => 'Lembar absensi kelas per tanggal (?date=YYYY-MM-DD)', 'tags' => ['Attendance'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Simpan / sinkronisasi offline absensi kelas (resolusi konflik client_updated_at)', 'tags' => ['Attendance'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/leaves' => [
                    'get'  => ['summary' => 'Daftar pengajuan izin/sakit', 'tags' => ['Attendance'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Ajukan izin/sakit anak (khusus Wali)', 'tags' => ['Attendance'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/leaves/{id}/review' => [
                    'post' => ['summary' => 'Setujui/tolak pengajuan izin (Guru/Admin)', 'tags' => ['Attendance'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/feed' => [
                    'get'  => ['summary' => 'Feed aktivitas terpaginasi kursor dengan signed URL media WebP/MP4', 'tags' => ['Feed'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => "Unggah posting multipart (foto maks. {$cfg->imageMaxKb} KB, video maks. {$cfg->videoMaxKb} KB)", 'tags' => ['Feed'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/feed/{id}' => [
                    'get'    => ['summary' => 'Ambil detail posting untuk pengeditan', 'tags' => ['Feed'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post'   => ['summary' => 'Perbarui posting (mendukung multipart tambah/hapus media & tag siswa)', 'tags' => ['Feed'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'patch'  => ['summary' => 'Perbarui teks/visibilitas/tag siswa posting via JSON', 'tags' => ['Feed'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'delete' => ['summary' => 'Hapus posting & file media terkait', 'tags' => ['Feed'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/invoices' => [
                    'get'  => ['summary' => 'Daftar tagihan sesuai isolasi cabang/wali', 'tags' => ['Billing'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Terbitkan tagihan satuan/massal satu kelas (idempoten, Admin/Direktris)', 'tags' => ['Billing'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/invoices/{id}' => [
                    'get' => ['summary' => 'Detail tagihan, rincian komponen, riwayat pembayaran, & data kuitansi', 'tags' => ['Billing'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/invoices/{id}/checkout' => [
                    'post' => ['summary' => 'Buat sesi pembayaran online Midtrans Snap (VA/QRIS/e-Wallet)', 'tags' => ['Billing'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/invoices/{id}/verify-manual' => [
                    'post' => ['summary' => 'Verifikasi pembayaran manual oleh Admin/Direktris (atomik + ledger)', 'tags' => ['Billing'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/notifications' => [
                    'get' => ['summary' => 'Daftar notifikasi pengguna (paginasi kursor)', 'tags' => ['Notifications'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/notifications/read' => [
                    'post' => ['summary' => 'Tandai satu atau semua notifikasi sudah dibaca', 'tags' => ['Notifications'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/devices' => [
                    'post'   => ['summary' => 'Daftarkan fcm_token perangkat (android/ios/web)', 'tags' => ['Notifications'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'delete' => ['summary' => 'Hapus fcm_token perangkat', 'tags' => ['Notifications'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/students/{id}/photo-consent' => [
                    'patch' => ['summary' => 'Perbarui persetujuan publikasi foto/video anak (UU PDP)', 'tags' => ['Privacy'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/privacy/deletion-requests' => [
                    'post' => ['summary' => 'Ajukan permintaan penghapusan data pribadi anak (UU PDP US-5)', 'tags' => ['Privacy'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/auth/otp/request' => [
                    'post' => ['summary' => 'Minta kode OTP 6 digit ke email/nomor HP terdaftar (F1)', 'tags' => ['Auth'], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/auth/otp/verify' => [
                    'post' => ['summary' => 'Verifikasi kode OTP 6 digit & terbitkan pasangan token', 'tags' => ['Auth'], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/preferences' => [
                    'get' => ['summary' => 'Baca preferensi kategori push notifikasi', 'tags' => ['Notifications'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'put' => ['summary' => 'Simpan preferensi kategori push notifikasi', 'tags' => ['Notifications'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/milestones' => [
                    'get'  => ['summary' => 'Daftar catatan perkembangan & milestone anak', 'tags' => ['Milestones'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Catat capaian perkembangan anak baru (Guru/Admin)', 'tags' => ['Milestones'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/milestones/{id}' => [
                    'delete' => ['summary' => 'Hapus catatan perkembangan', 'tags' => ['Milestones'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/threads' => [
                    'get'  => ['summary' => 'Daftar percakapan dua arah wali–guru per siswa', 'tags' => ['Messages'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                    'post' => ['summary' => 'Mulai topik percakapan baru per siswa', 'tags' => ['Messages'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/threads/{id}' => [
                    'get' => ['summary' => 'Isi percakapan & tandai sudah dibaca', 'tags' => ['Messages'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/threads/{id}/messages' => [
                    'post' => ['summary' => 'Kirim balasan pada percakapan', 'tags' => ['Messages'], 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/reports/summary' => [
                    'get' => ['summary' => 'Ringkasan rekonsiliasi buku besar (ledger) & rekap kehadiran (Admin/Direktris)', 'tags' => ['Reports'], 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'OK']]],
                ],
                '/theme' => [
                    'get' => ['summary' => 'Palet warna & sapaan tema Hari Nasional aktif (mendukung ?date=YYYY-MM-DD)', 'tags' => ['System'], 'responses' => ['200' => ['description' => 'OK']]],
                ],
            ],
        ];

        return $this->response->setJSON($spec);
    }
}
