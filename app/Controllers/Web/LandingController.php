<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Services\CmsService;
use App\Services\SettingService;
use App\Services\ThemeService;

/**
 * Halaman publik Landing Page Company Profile (standar tema WordPress Astra) di rute utama (`/`).
 */
class LandingController extends BaseController
{
    public function index(): string
    {
        $landing     = (new CmsService())->getLandingData();
        $brand       = (new SettingService())->get();
        $isLoggedIn  = is_string(session('uid'));
        $previewId   = $isLoggedIn ? session('preview_theme') : null;
        $activeTheme = (new ThemeService())->resolve(null, null, is_string($previewId) ? $previewId : null);

        // Dukung Back/Forward Cache (bfcache) Lighthouse pada halaman publik.
        if (! $isLoggedIn) {
            $this->response->setHeader('Cache-Control', 'public, max-age=60, must-revalidate');
            $this->response->removeHeader('Pragma');
            $this->response->removeHeader('Expires');
        }

        return view('landing/index', [
            'landing'     => $landing,
            'appBrand'    => $brand,
            'activeTheme' => $activeTheme,
            'isLoggedIn'  => $isLoggedIn,
        ]);
    }
}
