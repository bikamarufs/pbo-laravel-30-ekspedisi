<?php

namespace App\Domain;

use DateTimeImmutable;

/**
 * Materi 1-3 PBO: Class, Object, Property & Method.
 * Smart SLA & Delay Risk Detector untuk mendeteksi keterlambatan pengiriman.
 */
class SlaMonitor
{
    public array $slaLimits = [
        'express' => 2,
        'reguler' => 5,
        'kargo' => 10,
    ];

    public function getMaxSlaDays(string $serviceType): int
    {
        return $this->slaLimits[strtolower($serviceType)] ?? 5;
    }

    /**
     * Mengevaluasi risiko keterlambatan berdasarkan waktu kirim dan status terkini.
     *
     * @return array{is_delayed: bool, risk_level: string, elapsed_days: int, max_days: int, message: string}
     */
    public function evaluateRisk(
        string $serviceType,
        string $currentStatus,
        ?DateTimeImmutable $shippedAt,
        ?DateTimeImmutable $referenceTime = null
    ): array {
        $maxDays = $this->getMaxSlaDays($serviceType);

        if ($shippedAt === null) {
            return [
                'is_delayed' => false,
                'risk_level' => 'normal',
                'elapsed_days' => 0,
                'max_days' => $maxDays,
                'message' => 'Menunggu pickup kurir',
            ];
        }

        $now = $referenceTime ?? new DateTimeImmutable();
        $elapsedDays = (int) $shippedAt->diff($now)->days;

        if ($currentStatus === 'Delivered') {
            $delayed = $elapsedDays > $maxDays;
            return [
                'is_delayed' => $delayed,
                'risk_level' => $delayed ? 'completed_late' : 'on_time',
                'elapsed_days' => $elapsedDays,
                'max_days' => $maxDays,
                'message' => $delayed
                    ? "Tiba terlambat ({$elapsedDays} hari, batas SLA {$maxDays} hari)"
                    : "Tiba tepat waktu ({$elapsedDays} hari)",
            ];
        }

        if ($elapsedDays > $maxDays) {
            return [
                'is_delayed' => true,
                'risk_level' => 'high',
                'elapsed_days' => $elapsedDays,
                'max_days' => $maxDays,
                'message' => "Terlambat! Melewati batas SLA {$maxDays} hari (sudah {$elapsedDays} hari)",
            ];
        }

        if ($elapsedDays >= max(1, $maxDays - 1)) {
            return [
                'is_delayed' => false,
                'risk_level' => 'warning',
                'elapsed_days' => $elapsedDays,
                'max_days' => $maxDays,
                'message' => "Mendekati batas SLA ({$elapsedDays}/{$maxDays} hari)",
            ];
        }

        return [
            'is_delayed' => false,
            'risk_level' => 'normal',
            'elapsed_days' => $elapsedDays,
            'max_days' => $maxDays,
            'message' => "Dalam batas SLA ({$elapsedDays}/{$maxDays} hari)",
        ];
    }
}
