<?php

namespace App\Validation;

/**
 * Aturan validasi tambahan Tiketin.
 */
class TiketinRules
{
    /** Tanggal (Y-m-d) tidak boleh sebelum hari ini. */
    public function after_today(?string $value, ?string &$error = null): bool
    {
        if ($value === null || $value < date('Y-m-d')) {
            $error = 'Tanggal tidak boleh sebelum hari ini.';

            return false;
        }

        return true;
    }

    /** Jam harus setelah jam pada field lain, misalnya time_after[start_time]. */
    public function time_after(?string $value, string $field, array $data, ?string &$error = null): bool
    {
        if ($value === null || ! isset($data[$field]) || $value <= $data[$field]) {
            $error = 'Jam selesai harus setelah jam mulai.';

            return false;
        }

        return true;
    }

    /** Datetime harus setelah datetime pada field lain. */
    public function datetime_after(?string $value, string $field, array $data, ?string &$error = null): bool
    {
        if ($value === null || ! isset($data[$field]) || strtotime($value) <= strtotime((string) $data[$field])) {
            $error = 'Akhir penjualan harus setelah awal penjualan.';

            return false;
        }

        return true;
    }
}
