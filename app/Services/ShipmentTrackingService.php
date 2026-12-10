<?php

namespace App\Services;

use App\Domain\FinalInvoiceReceipt;
use App\Domain\PackageItem;
use App\Domain\ShipmentOrder;
use App\Domain\ShippingService;
use App\Domain\SlaMonitor;
use App\Domain\WaybillGenerator;
use App\Exceptions\InvalidShipmentStatusException;
use App\Models\Courier;
use App\Models\Package;
use App\Models\Shipment;
use App\Models\TrackingLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Materi 13 PBO: Service Layer.
 * Mengorkestrasi objek Domain PBO dan persistence model Eloquent agar Controller tetap ramping.
 */
class ShipmentTrackingService
{
    public function __construct(
        private readonly WaybillGenerator $waybillGenerator = new WaybillGenerator('TRK'),
        private readonly SlaMonitor $slaMonitor = new SlaMonitor()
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

        $service = ShippingService::forType($serviceType);
        $baseShippingCost = $service->calculateCost($chargeable, $distanceKm);
        $totalCost = round($baseShippingCost + $fragileSurcharge, 2);

        return [
            'service_type' => $service->getServiceLabel(),
            'actual_weight_kg' => $package->getWeightKg(),
            'volumetric_weight_kg' => $volumetric,
            'chargeable_weight_kg' => $chargeable,
            'used_volumetric' => $volumetric > $package->getWeightKg(),
            'distance_km' => $distanceKm,
            'base_shipping_cost' => $baseShippingCost,
            'fragile_surcharge' => $fragileSurcharge,
            'total_cost' => $totalCost,
            'estimated_days' => $service->getEstimatedDays(),
            'max_sla_days' => $this->slaMonitor->getMaxSlaDays($service->getServiceLabel()),
        ];
    }

    /**
     * Membuat pengiriman baru beserta paket-paketnya menggunakan Domain Objects & Polymorphism.
     *
     * @param array<string, mixed> $shipmentData
     * @param array<int, array<string, mixed>> $packagesData
     * @throws InvalidShipmentStatusException
     */
    public function createShipment(User $sender, array $shipmentData, array $packagesData): Shipment
    {
        if (empty($packagesData)) {
            throw new InvalidShipmentStatusException('Minimal harus ada 1 paket barang dalam pengiriman.');
        }

        $trackingNumber = $this->generateUniqueTrackingNumber();
        $order = new ShipmentOrder(
            trackingNumber: $trackingNumber,
            originCity: (string) $shipmentData['origin_city'],
            destinationCity: (string) $shipmentData['destination_city'],
            serviceType: (string) $shipmentData['service_type'],
            currentStatus: 'Pending'
        );
        $order->setDistanceKm((float) ($shipmentData['distance_km'] ?? 100));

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
            $order->addPackage($item);
        }

        $shippingService = ShippingService::forType($order->getServiceType());
        $totalCost = $order->calculateTotalBill();

        return DB::transaction(function () use ($sender, $shipmentData, $order, $shippingService, $totalCost): Shipment {
            $courierId = !empty($shipmentData['courier_id']) ? (int) $shipmentData['courier_id'] : null;

            $shipment = Shipment::create([
                'tracking_number' => $order->getTrackingNumber(),
                'sender_id' => $sender->id,
                'courier_id' => $courierId,
                'receiver_name' => $shipmentData['receiver_name'],
                'receiver_phone' => $shipmentData['receiver_phone'],
                'receiver_address' => $shipmentData['receiver_address'],
                'origin_city' => $order->getOriginCity(),
                'destination_city' => $order->getDestinationCity(),
                'service_type' => $order->getServiceType(),
                'total_weight' => $order->getTotalActualWeight(),
                'volumetric_weight' => $order->getTotalVolumetricWeight(),
                'chargeable_weight' => $order->getTotalChargeableWeight(),
                'distance_km' => $order->getDistanceKm(),
                'shipping_cost' => $totalCost,
                'estimated_days' => $shippingService->getEstimatedDays(),
                'current_status' => 'Pending',
                'shipped_at' => null,
                'delivered_at' => null,
            ]);

            foreach ($order->getPackages() as $item) {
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
                'location' => $order->getOriginCity(),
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
    public function recalculateShipmentTotals(Shipment $shipment): Shipment
    {
        $shipment->load('packages');
        $order = $shipment->toDomainObject();

        if (count($order->getPackages()) === 0) {
            $shipment->update([
                'total_weight' => 0,
                'volumetric_weight' => 0,
                'chargeable_weight' => 0,
                'shipping_cost' => 0,
            ]);
            return $shipment->fresh();
        }

        $service = ShippingService::forType($order->getServiceType());
        $shipment->update([
            'total_weight' => $order->getTotalActualWeight(),
            'volumetric_weight' => $order->getTotalVolumetricWeight(),
            'chargeable_weight' => $order->getTotalChargeableWeight(),
            'shipping_cost' => $order->calculateTotalBill(),
            'estimated_days' => $service->getEstimatedDays(),
        ]);

        return $shipment->fresh();
    }

    /**
     * Memperbarui status pengiriman dengan validasi transisi Domain (Materi 11 Exception Handling).
     *
     * @throws InvalidShipmentStatusException
     */
    public function updateShipmentStatus(
        Shipment $shipment,
        string $nextStatus,
        string $location,
        ?string $notes = null,
        ?int $courierId = null
    ): TrackingLog {
        $shipment->load('packages');
        $order = $shipment->toDomainObject();

        // Akan melempar InvalidShipmentStatusException jika ilegal (misal Delivered -> Pending)
        $order->recordCheckpoint($location, $nextStatus, $notes ?? '');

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
     * Menghasilkan rincian invoice resmi menggunakan FinalInvoiceReceipt (final class).
     *
     * @return array<string, mixed>
     */
    public function generateFinalInvoice(Shipment $shipment): array
    {
        $shipment->load('packages');
        $order = $shipment->toDomainObject();
        $receipt = new FinalInvoiceReceipt($order);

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

        $shipment = Shipment::with([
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
        ];
    }

    /**
     * Mengambil statistik dashboard untuk Admin atau User pengirim.
     *
     * @return array<string, mixed>
     */
    public function getDashboardAnalytics(?User $user = null): array
    {
        $query = Shipment::query()->with(['courier', 'sender']);
        if ($user && !$user->isAdmin()) {
            $query->where('sender_id', $user->id);
        }

        $shipments = $query->latest()->get();

        $statusCounts = [];
        foreach (ShipmentOrder::STATUS_FLOW as $status) {
            $statusCounts[$status] = $shipments->where('current_status', $status)->count();
        }

        $delayedShipments = $shipments->filter(fn (Shipment $s) => $s->sla_risk['is_delayed'])->values();
        $warningShipments = $shipments->filter(fn (Shipment $s) => $s->sla_risk['risk_level'] === 'warning')->values();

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
        } while (Shipment::where('tracking_number', $candidate)->exists());

        return $candidate;
    }
}
