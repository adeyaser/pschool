<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Libraries\Auth;
use App\Services\AuthService;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function home(): RedirectResponse
    {
        return redirect()->to(site_url(is_string(session('uid')) ? 'dashboard' : 'login'));
    }

    public function loginForm(): string
    {
        return view('auth/login', [
            'pageTitle'   => 'Masuk — PSchool',
            'activeTheme' => (new \App\Services\ThemeService())->resolve(null),
            'captchaUri'  => \App\Libraries\Captcha::generate('login')['data_uri'],
        ]);
    }

    public function refreshCaptcha(): \CodeIgniter\HTTP\ResponseInterface
    {
        $scope = (string) ($this->request->getGet('scope') ?: 'login');
        $cap   = \App\Libraries\Captcha::generate($scope);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setJSON(['ok' => true, 'data_uri' => $cap['data_uri']]);
    }

    public function login(): RedirectResponse
    {
        $login    = (string) $this->request->getPost('login');
        $password = (string) $this->request->getPost('password');
        $captcha  = (string) $this->request->getPost('captcha');

        if (! \App\Libraries\Captcha::verify('login', $captcha)) {
            return redirect()->back()->withInput()->with('error', 'Jawaban CAPTCHA belum sesuai atau sudah kedaluwarsa. Silakan coba lagi.');
        }

        if (trim($login) === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Masukkan email/nomor HP dan kata sandi.');
        }

        // Pembatasan percobaan gagal per IP (maks. 8 kali dalam 5 menit).
        $rateKey  = 'login_fail_' . md5((string) $this->request->getIPAddress());
        $attempts = (int) (cache($rateKey) ?? 0);
        if ($attempts >= 8) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan masuk. Tunggu 5 menit lalu coba lagi.');
        }

        $user = (new AuthService())->attempt($login, $password);
        if ($user === null) {
            cache()->save($rateKey, $attempts + 1, 300);

            return redirect()->back()->withInput()->with('error', 'Email/nomor HP atau kata sandi belum sesuai.');
        }

        cache()->delete($rateKey);
        session()->regenerate(true);
        session()->set('uid', $user['id']);

        Auth::set($user);
        audit('auth.login', 'user', $user['id'], ['channel' => 'web'], $user['school_id']);

        $intended = session()->getFlashdata('intended');
        if (is_string($intended) && str_starts_with($intended, site_url())) {
            return redirect()->to($intended);
        }

        return redirect()->to(site_url('dashboard'));
    }

    public function requestOtp(): RedirectResponse
    {
        $login = trim((string) $this->request->getPost('login'));
        if ($login === '') {
            return redirect()->to(site_url('login?mode=otp'))->with('error', 'Masukkan email atau nomor HP terdaftar.');
        }

        try {
            $res = (new AuthService())->requestOtp($login);
            $msg = 'Kode OTP 6 digit telah dikirim. Berlaku selama 5 menit.';
            if (! empty($res['dev_code'])) {
                $msg .= ' [Mode Dev OTP: ' . $res['dev_code'] . ']';
            }

            return redirect()->to(site_url('login?mode=otp-verify&login=' . urlencode($login)))->with('success', $msg);
        } catch (\App\Exceptions\DomainError $e) {
            return redirect()->to(site_url('login?mode=otp'))->withInput()->with('error', $e->getMessage());
        }
    }

    public function verifyOtp(): RedirectResponse
    {
        $login = trim((string) $this->request->getPost('login'));
        $code  = (string) $this->request->getPost('code');

        $user = (new AuthService())->verifyOtp($login, $code);
        if ($user === null) {
            return redirect()->to(site_url('login?mode=otp-verify&login=' . urlencode($login)))
                ->with('error', 'Kode OTP salah atau telah kedaluwarsa.');
        }

        session()->regenerate(true);
        session()->set('uid', $user['id']);
        Auth::set($user);
        audit('auth.login_otp', 'user', $user['id'], ['channel' => 'web'], $user['school_id']);

        return redirect()->to(site_url('dashboard'));
    }

    public function logout(): RedirectResponse
    {
        $fcmToken = (string) $this->request->getPost('fcm_token');
        if ($fcmToken !== '' && Auth::user() !== null) {
            (new \App\Services\NotificationService())->unregisterDevice(Auth::id(), $fcmToken);
        }
        audit('auth.logout', 'user', Auth::id(), ['channel' => 'web'], Auth::schoolId());
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Anda telah keluar.');
    }
}
