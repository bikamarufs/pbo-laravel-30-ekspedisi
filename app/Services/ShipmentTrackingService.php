<?php

namespace App\Services;

use App\Domain\CargoShipment;
use App\Domain\ExpressShipment;
use App\Domain\FinalInvoiceReceipt;
use App\Domain\PackageItem;
use App\Domain\RegularShipment;
use App\Domain\RoutePlanner;
use App\Domain\Shipment;
use App\Domain\SlaMonitor;
use App\Domain\WaybillGenerator;
use App\Exceptions\InvalidShipmentStatusException;
use App\Models\Courier;
use App\Models\Package;
use App\Models\Shipment as ShipmentModel;
use App\Models\TrackingLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Materi 13 PBO: Service Layer.
 * Mengorkestrasi objek Domain PBO (Shipment, RegularShipment, ExpressShipment, CargoShipment)
 * dan persistence Model Eloquent (ShipmentModel) secara bersih.
 */
class ShipmentTrackingService
{
    public function __construct(
        private readonly WaybillGenerator $waybillGenerator = new WaybillGenerator('TRK'),
        private readonly SlaMonitor $slaMonitor = new SlaMonitor(),
        private readonly RoutePlanner $routePlanner = new RoutePlanner()
    ) {
    }

    /**
     * Kalkulator estimasi ongkir otomatis: Berat Aktual vs Berat Volumetrik (P x L x T) / 6000.
     *
     * @throws InvalidShipmentStatusException
     * @return array<string, mixed>
     */
    public function estimateShippingRate(
        float $weightKg,
        float $lengthCm,
        float $widthCm,
        float $heightCm,
        float $distanceKm,
        string $serviceType,
        bool $isFragile = false,
        float $declaredValue = 0.0
    ): array {
        $package = new PackageItem(
            itemName: 'Estimasi Paket',
            category: 'Umum',
            weightKg: $weightKg,
            lengthCm: $lengthCm,
            widthCm: $widthCm,
            heightCm: $heightCm,
            isFragile: $isFragile,
            declaredValue: $declaredValue
        );

        $volumetric = $package->calculateVolumetricWeight();
        $chargeable = $package->getChargeableWeight();
        $fragileSurcharge = $package->getFragileSurcharge();

        $domainShipment = Shipment::forType($serviceType);
        $baseShippingCost = $domainShipment->calculateCost($chargeable, $distanceKm);
        $totalCost = round($baseShippingCost + $fragileSurcharge, 2);

        return [
            'service_type' => $domainShipment->getServiceLabel(),
            'service_code' => $domainShipment->getServiceCode(),
            'actual_weight_kg' => $package->getWeightKg(),
            'volumetric_weight_kg' => $volumetric,
            'chargeable_weight_kg' => $chargeable,
            'used_volumetric' => $volumetric > $package->getWeightKg(),
            'distance_km' => $distanceKm,
            'base_shipping_cost' => $baseShippingCost,
            'fragile_surcharge' => $fragileSurcharge,
            'total_cost' => $totalCost,
            'estimated_days' => $domainShipment->getEstimatedDays(),
            'max_sla_days' => $this->slaMonitor->getMaxSlaDays($domainShipment->getServiceLabel()),
        ];
    }

