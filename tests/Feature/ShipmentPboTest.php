<?php

namespace Tests\Feature;

use App\Domain\CargoShipment;
use App\Domain\ExpressShipment;
use App\Domain\FinalInvoiceReceipt;
use App\Domain\PackageItem;
use App\Domain\RegularShipment;
use App\Domain\RoutePlanner;
use App\Domain\Shipment;
use App\Domain\ShippingRateCalculator;
use App\Domain\SlaMonitor;
use App\Domain\WaybillGenerator;
use App\Exceptions\InvalidShipmentStatusException;
use App\Interfaces\BillableInterface;
use App\Interfaces\TrackableInterface;
use App\Models\Shipment as ShipmentModel;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

/**
 * Materi 14 PBO: Automated Feature & Unit Tests untuk memverifikasi 14 konsep PBO
 * serta alur fungsional utama SwiftTrack.
 */
class ShipmentPboTest extends TestCase
{
    use RefreshDatabase;

    public function test_polymorphism_of_shipping_services_calculates_distinct_costs_and_sla(): void
    {
        $regular = new RegularShipment();
        $express = new ExpressShipment();
        $cargo = new CargoShipment();

        $this->assertInstanceOf(Shipment::class, $regular);
        $this->assertInstanceOf(Shipment::class, $express);
        $this->assertInstanceOf(Shipment::class, $cargo);

        $regularCost = $regular->calculateCost(5.0, 200.0);
        $expressCost = $express->calculateCost(5.0, 200.0);
        $cargoCost = $cargo->calculateCost(5.0, 200.0); // Minimum 10 kg rule on cargo

        $this->assertSame(43000.0, $regularCost);
        $this->assertSame(90500.0, $expressCost);
        $this->assertSame(67000.0, $cargoCost);

        $this->assertSame(4, $regular->getEstimatedDays());
        $this->assertSame(2, $express->getEstimatedDays());
        $this->assertSame(7, $cargo->getEstimatedDays());
    }

    public function test_abstraction_and_final_classes_enforce_oop_constraints(): void
    {
        $abstractShipment = new ReflectionClass(Shipment::class);
        $finalInvoice = new ReflectionClass(FinalInvoiceReceipt::class);

        $this->assertTrue($abstractShipment->isAbstract());
        $this->assertTrue($abstractShipment->implementsInterface(TrackableInterface::class));
        $this->assertTrue($abstractShipment->implementsInterface(BillableInterface::class));
        $this->assertTrue($finalInvoice->isFinal());
        $this->assertTrue($finalInvoice->getMethod('validateResiFormat')->isFinal());
    }

    public function test_volumetric_weight_and_encapsulation_work_accurately(): void
    {
        // (60 x 40 x 30) / 6000 = 12.0 kg > berat aktual 3.0 kg
        $item = new PackageItem(
            itemName: 'Monitor 27 Inch',
            category: 'Elektronik',
            weightKg: 3.0,
            lengthCm: 60.0,
            widthCm: 40.0,
            heightCm: 30.0,
            isFragile: true,
            declaredValue: 3000000.0
        );

        $this->assertSame(12.0, $item->calculateVolumetricWeight());
        $this->assertSame(12.0, $item->getChargeableWeight());
        $this->assertSame(15000.0, $item->getFragileSurcharge());
    }

    public function test_waybill_generator_static_and_trait_produce_valid_resi(): void
    {
        $generator = new WaybillGenerator('TRK');
        $resi = $generator->generate('20261210', '0037');

        $this->assertSame('TRK-20261210-0037', $resi);
        $this->assertSame('TRK-20261210-ABCD', WaybillGenerator::formatResi('ab-cd', '20261210'));

        $order = new ExpressShipment($resi, 'Pringsewu', 'Jakarta');
        $order->addPackage(new PackageItem('Laptop', 'Elektronik', 2.0, 40, 30, 10));

        $this->assertInstanceOf(TrackableInterface::class, $order);
        $this->assertInstanceOf(BillableInterface::class, $order);

        $receipt = new FinalInvoiceReceipt($order);
        $this->assertTrue($receipt->validateResiFormat($resi));
        $this->assertFalse($receipt->validateResiFormat('INVALID-RESI'));
        $this->assertSame(0.11, ShippingRateCalculator::$taxRate);
    }

    public function test_custom_exception_is_thrown_for_invalid_weight_and_illegal_status_transition(): void
    {
        $this->expectException(InvalidShipmentStatusException::class);
        new PackageItem('Paket Kosong', 'Umum', 0.0);
    }

    public function test_delivered_shipment_cannot_revert_to_pending(): void
    {
        $order = new RegularShipment('TRK-20261210-9999', 'Bandar Lampung', 'Bandung', 'Delivered');

        $this->expectException(InvalidShipmentStatusException::class);
        $order->recordCheckpoint('Hub Bandung', 'Pending', 'Coba mundur status');
    }

