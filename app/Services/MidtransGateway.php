<?php

namespace App\Services;

use App\Exceptions\DomainError;
use Config\Pschool;
use RuntimeException;

/**
 * Integrasi Midtrans Snap & verifikasi webhook (VA, QRIS, e-wallet).
 * Bila sekolah memiliki `payment_account_ref`, header sub-akun diteruskan agar dana
 * langsung tercatat ke akun yayasan/cabang (PRD F5).
 */
final class MidtransGateway
{
    private Pschool $cfg;

    public function __construct()
    {
        $this->cfg = config(Pschool::class);
    }

    public function isEnabled(): bool
    {
        return $this->cfg->midtransEnabled();
    }

    /**
     * Buat transaksi Snap dan kembalikan URL pembayaran.
     *
     * @param array{order_id:string, amount:int, title:string, customer_name:string, customer_email:?string, customer_phone:?string, sub_account:?string} $params
     *
     * @return array{provider_ref:string, checkout_url:string}
     */
    public function createCheckout(array $params): array
    {
        if (! $this->isEnabled()) {
            throw new DomainError('Pembayaran online belum diaktifkan pada server ini. Gunakan transfer ke rekening sekolah dan konfirmasi ke admin.');
        }

        $baseUrl = $this->cfg->midtransProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $headers = [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Basic ' . base64_encode($this->cfg->midtransServerKey . ':'),
        ];
        if (! empty($params['sub_account'])) {
            $headers['X-Append-Notification'] = site_url('webhooks/payment/midtrans');
            $headers['X-Payment-Account']     = $params['sub_account'];
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $params['order_id'],
                'gross_amount' => $params['amount'],
            ],
            'item_details' => [[
                'id'       => $params['order_id'],
                'price'    => $params['amount'],
                'quantity' => 1,
                'name'     => mb_substr($params['title'], 0, 50),
            ]],
            'customer_details' => array_filter([
                'first_name' => mb_substr($params['customer_name'], 0, 50),
                'email'      => $params['customer_email'],
                'phone'      => $params['customer_phone'],
            ]),
        ];

        $response = service('curlrequest', ['timeout' => 15, 'http_errors' => false])->post($baseUrl, [
            'headers' => $headers,
            'json'    => $payload,
        ]);

        $json = json_decode($response->getBody(), true);
        if (! in_array($response->getStatusCode(), [200, 201], true) || empty($json['redirect_url'])) {
            log_message('error', 'Midtrans Snap gagal: HTTP {code}', ['code' => $response->getStatusCode()]);
            throw new RuntimeException('Layanan pembayaran sedang gangguan. Coba beberapa saat lagi.');
        }

        return [
            'provider_ref' => $params['order_id'],
            'checkout_url' => (string) $json['redirect_url'],
        ];
    }

    /**
     * Verifikasi signature_key Midtrans: SHA512(order_id + status_code + gross_amount + ServerKey).
     *
     * @param array<string, mixed> $payload
     */
    public function verifySignature(array $payload): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }
        $orderId     = (string) ($payload['order_id'] ?? '');
        $statusCode  = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature   = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $this->cfg->midtransServerKey);

        return hash_equals($expected, $signature);
    }
}
