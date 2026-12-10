<?php

namespace App\Models;

use App\Domain\CourierAgent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Courier extends Model
{
    protected $fillable = [
        'user_id',
        'courier_code',
        'name',
        'phone',
        'vehicle_type',
        'license_plate',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function trackingLogs(): HasMany
    {
        return $this->hasMany(TrackingLog::class);
    }

    public function toDomainObject(): CourierAgent
    {
        return new CourierAgent(
            courierCode: $this->courier_code,
            name: $this->name,
            vehicleType: $this->vehicle_type,
            licensePlate: $this->license_plate,
            status: $this->status
        );
    }
}
