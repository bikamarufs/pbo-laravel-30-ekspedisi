<?php

namespace App\Models;

use App\Domain\Shipment as DomainShipment;
use App\Domain\SlaMonitor;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = [
        'tracking_number',
        'sender_id',
        'courier_id',
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'origin_city',
        'destination_city',
        'service_type',
        'total_weight',
        'volumetric_weight',
        'chargeable_weight',
        'distance_km',
        'shipping_cost',
        'estimated_days',
        'current_status',
        'shipped_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'total_weight' => 'float',
            'volumetric_weight' => 'float',
            'chargeable_weight' => 'float',
            'distance_km' => 'float',
            'shipping_cost' => 'float',
            'estimated_days' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function trackingLogs(): HasMany
    {
        return $this->hasMany(TrackingLog::class)->orderByDesc('scanned_at')->orderByDesc('id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(DeliveryIncident::class)->latest();
    }

    /**
     * Materi 12 PBO: Integrasi Model Eloquent ke Objek Domain Shipment (Polymorphic).
     */
    public function toDomainObject(): DomainShipment
    {
        $shipment = DomainShipment::forType(
            serviceType: $this->service_type,
            trackingNumber: $this->tracking_number,
            originCity: $this->origin_city,
            destinationCity: $this->destination_city,
            currentStatus: $this->current_status
        );
        $shipment->setDistanceKm((float) $this->distance_km);

        foreach ($this->packages as $pkg) {
            $shipment->addPackage($pkg->toDomainObject());
        }

        return $shipment;
    }

    public function getServiceCodeAttribute(): string
    {
        return match ($this->service_type) {
            'express' => 'EXP',
            'kargo' => 'CRG',
            default => 'REG',
        };
    }

    /**
     * Menghitung status Smart SLA & Delay Risk Detector secara real-time.
     *
     * @return array{is_delayed: bool, risk_level: string, elapsed_days: int, max_days: int, message: string}
     */
    public function getSlaRiskAttribute(): array
    {
        $monitor = new SlaMonitor();
        $shippedAt = $this->shipped_at ? DateTimeImmutable::createFromInterface($this->shipped_at) : null;
        $ref = $this->delivered_at ? DateTimeImmutable::createFromInterface($this->delivered_at) : new DateTimeImmutable();

        return $monitor->evaluateRisk($this->service_type, $this->current_status, $shippedAt, $ref);
    }

    public function getProgressPercentAttribute(): int
    {
        return match ($this->current_status) {
            'Pending' => 15,
            'Picked Up' => 35,
            'In Transit' => 60,
            'Out for Delivery' => 85,
            'Delivered' => 100,
            'Returned' => 100,
            default => 10,
        };
    }
}