    /**
     * Membandingkan seluruh layanan (RegularShipment, ExpressShipment, CargoShipment) secara polymorphic
     * untuk fitur Tab 2 Cek Estimasi Ongkir (ala JNE / J&T).
     *
     * @throws InvalidShipmentStatusException
     * @return array<string, mixed>
     */
    public function compareAllServiceRates(
        float $weightKg,
        float $lengthCm,
        float $widthCm,
        float $heightCm,
        float $distanceKm,
        string $originCity = 'Pringsewu',
        string $destinationCity = 'Jakarta',
        bool $isFragile = false,
        float $declaredValue = 0.0
    ): array {
        $package = new PackageItem(
            itemName: 'Simulasi Cek Tarif',
            category: 'Umum',
            weightKg: $weightKg,
            lengthCm: $lengthCm,
            widthCm: $widthCm,
            heightCm: $heightCm,
            isFragile: $isFragile,
            declaredValue: $declaredValue
        );

        $volumetric = $package->calculateVolumetricWeight();
        $chargeable = $package->getChargeableWeight();
        $fragileSurcharge = $package->getFragileSurcharge();

        /** @var Shipment[] $services */
        $services = [
            new RegularShipment('', $originCity, $destinationCity),
            new ExpressShipment('', $originCity, $destinationCity),
            new CargoShipment('', $originCity, $destinationCity),
        ];

        $comparisons = [];
        foreach ($services as $service) {
            $baseCost = $service->calculateCost($chargeable, $distanceKm);
            $comparisons[] = [
                'service_type' => $service->getServiceLabel(),
                'service_code' => $service->getServiceCode(),
                'title' => match ($service->getServiceLabel()) {
                    'express' => 'SwiftTrack Express (Prioritas)',
                    'kargo' => 'SwiftTrack Cargo (Koli Besar)',
                    default => 'SwiftTrack Reguler (Ekonomis)',
                },
                'base_shipping_cost' => $baseCost,
                'fragile_surcharge' => $fragileSurcharge,
                'total_cost' => round($baseCost + $fragileSurcharge, 2),
                'estimated_days' => $service->getEstimatedDays(),
                'max_sla_days' => $service->getMaxSlaDays(),
                'sla_label' => match ($service->getServiceLabel()) {
                    'express' => '1–2 Hari Kerja',
                    'kargo' => '5–10 Hari Kerja (Min. 10 kg)',
                    default => '3–5 Hari Kerja',
                },
            ];
        }

        return [
            'origin_city' => $originCity,
            'destination_city' => $destinationCity,
            'distance_km' => $distanceKm,
            'actual_weight_kg' => $package->getWeightKg(),
            'volumetric_weight_kg' => $volumetric,
            'chargeable_weight_kg' => $chargeable,
            'used_volumetric' => $volumetric > $package->getWeightKg(),
            'services' => $comparisons,
        ];
    }

    /**
     * Membuat pengiriman baru beserta paket-paketnya menggunakan Domain Objects & Polymorphism.
     *
     * @param array<string, mixed> $shipmentData
     * @param array<int, array<string, mixed>> $packagesData
     * @throws InvalidShipmentStatusException
     */
    public function createShipment(User $sender, array $shipmentData, array $packagesData): ShipmentModel
    {
        if (empty($packagesData)) {
            throw new InvalidShipmentStatusException('Minimal harus ada 1 paket barang dalam pengiriman.');
        }

        $trackingNumber = $this->generateUniqueTrackingNumber();
        $domainShipment = Shipment::forType(
            serviceType: (string) $shipmentData['service_type'],
            trackingNumber: $trackingNumber,
            originCity: (string) $shipmentData['origin_city'],
            destinationCity: (string) $shipmentData['destination_city'],
            currentStatus: 'Pending'
        );
        $distanceKm = $this->routePlanner->isSupportedCity((string) $shipmentData['origin_city'])
            && $this->routePlanner->isSupportedCity((string) $shipmentData['destination_city'])
            ? $this->routePlanner->calculateHaversineDistance(
                (string) $shipmentData['origin_city'],
                (string) $shipmentData['destination_city']
            )
            : (float) ($shipmentData['distance_km'] ?? RoutePlanner::DEFAULT_DISTANCE_KM);
        $domainShipment->setDistanceKm($distanceKm);

        foreach ($packagesData as $pkgInput) {
            $item = new PackageItem(
                itemName: (string) $pkgInput['item_name'],
                category: (string) ($pkgInput['category'] ?? 'Umum'),
                weightKg: (float) $pkgInput['weight_kg'],
                lengthCm: (float) ($pkgInput['length_cm'] ?? 10),
                widthCm: (float) ($pkgInput['width_cm'] ?? 10),
                heightCm: (float) ($pkgInput['height_cm'] ?? 10),
                isFragile: (bool) ($pkgInput['is_fragile'] ?? false),
                declaredValue: (float) ($pkgInput['declared_value'] ?? 0)
            );
            $domainShipment->addPackage($item);
        }

        $totalCost = $domainShipment->calculateTotalBill();

        return DB::transaction(function () use ($sender, $shipmentData, $domainShipment, $totalCost): ShipmentModel {
            $courierId = !empty($shipmentData['courier_id']) ? (int) $shipmentData['courier_id'] : null;

            $shipment = ShipmentModel::create([
                'tracking_number' => $domainShipment->getTrackingNumber(),
                'sender_id' => $sender->id,
                'courier_id' => $courierId,
                'receiver_name' => $shipmentData['receiver_name'],
                'receiver_phone' => $shipmentData['receiver_phone'],
                'receiver_address' => $shipmentData['receiver_address'],
                'origin_city' => $domainShipment->getOriginCity(),
                'destination_city' => $domainShipment->getDestinationCity(),
                'service_type' => $domainShipment->getServiceType(),
                'total_weight' => $domainShipment->getTotalActualWeight(),
                'volumetric_weight' => $domainShipment->getTotalVolumetricWeight(),
                'chargeable_weight' => $domainShipment->getTotalChargeableWeight(),
                'distance_km' => $domainShipment->getDistanceKm(),
                'shipping_cost' => $totalCost,
                'estimated_days' => $domainShipment->getEstimatedDays(),
                'current_status' => 'Pending',
                'shipped_at' => null,
                'delivered_at' => null,
            ]);

            foreach ($domainShipment->getPackages() as $item) {
                Package::create([
                    'shipment_id' => $shipment->id,
                    'item_name' => $item->getItemName(),
                    'category' => $item->getCategory(),
                    'weight_kg' => $item->getWeightKg(),
                    'length_cm' => $item->getLengthCm(),
                    'width_cm' => $item->getWidthCm(),
                    'height_cm' => $item->getHeightCm(),
                    'is_fragile' => $item->isFragile(),
                    'declared_value' => $item->getDeclaredValue(),
                ]);
            }

            TrackingLog::create([
                'shipment_id' => $shipment->id,
                'courier_id' => $courierId,
                'location' => $domainShipment->getOriginCity(),
                'status' => 'Pending',
                'notes' => 'Pesanan pengiriman dibuat dan resi diterbitkan.',
                'scanned_at' => now(),
            ]);

            return $shipment->load(['packages', 'trackingLogs', 'courier', 'sender']);
        });
    }

