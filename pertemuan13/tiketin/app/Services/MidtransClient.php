<?php

namespace App\Services;

use Config\Tiketin;
use RuntimeException;

/**
 * Klien kecil untuk Midtrans Snap dan Status API (sandbox atau produksi).
 *
 * @see https://docs.midtrans.com/docs/snap-snap-integration-guide
 */
class MidtransClient
{
    public function __construct(private ?Tiketin $config = null)
    {
        $this->config ??= config(Tiketin::class);
    }

    /**
     * Buat transaksi Snap dan kembalikan token serta redirect_url.
     *
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(array $params): array
    {
        $response = service('curlrequest', ['http_errors' => false, 'timeout' => 20])->post(
            $this->config->snapBaseUrl() . '/snap/v1/transactions',
            [
                'headers' => $this->headers(),
                'body'    => json_encode($params),
            ],
        );

        $body = json_decode($response->getBody(), true) ?: [];
        if ($response->getStatusCode() !== 201 || empty($body['token'])) {
            $detail = implode('; ', (array) ($body['error_messages'] ?? [$response->getReasonPhrase()]));

            throw new RuntimeException('Midtrans menolak transaksi: ' . $detail);
        }

        return ['token' => $body['token'], 'redirect_url' => $body['redirect_url'] ?? ''];
    }

    /** Ambil status transaksi dari Status API. Responsnya memuat signature_key seperti notifikasi. */
    public function status(string $orderId): array
    {
        $response = service('curlrequest', ['http_errors' => false, 'timeout' => 20])->get(
            $this->config->coreApiBaseUrl() . '/v2/' . rawurlencode($orderId) . '/status',
            ['headers' => $this->headers()],
        );

        return json_decode($response->getBody(), true) ?: [];
    }

    private function headers(): array
    {
        if ($this->config->midtransServerKey === '') {
            throw new RuntimeException('Server key Midtrans belum diatur di .env.');
        }

        return [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Basic ' . base64_encode($this->config->midtransServerKey . ':'),
        ];
    }
}
