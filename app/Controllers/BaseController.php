<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Services\NotificationService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Pschool;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['ps', 'url', 'form'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Render halaman web dengan data konteks bersama (pengguna, jumlah notifikasi belum dibaca,
     * batas unggah KB, konfigurasi FCM web).
     *
     * @param array<string, mixed> $data
     */
    protected function page(string $view, array $data = []): string
    {
        $user = Auth::user();
        $cfg  = config(Pschool::class);

        $previewParam = $this->request->getGet('preview_theme');
        if ($previewParam !== null) {
            if ($previewParam === 'clear') {
                session()->remove('preview_theme');
            } else {
                session()->set('preview_theme', (string) $previewParam);
            }
        }
        $previewId   = session('preview_theme');
        $activeTheme = (new \App\Services\ThemeService())->resolve($user, null, is_string($previewId) ? $previewId : null);
        $unread      = $user !== null ? (new NotificationService())->unreadCount($user['id']) : 0;
        $brand       = (new \App\Services\SettingService())->get();

        return view($view, array_merge([
            'authUser'    => $user,
            'unreadCount' => $unread,
            'psCfg'       => $cfg,
            'appBrand'    => $brand,
            'activeTheme' => $activeTheme,
            'activeNav'   => $data['activeNav'] ?? '',
            'pageTitle'   => $data['pageTitle'] ?? $brand['app_name'],
        ], $data));
    }
}
