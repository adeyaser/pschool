<?php

namespace App\Controllers;

use App\Exceptions\AccessDenied;
use App\Services\InvoiceService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class WebhookController extends BaseController
{
    public function midtrans(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Payload JSON tidak valid.']);
        }

        try {
            $res = (new InvoiceService())->handleMidtransWebhook($payload);

            return $this->response->setStatusCode(200)->setJSON(['ok' => true] + $res);
        } catch (AccessDenied $e) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Webhook Midtrans gagal: {msg}', ['msg' => $e->getMessage()]);

            return $this->response->setStatusCode(500)->setJSON(['ok' => false]);
        }
    }
}