    /**
     * Menghitung ulang berat aktual, volumetrik, dan ongkos kirim setelah perubahan daftar paket.
     */
    public function recalculateShipmentTotals(ShipmentModel $shipment): ShipmentModel
    {
        $shipment->load('packages');
        $domainShipment = $shipment->toDomainObject();

        if (count($domainShipment->getPackages()) === 0) {
            $shipment->update([
                'total_weight' => 0,
                'volumetric_weight' => 0,
                'chargeable_weight' => 0,
                'shipping_cost' => 0,
            ]);
            return $shipment->fresh();
        }

        $shipment->update([
            'total_weight' => $domainShipment->getTotalActualWeight(),
            'volumetric_weight' => $domainShipment->getTotalVolumetricWeight(),
            'chargeable_weight' => $domainShipment->getTotalChargeableWeight(),
            'shipping_cost' => $domainShipment->calculateTotalBill(),
            'estimated_days' => $domainShipment->getEstimatedDays(),
        ]);

        return $shipment->fresh();
    }

    /**
     * Memperbarui status pengiriman dengan validasi transisi Domain (Materi 11 Exception Handling).
     *
     * @throws InvalidShipmentStatusException
     */
    public function updateShipmentStatus(
        ShipmentModel $shipment,
        string $nextStatus,
        string $location,
        ?string $notes = null,
        ?int $courierId = null
    ): TrackingLog {
        $shipment->load('packages');
        $domainShipment = $shipment->toDomainObject();

        // Akan melempar InvalidShipmentStatusException jika ilegal (misal Delivered -> Pending)
        $domainShipment->recordCheckpoint($location, $nextStatus, $notes ?? '');

        return DB::transaction(function () use ($shipment, $nextStatus, $location, $notes, $courierId): TrackingLog {
            $updates = [
                'current_status' => $nextStatus,
            ];

            if ($courierId !== null) {
                $updates['courier_id'] = $courierId;
            }

            if ($nextStatus !== 'Pending' && $shipment->shipped_at === null) {
                $updates['shipped_at'] = now();
            }

            if ($nextStatus === 'Delivered') {
                $updates['delivered_at'] = now();
            }

            $shipment->update($updates);

            if ($courierId) {
                $courier = Courier::find($courierId);
                if ($courier) {
                    $courier->update([
                        'status' => in_array($nextStatus, ['Delivered', 'Returned'], true)
                            ? 'available'
                            : 'on_delivery',
                    ]);
                }
            }

            return TrackingLog::create([
                'shipment_id' => $shipment->id,
                'courier_id' => $courierId ?? $shipment->courier_id,
                'location' => $location,
                'status' => $nextStatus,
                'notes' => $notes ?: "Status diperbarui ke {$nextStatus}",
                'scanned_at' => now(),
            ]);
        });
    }

