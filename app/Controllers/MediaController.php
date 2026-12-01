<?php

namespace App\Controllers;

use App\Services\MediaService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Penyajian media bertanda tangan HMAC (≤15 menit) dengan dukungan HTTP Range (206)
 * agar pemutaran video di iPhone Safari & Android berjalan mulus tanpa unduh penuh.
 */
class MediaController extends BaseController
{
    public function serve(string ...$segments): ResponseInterface
    {
        $key = implode('/', $segments);
        $exp = (int) $this->request->getGet('e');
        $sig = (string) $this->request->getGet('s');

        if ($key === '' || str_contains($key, '..')) {
            return $this->response->setStatusCode(400);
        }

        $svc = new MediaService();
        if (! $svc->verify($key, $exp, $sig)) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => ['code' => 'expired_media_url', 'message' => 'Tautan media kedaluwarsa atau tidak sah.'],
            ]);
        }

        return $svc->stream($key, $exp, $this->request, $this->response);
    }
}
