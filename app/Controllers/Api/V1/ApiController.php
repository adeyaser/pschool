<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Kontrak respons REST API seragam untuk pengembangan aplikasi mobile (Android/iOS):
 *  - Sukses: { "data": ..., "meta": ... }
 *  - Gagal:  { "error": { "code": "...", "message": "...", "fields": {...} } }
 */
abstract class ApiController extends BaseController
{
    /** @param array<string, mixed> $meta */
    protected function ok(mixed $data, int $status = 200, array $meta = []): ResponseInterface
    {
        $body = ['data' => $data];
        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return $this->response->setStatusCode($status)->setJSON($body);
    }

    /** @param array<string, string> $fields */
    protected function failApi(string $code, string $message, int $status, array $fields = []): ResponseInterface
    {
        $err = ['code' => $code, 'message' => $message];
        if ($fields !== []) {
            $err['fields'] = $fields;
        }

        return $this->response->setStatusCode($status)->setJSON(['error' => $err]);
    }

    /** @return array<string, mixed> */
    protected function body(): array
    {
        if (str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')) {
            try {
                $json = $this->request->getJSON(true);
            } catch (\CodeIgniter\HTTP\Exceptions\HTTPException) {
                throw new DomainError('Format JSON pada request tidak valid.');
            }

            return is_array($json) ? $json : [];
        }

        return $this->request->getPost() ?: $this->request->getRawInput();
    }

    protected function handle(callable $fn): ResponseInterface
    {
        try {
            return $fn();
        } catch (AccessDenied $e) {
            return $this->failApi('forbidden', $e->getMessage(), 403);
        } catch (DomainError $e) {
            return $this->failApi('validation_error', $e->getMessage(), 422, $e->errors());
        } catch (Throwable $e) {
            log_message('error', 'API v1 exception [{uri}]: {msg}', [
                'uri' => (string) $this->request->getUri()->getPath(),
                'msg' => $e->getMessage(),
            ]);

            return $this->failApi('internal_error', 'Terjadi kendala pada server. Silakan coba lagi.', 500);
        }
    }
}
