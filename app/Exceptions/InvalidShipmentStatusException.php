<?php

namespace App\Exceptions;

use Exception;

/**
 * Materi 11 PBO: Custom Exception Handling.
 * Dilempar ketika terjadi transisi status pengiriman ilegal atau berat paket <= 0.
 */
class InvalidShipmentStatusException extends Exception
{
    public static function invalidTransition(string $currentStatus, string $targetStatus): self
    {
        return new self(
            "Transisi status tidak diizinkan: paket dengan status '{$currentStatus}' tidak dapat diubah menjadi '{$targetStatus}'."
        );
    }

    public static function invalidWeight(float $weight): self
    {
        return new self(
            "Berat paket tidak valid ({$weight} kg). Berat paket harus lebih besar dari 0 kg."
        );
    }

    public static function unknownStatus(string $status): self
    {
        return new self("Status pengiriman '{$status}' tidak dikenali oleh sistem.");
    }
}
