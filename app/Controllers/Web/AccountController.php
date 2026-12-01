<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\AuthService;
use App\Services\NotificationService;
use App\Services\PrivacyService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Pschool;

/**
 * Notifikasi, registrasi perangkat FCM web, profil pengguna, izin privasi wali,
 * halaman offline profesional, dan dokumentasi REST API.
 */
class AccountController extends BaseController
{
    public function notifications(): string
    {
        $user = Auth::require();
        $svc  = new NotificationService();
        $list = $svc->list($user['id'], $this->request->getGet('cursor') ?: null, 30);

        return $this->page('account/notifications', [
            'pageTitle'     => 'Notifikasi',
            'activeNav'     => 'notifications',
            'notifications' => $list['items'],
            'nextCursor'    => $list['next_cursor'],
        ]);
    }

    public function markRead(): RedirectResponse|ResponseInterface
    {
        $id = $this->request->getPost('id');
        (new NotificationService())->markRead(Auth::id(), is_string($id) && $id !== '' ? $id : null);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true]);
        }

        return redirect()->to(site_url('notifications'))->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function registerDevice(): ResponseInterface
    {
        $token    = trim((string) $this->request->getPost('fcm_token'));
        $platform = in_array($this->request->getPost('platform'), ['web', 'android', 'ios'], true)
            ? (string) $this->request->getPost('platform')
            : 'web';

        if (strlen($token) < 20) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Token perangkat tidak valid.']);
        }

        (new NotificationService())->registerDevice(Auth::id(), $token, $platform);

        return $this->response->setJSON(['ok' => true]);
    }

    public function testPush(): RedirectResponse
    {
        $user = Auth::require();
        $cfg  = config(Pschool::class);

        if (! $cfg->fcmWebEnabled()) {
            return redirect()->to(site_url('notifications'))
                ->with('error', 'FCM Web belum lengkap di .env (periksa pschool.fcmWebApiKey, fcmWebAppId, fcmWebVapidKey).');
        }
        if (! $cfg->fcmEnabled()) {
            return redirect()->to(site_url('notifications'))
                ->with('error', 'FCM Server belum aktif: pastikan pschool.fcmProjectId terisi di .env dan file "' . $cfg->fcmServiceAccountPath . '" sudah diunggah ke folder writable/ di server hosting.');
        }

        $devices = db_connect()->table('devices')->where('user_id', $user['id'])->get()->getResultArray();
        if ($devices === []) {
            return redirect()->to(site_url('notifications'))
                ->with('error', 'Perangkat browser ini belum terdaftar. Klik tombol "Aktifkan Push Perangkat" terlebih dahulu.');
        }

        $fcm = new \App\Libraries\FcmClient();
        $ok  = 0;
        $err = '';
        foreach ($devices as $d) {
            try {
                $res = $fcm->send(
                    (string) $d['fcm_token'],
                    'Tes Push Notification — ' . app_brand()['app_short_name'],
                    'Halo ' . ($user['full_name'] ?: 'Pengguna') . ', FCM Push di server ini berjalan normal!',
                    ['type' => 'test'],
                    'notifications'
                );
                if ($res === \App\Libraries\FcmClient::RESULT_OK) {
                    $ok++;
                } elseif ($res === \App\Libraries\FcmClient::RESULT_INVALID) {
                    $err = 'Token perangkat kedaluwarsa (UNREGISTERED). Klik "Aktifkan Push Perangkat" ulang.';
                } else {
                    $err = 'Firebase menolak pengiriman (cek writable/logs/ untuk detail HTTP).';
                }
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
        }

        if ($ok > 0) {
            return redirect()->to(site_url('notifications'))
                ->with('success', "Tes Push FCM berhasil dikirim ke {$ok} perangkat terdaftar.");
        }

        return redirect()->to(site_url('notifications'))
            ->with('error', 'Gagal mengirim Tes Push FCM: ' . ($err ?: 'Kesalahan tidak diketahui.'));
    }

    public function profile(): string
    {
        $user     = Auth::require();
        $children = $user['role'] === 'parent' ? (new SchoolService())->listStudents($user) : [];
        $requests = $user['role'] === 'parent' ? (new PrivacyService())->listRequests($user) : [];

        return $this->page('account/profile', [
            'pageTitle'        => 'Profil & Privasi',
            'activeNav'        => 'profile',
            'children'         => $children,
            'deletionRequests' => $requests,
            'notifPrefs'       => (new NotificationService())->getPreferences($user['id']),
        ]);
    }

    public function savePreferences(): RedirectResponse
    {
        (new NotificationService())->savePreferences(Auth::id(), $this->request->getPost());

        return redirect()->to(site_url('profile'))->with('success', 'Preferensi push notifikasi diperbarui.');
    }

    public function changePassword(): RedirectResponse
    {
        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');
        $confirm = (string) $this->request->getPost('confirm_password');

        if (mb_strlen($new) < 8) {
            return redirect()->back()->with('error', 'Kata sandi baru minimal 8 karakter.');
        }
        if ($new !== $confirm) {
            return redirect()->back()->with('error', 'Konfirmasi kata sandi baru belum cocok.');
        }

        if (! (new AuthService())->changePassword(Auth::id(), $current, $new)) {
            return redirect()->back()->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        audit('user.change_password', 'user', Auth::id(), [], Auth::schoolId());

        return redirect()->to(site_url('profile'))->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function toggleConsent(string $studentId): RedirectResponse
    {
        $consent = $this->request->getPost('photo_consent') === '1';

        try {
            (new PrivacyService())->updatePhotoConsent(Auth::require(), $studentId, $consent);

            return redirect()->back()->with('success', $consent ? 'Izin publikasi foto anak diaktifkan.' : 'Izin publikasi foto anak dinonaktifkan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function requestDeletion(): RedirectResponse
    {
        try {
            (new PrivacyService())->requestDeletion(
                Auth::require(),
                (string) $this->request->getPost('student_id'),
                (string) $this->request->getPost('reason')
            );

            return redirect()->to(site_url('profile'))->with('success', 'Permintaan penghapusan data tercatat dan akan diproses ≤30 hari.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function offline(): ResponseInterface
    {
        return $this->response
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setBody((string) file_get_contents(FCPATH . 'offline.html'));
    }

    /**
     * Manifest PWA dinamis yang mengikuti nama sistem, logo, dan warna tema aktif.
     */
    public function manifest(): ResponseInterface
    {
        $brand = (new \App\Services\SettingService())->get();
        $theme = (new \App\Services\ThemeService())->resolve(null);
        $color = $theme['palette']['primary_600'] ?? '#2F6F6B';

        $payload = [
            'name'             => $brand['app_name'] . ' — ' . $brand['app_tagline'],
            'short_name'       => $brand['app_short_name'],
            'description'      => $brand['app_tagline'],
            'start_url'        => site_url('dashboard'),
            'scope'            => base_url('/'),
            'display'          => 'standalone',
            'orientation'      => 'portrait-primary',
            'background_color' => '#F4F6F6',
            'theme_color'      => $color,
            'lang'             => 'id',
            'icons'            => [
                [
                    'src'     => $brand['icon_192_url'],
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src'     => $brand['icon_512_url'],
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ];

        return $this->response
            ->setHeader('Content-Type', 'application/manifest+json; charset=UTF-8')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Favicon dinamis (/favicon.ico) yang selalu mengikuti logo aktif dari Pengaturan Sistem.
     */
    public function favicon(): ResponseInterface
    {
        $brand = (new \App\Services\SettingService())->get();
        $candidates = [];
        if (! empty($brand['logo_dir'])) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $brand['logo_dir'] . '/favicon.png');
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $brand['logo_dir'] . '/icon-192.png');
        }
        $candidates[] = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'icons' . DIRECTORY_SEPARATOR . 'icon-192.png';

        $file = '';
        foreach ($candidates as $path) {
            if (is_file($path)) {
                $file = $path;
                break;
            }
        }

        if ($file === '') {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', 'image/png')
            ->setHeader('Cache-Control', 'public, max-age=300, must-revalidate')
            ->setBody((string) file_get_contents($file));
    }

    /**
     * Sitemap XML dinamis untuk indeksasi SEO halaman publik.
     */
    public function sitemap(): ResponseInterface
    {
        $lastmod = gmdate('Y-m-d');
        $homeUrl = htmlspecialchars(site_url('/'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml     = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            . "  <url>\n"
            . "    <loc>{$homeUrl}</loc>\n"
            . "    <lastmod>{$lastmod}</lastmod>\n"
            . "    <changefreq>weekly</changefreq>\n"
            . "    <priority>1.0</priority>\n"
            . "  </url>\n"
            . "</urlset>\n";

        return $this->response
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody($xml);
    }

    /**
     * Service worker Firebase Cloud Messaging untuk Web Push (aktif bila kunci FCM web diisi di .env).
     */
    public function fcmWorker(): ResponseInterface
    {
        $cfg = config(Pschool::class);
        $js  = "// Firebase Messaging Service Worker — PSchool\n";
        if ($cfg->fcmWebEnabled()) {
            $firebaseConfig = json_encode([
                'apiKey'            => $cfg->fcmWebApiKey,
                'authDomain'        => $cfg->fcmWebAuthDomain,
                'projectId'         => $cfg->fcmProjectId,
                'messagingSenderId' => $cfg->fcmWebMessagingSenderId,
                'appId'             => $cfg->fcmWebAppId,
            ], JSON_UNESCAPED_SLASHES);
            $brand   = (new \App\Services\SettingService())->get();
            $iconJs  = json_encode((string) ($brand['icon_192_url'] ?: base_url('assets/icons/icon-192.png')), JSON_UNESCAPED_SLASHES);
            $js     .= <<<JS
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');
firebase.initializeApp({$firebaseConfig});
const messaging = firebase.messaging();
messaging.onBackgroundMessage((payload) => {
  const n = payload.notification || {};
  const d = payload.data || {};
  const link = d.link ? d.link : './dashboard';
  const icon = n.icon || d.icon || {$iconJs};
  self.registration.showNotification(n.title || 'PSchool', {
    body: n.body || '',
    icon: icon,
    badge: icon,
    data: { link }
  });
});
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = (event.notification.data && event.notification.data.link) || './dashboard';
  event.waitUntil(clients.openWindow(target));
});
JS;
        }

        return $this->response
            ->setHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody($js);
    }

    public function apiDocs(): string
    {
        return $this->page('account/api_docs', [
            'pageTitle' => 'REST API v1 & Mobile SDK',
            'activeNav' => 'api-docs',
        ]);
    }
}