    /**
     * Add the next generated route checkpoint while locking the shipment against duplicate advances.
     *
     * @throws InvalidShipmentStatusException
     */
    public function advanceShipmentRoute(ShipmentModel $shipment): TrackingLog
    {
        return DB::transaction(function () use ($shipment): TrackingLog {
            $lockedShipment = ShipmentModel::query()->lockForUpdate()->findOrFail($shipment->id);
            $checkpoints = $this->routePlanner->generateTransitCheckpoints(
                $lockedShipment->origin_city,
                $lockedShipment->destination_city
            );
            $logs = $lockedShipment->trackingLogs()
                ->reorder('scanned_at')
                ->orderBy('id')
                ->get();

            $lastCheckpointIndex = null;
            foreach ($logs as $log) {
                foreach ($checkpoints as $index => $checkpoint) {
                    if (strcasecmp(trim($log->location), $checkpoint['location']) === 0) {
                        $lastCheckpointIndex = $index;
                    }
                }
            }

            if ($lastCheckpointIndex !== null) {
                $nextCheckpointIndex = $lastCheckpointIndex + 1;
            } else {
                $nextCheckpointIndex = $this->findNextCheckpointIndex(
                    $checkpoints,
                    $lockedShipment->current_status
                );
            }

            if (!isset($checkpoints[$nextCheckpointIndex])) {
                throw new InvalidShipmentStatusException('Semua checkpoint rute otomatis sudah selesai.');
            }

            $checkpoint = $checkpoints[$nextCheckpointIndex];

            return $this->updateShipmentStatus(
                shipment: $lockedShipment,
                nextStatus: $checkpoint['status'],
                location: $checkpoint['location'],
                notes: "Auto-transit: paket mencapai {$checkpoint['location']}."
            );
        });
    }

    /**
     * Menghasilkan rincian invoice resmi menggunakan FinalInvoiceReceipt (final class).
     *
     * @return array<string, mixed>
     */
    public function generateFinalInvoice(ShipmentModel $shipment): array
    {
        $shipment->load('packages');
        $domainShipment = $shipment->toDomainObject();
        $receipt = new FinalInvoiceReceipt($domainShipment);

        return $receipt->toReceiptArray();
    }

    /**
     * Mencari resi publik beserta timeline visual dan analisis Smart SLA Risk Detector.
     *
     * @return array<string, mixed>|null
     */
    public function trackByResi(string $trackingNumber): ?array
    {
        $cleanResi = strtoupper(trim($trackingNumber));
        if ($cleanResi === '') {
            return null;
        }

        $shipment = ShipmentModel::with([
            'sender',
            'courier',
            'packages',
            'trackingLogs.courier',
            'incidents',
        ])->where('tracking_number', $cleanResi)->first();

        if (!$shipment) {
            return null;
        }

        $steps = ['Pending', 'Picked Up', 'In Transit', 'Out for Delivery', 'Delivered'];
        $currentIndex = array_search($shipment->current_status, $steps, true);
        if ($shipment->current_status === 'Returned') {
            $currentIndex = -1;
        }

        return [
            'shipment' => $shipment,
            'sla_risk' => $shipment->sla_risk,
            'steps' => $steps,
            'current_step_index' => $currentIndex === false ? 0 : $currentIndex,
            'progress_percent' => $shipment->progress_percent,
            'route_map' => $this->buildRouteMap($shipment),
        ];
    }

    /**
     * Mengambil statistik dashboard untuk Admin atau User pengirim.
     *
     * @return array<string, mixed>
     */
    public function getDashboardAnalytics(?User $user = null): array
    {
        $query = ShipmentModel::query()->with(['courier', 'sender']);
        if ($user && !$user->isAdmin()) {
            $query->where('sender_id', $user->id);
        }

        $shipments = $query->latest()->get();

        $statusCounts = [];
        foreach (Shipment::STATUS_FLOW as $status) {
            $statusCounts[$status] = $shipments->where('current_status', $status)->count();
        }

        $delayedShipments = $shipments->filter(fn (ShipmentModel $s) => $s->sla_risk['is_delayed'])->values();
        $warningShipments = $shipments->filter(fn (ShipmentModel $s) => $s->sla_risk['risk_level'] === 'warning')->values();

        return [
            'total_shipments' => $shipments->count(),
            'in_transit_count' => $shipments->whereIn('current_status', ['Picked Up', 'In Transit', 'Out for Delivery'])->count(),
            'delivered_count' => $shipments->where('current_status', 'Delivered')->count(),
            'pending_count' => $shipments->where('current_status', 'Pending')->count(),
            'total_revenue' => (float) $shipments->sum('shipping_cost'),
            'active_couriers' => Courier::whereIn('status', ['available', 'on_delivery'])->count(),
            'total_couriers' => Courier::count(),
            'delayed_shipments' => $delayedShipments,
            'warning_shipments' => $warningShipments,
            'status_counts' => $statusCounts,
            'recent_shipments' => $shipments->take(8),
        ];
    }