    public function test_route_planner_calculates_distance_and_sumatra_java_checkpoints(): void
    {
        $planner = new RoutePlanner();
        $distance = $planner->calculateHaversineDistance('Pringsewu', 'Bandung');

        $this->assertGreaterThan(0, $distance);
        $this->assertSame($distance, $planner->calculateHaversineDistance('Bandung', 'Pringsewu'));
        $this->assertSame(
            RoutePlanner::DEFAULT_DISTANCE_KM,
            $planner->calculateHaversineDistance('Kota Bebas', 'Bandung')
        );

        $checkpoints = $planner->generateTransitCheckpoints('Pringsewu', 'Bandung');
        $this->assertSame([
            'Agen Pringsewu',
            'Hub Bandar Lampung',
            'Pelabuhan Bakauheni - Sortir Merak',
            'Gateway Bandung',
            'Kurir Menuju Alamat Penerima',
        ], array_column($checkpoints, 'location'));
    }

    public function test_smart_sla_monitor_detects_delay_risk(): void
    {
        $monitor = new SlaMonitor();
        $shippedAt = new DateTimeImmutable('2026-12-01 08:00:00');
        $now = new DateTimeImmutable('2026-12-05 08:00:00'); // 4 hari berlalu

        $expressRisk = $monitor->evaluateRisk('express', 'In Transit', $shippedAt, $now);
        $regulerRisk = $monitor->evaluateRisk('reguler', 'In Transit', $shippedAt, $now);

        $this->assertTrue($expressRisk['is_delayed']);
        $this->assertSame('high', $expressRisk['risk_level']);

        $this->assertFalse($regulerRisk['is_delayed']);
        $this->assertSame('warning', $regulerRisk['risk_level']);
    }

    public function test_authenticated_user_can_create_shipment_and_public_can_track_it(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->post(route('shipments.store'), [
            'receiver_name' => 'Andi Wijaya',
            'receiver_phone' => '081234567890',
            'receiver_address' => 'Jl. Merdeka No. 10, Bandung',
            'origin_city' => 'Pringsewu',
            'destination_city' => 'Bandung',
            'service_type' => 'express',
            'distance_km' => 400,
            'packages' => [
                [
                    'item_name' => 'Dokumen Penting',
                    'category' => 'Dokumen',
                    'weight_kg' => 1.5,
                    'length_cm' => 30,
                    'width_cm' => 25,
                    'height_cm' => 10,
                    'is_fragile' => false,
                    'declared_value' => 100000,
                ],
            ],
        ]);

        $shipment = ShipmentModel::first();
        $this->assertNotNull($shipment);
        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertMatchesRegularExpression('/^TRK-\d{8}-[A-Z0-9]{4}$/', $shipment->tracking_number);
        $this->assertSame(
            (new RoutePlanner())->calculateHaversineDistance('Pringsewu', 'Bandung'),
            $shipment->distance_km
        );

        $publicRes = $this->get(route('tracker.index', ['resi' => $shipment->tracking_number]));
        $publicRes->assertOk();
        $publicRes->assertSee($shipment->tracking_number);
        $publicRes->assertSee('Andi Wijaya');
        $publicRes->assertSee('Peta Rute Pengiriman');
        $publicRes->assertSee('routeMap');
    }

    public function test_unknown_cities_keep_the_submitted_fallback_distance(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->post(route('shipments.store'), [
            'receiver_name' => 'Rina',
            'receiver_phone' => '081234567890',
            'receiver_address' => 'Alamat tujuan',
            'origin_city' => 'Kota Asal Bebas',
            'destination_city' => 'Kota Tujuan Bebas',
            'service_type' => 'reguler',
            'distance_km' => 321,
            'packages' => [
                [
                    'item_name' => 'Buku',
                    'category' => 'Dokumen',
                    'weight_kg' => 1,
                    'length_cm' => 20,
                    'width_cm' => 15,
                    'height_cm' => 5,
                ],
            ],
        ]);

        $this->assertSame(321.0, ShipmentModel::firstOrFail()->distance_km);
    }

