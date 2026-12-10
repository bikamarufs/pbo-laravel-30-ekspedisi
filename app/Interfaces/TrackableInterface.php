<?php

namespace App\Interfaces;

/**
 * Materi 9 PBO: Interface untuk objek yang dapat dilacak status dan lokasinya.
 */
interface TrackableInterface
{
    public function generateTrackingNumber(): string;

    public function getCurrentLocation(): string;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTrackingTimeline(): array;
}