    private function generateUniqueTrackingNumber(): string
    {
        do {
            $candidate = $this->waybillGenerator->generate();
        } while (ShipmentModel::where('tracking_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * @param array<int, array{location: string, status: string, type: string, coordinates: array{lat: float, lng: float}|null}> $checkpoints
     */
    private function findNextCheckpointIndex(array $checkpoints, string $currentStatus): int
    {
        $nextStatus = match ($currentStatus) {
            'Pending' => 'Picked Up',
            'Picked Up' => 'In Transit',
            'In Transit' => 'In Transit',
            'Out for Delivery' => 'Delivered',
            default => throw InvalidShipmentStatusException::invalidTransition($currentStatus, 'Delivered'),
        };

        foreach ($checkpoints as $index => $checkpoint) {
            if ($checkpoint['status'] === $nextStatus) {
                return $index;
            }
        }

        throw new InvalidShipmentStatusException('Tidak ada checkpoint lanjutan untuk status pengiriman ini.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildRouteMap(ShipmentModel $shipment): ?array
    {
        $origin = $this->routePlanner->getCoordinates($shipment->origin_city);
        $destination = $this->routePlanner->getCoordinates($shipment->destination_city);

        if ($origin === null || $destination === null) {
            return null;
        }

        $checkpoints = $this->routePlanner->generateTransitCheckpoints(
            $shipment->origin_city,
            $shipment->destination_city
        );
        $logs = $shipment->trackingLogs;
        $visitedLocations = $logs->map(fn (TrackingLog $log) => strtolower(trim($log->location)))->all();

        foreach ($checkpoints as &$checkpoint) {
            $checkpoint['visited'] = in_array(
                strtolower(trim($checkpoint['location'])),
                $visitedLocations,
                true
            );
        }
        unset($checkpoint);

        $plannedCoordinates = [$origin];
        foreach ($checkpoints as $checkpoint) {
            if ($checkpoint['coordinates'] !== null) {
                $plannedCoordinates[] = $checkpoint['coordinates'];
            }
        }
        $plannedCoordinates[] = $destination;

        $latestLog = $logs->first();
        $currentCoordinates = $latestLog
            ? $this->routePlanner->getCoordinates($latestLog->location)
            : null;
        $currentLocation = $latestLog?->location ?? $shipment->origin_city;

        if ($currentCoordinates === null) {
            [$currentCoordinates, $currentLocation] = $this->fallbackMapPosition(
                $shipment->current_status,
                $origin,
                $destination,
                $checkpoints
            );
        }

        return [
            'origin' => ['name' => $shipment->origin_city, 'coordinates' => $origin],
            'destination' => ['name' => $shipment->destination_city, 'coordinates' => $destination],
            'checkpoints' => $checkpoints,
            'polyline' => $plannedCoordinates,
            'current' => ['name' => $currentLocation, 'coordinates' => $currentCoordinates],
        ];
    }

    /**
     * @param array{lat: float, lng: float} $origin
     * @param array{lat: float, lng: float} $destination
     * @param array<int, array{location: string, status: string, type: string, coordinates: array{lat: float, lng: float}|null, visited: bool}> $checkpoints
     * @return array{0: array{lat: float, lng: float}, 1: string}
     */
    private function fallbackMapPosition(
        string $status,
        array $origin,
        array $destination,
        array $checkpoints
    ): array {
        $desiredType = match ($status) {
            'Picked Up' => 'agent',
            'In Transit' => 'hub',
            'Out for Delivery' => 'gateway',
            'Delivered' => 'courier',
            default => null,
        };

        if ($desiredType !== null) {
            foreach ($checkpoints as $checkpoint) {
                if ($checkpoint['type'] === $desiredType && $checkpoint['coordinates'] !== null) {
                    return [$checkpoint['coordinates'], $checkpoint['location']];
                }
            }
        }

        return [
            $status === 'Delivered' ? $destination : $origin,
            $status === 'Delivered' ? 'Tujuan Pengiriman' : 'Kota Asal',
        ];
    }
}
