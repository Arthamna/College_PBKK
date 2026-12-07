<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi bisnis Tiketin. Semua nilai bisa ditimpa lewat .env
 * dengan awalan `tiketin.`, misalnya `tiketin.adminFee = 5000`.
 */
class Tiketin extends BaseConfig
{
    /** Biaya admin per booking dalam rupiah. */
    public int $adminFee = 5000;

    /** Batas waktu pembayaran booking dalam menit. */
    public int $paymentWindowMinutes = 15;

    public string $midtransServerKey = '';
    public string $midtransClientKey = '';
    public bool $midtransIsProduction = false;

    /** Simulator pembayaran lokal, hanya berlaku di environment development. */
    public bool $paymentSimulator = true;

    /** Ukuran maksimum poster dalam kilobyte. */
    public int $posterMaxKb = 2048;

    public function snapBaseUrl(): string
    {
        return $this->midtransIsProduction
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    public function coreApiBaseUrl(): string
    {
        return $this->midtransIsProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function midtransConfigured(): bool
    {
        return $this->midtransServerKey !== '' && $this->midtransClientKey !== '';
    }

    public function simulatorEnabled(): bool
    {
        return $this->paymentSimulator && ENVIRONMENT === 'development';
    }
}