    public function test_admin_can_advance_auto_transit_until_delivery(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sender = User::factory()->create(['role' => 'user']);
        $shipment = ShipmentModel::create([
            'tracking_number' => 'TRK-20261213-4567',
            'sender_id' => $sender->id,
            'receiver_name' => 'Andi Wijaya',
            'receiver_phone' => '081234567890',
            'receiver_address' => 'Jl. Merdeka, Bandung',
            'origin_city' => 'Pringsewu',
            'destination_city' => 'Bandung',
            'service_type' => 'reguler',
            'total_weight' => 1,
            'volumetric_weight' => 1,
            'chargeable_weight' => 1,
            'distance_km' => 300,
            'shipping_cost' => 28000,
            'estimated_days' => 4,
            'current_status' => 'Pending',
        ]);
        $shipment->trackingLogs()->create([
            'location' => 'Pringsewu',
            'status' => 'Pending',
            'notes' => 'Pesanan dibuat.',
            'scanned_at' => now(),
        ]);

        $this->actingAs($admin);
        $this->get(route('tracking-logs.index'))
            ->assertOk()
            ->assertSee('Lanjut Checkpoint Berikutnya (Auto-Transit)');
        $expectedCheckpoints = [
            ['Picked Up', 'Agen Pringsewu'],
            ['In Transit', 'Hub Bandar Lampung'],
            ['In Transit', 'Pelabuhan Bakauheni - Sortir Merak'],
            ['Out for Delivery', 'Gateway Bandung'],
            ['Delivered', 'Kurir Menuju Alamat Penerima'],
        ];

        foreach ($expectedCheckpoints as [$status, $location]) {
            $this->post(route('shipments.auto-transit', $shipment))->assertRedirect();
            $shipment->refresh();
            $this->assertSame($status, $shipment->current_status);
            $this->assertSame($location, $shipment->trackingLogs()->latest('id')->value('location'));
        }

        $logCount = $shipment->trackingLogs()->count();
        $this->post(route('shipments.auto-transit', $shipment))
            ->assertRedirect()
            ->assertSessionHas('error', 'Semua checkpoint rute otomatis sudah selesai.');
        $this->assertSame($logCount, $shipment->trackingLogs()->count());
    }

    public function test_public_rate_estimator_and_admin_status_exception_handling(): void
    {
        $calcResponse = $this->postJson(route('tracker.estimate'), [
            'weight_kg' => 2,
            'length_cm' => 60,
            'width_cm' => 40,
            'height_cm' => 30,
            'distance_km' => 100,
            'service_type' => 'reguler',
        ]);

        $calcResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.volumetric_weight_kg', 12)
            ->assertJsonPath('data.used_volumetric', true);

        $admin = User::factory()->create(['role' => 'admin']);
        $sender = User::factory()->create(['role' => 'user']);
        $shipment = ShipmentModel::create([
            'tracking_number' => 'TRK-20261210-7777',
            'sender_id' => $sender->id,
            'receiver_name' => 'Budi',
            'receiver_phone' => '081200001111',
            'receiver_address' => 'Jakarta',
            'origin_city' => 'Pringsewu',
            'destination_city' => 'Jakarta',
            'service_type' => 'reguler',
            'total_weight' => 2,
            'volumetric_weight' => 1,
            'chargeable_weight' => 2,
            'distance_km' => 250,
            'shipping_cost' => 30500,
            'estimated_days' => 4,
            'current_status' => 'Delivered',
        ]);

        // Non-admin blocked from admin endpoints
        $this->actingAs($sender)->get(route('couriers.index'))->assertForbidden();

        // Admin cannot revert Delivered -> Pending (caught via try-catch InvalidShipmentStatusException)
        $statusRes = $this->actingAs($admin)->post(route('shipments.update-status', $shipment), [
            'status' => 'Pending',
            'location' => 'Hub Jakarta',
            'notes' => 'Test revert',
        ]);

        $statusRes->assertRedirect();
        $statusRes->assertSessionHas('error');
        $this->assertSame('Delivered', $shipment->fresh()->current_status);
    }

    public function test_public_polymorphic_rate_comparison_returns_all_three_services(): void
    {
        $response = $this->postJson(route('tracker.compare'), [
            'origin_city' => 'Pringsewu',
            'destination_city' => 'Bandung',
            'weight_kg' => 3,
            'length_cm' => 40,
            'width_cm' => 30,
            'height_cm' => 20,
            'distance_km' => 350,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.volumetric_weight_kg', 4)
            ->assertJsonPath('data.chargeable_weight_kg', 4)
            ->assertJsonCount(3, 'data.services');
    }

    public function test_print_waybill_thermal_sticker_displays_service_code_and_fragile_warning(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $shipment = ShipmentModel::create([
            'tracking_number' => 'TRK-20261213-8888',
            'sender_id' => $user->id,
            'receiver_name' => 'Rina Kartika',
            'receiver_phone' => '081288990011',
            'receiver_address' => 'Jl. Diponegoro No. 5, Surabaya',
            'origin_city' => 'Pringsewu',
            'destination_city' => 'Surabaya',
            'service_type' => 'express',
            'total_weight' => 2.5,
            'volumetric_weight' => 2.0,
            'chargeable_weight' => 2.5,
            'distance_km' => 850,
            'shipping_cost' => 131750,
            'estimated_days' => 2,
            'current_status' => 'Pending',
        ]);

        $shipment->packages()->create([
            'item_name' => 'Kamera Mirrorless',
            'category' => 'Elektronik',
            'weight_kg' => 2.5,
            'length_cm' => 30,
            'width_cm' => 20,
            'height_cm' => 20,
            'is_fragile' => true,
            'declared_value' => 8000000,
        ]);

        $res = $this->actingAs($user)->get(route('shipments.print', $shipment));
        $res->assertOk();
        $res->assertSee('TRK-20261213-8888');
        $res->assertSee('EXP');
        $res->assertSee('FRAGILE - JANGAN DIBANTING');
    }
}
