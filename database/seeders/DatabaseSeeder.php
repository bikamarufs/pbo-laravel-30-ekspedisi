<?php

namespace Database\Seeders;

use App\Domain\PackageItem;
use App\Domain\Shipment as DomainShipment;
use App\Models\Courier;
use App\Models\DeliveryIncident;
use App\Models\Package;
use App\Models\Shipment as ShipmentModel;
use App\Models\TrackingLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@umpri.ac.id'],
            [
                'name' => 'Admin SwiftTrack UMPRI',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '081270001001',
                'address' => 'Jl. KH. Ahmad Dahlan No. 112, Pringsewu, Lampung',
            ]
        );

        $bika = User::updateOrCreate(
            ['email' => 'bika@umpri.ac.id'],
            [
                'name' => "Bika Ma'ruf Sabarudin",
                'password' => Hash::make('password'),
                'role' => 'user',
                'phone' => '081270002037',
                'address' => 'Pringsewu Barat, Kab. Pringsewu, Lampung',
            ]
        );

        $siti = User::updateOrCreate(
            ['email' => 'siti@umpri.ac.id'],
            [
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password'),
                'role' => 'user',
                'phone' => '081369004412',
                'address' => 'Kemiling, Bandar Lampung',
            ]
        );

        $couriers = [
            Courier::updateOrCreate(
                ['courier_code' => 'KUR-001'],
                [
                    'user_id' => $admin->id,
                    'name' => 'Andi Pratama',
                    'phone' => '085269110001',
                    'vehicle_type' => 'Mobil Box GrandMax',
                    'license_plate' => 'BE 9124 UV',
                    'status' => 'on_delivery',
                ]
            ),
            Courier::updateOrCreate(
                ['courier_code' => 'KUR-002'],
                [
                    'name' => 'Rizky Hidayat',
                    'phone' => '085269110002',
                    'vehicle_type' => 'Motor Operasional',
                    'license_plate' => 'BE 4431 UZ',
                    'status' => 'on_delivery',
                ]
            ),
            Courier::updateOrCreate(
                ['courier_code' => 'KUR-003'],
                [
                    'name' => 'Dedi Kurniawan',
                    'phone' => '085269110003',
                    'vehicle_type' => 'Truk Engkel CDE',
                    'license_plate' => 'BE 8832 XY',
                    'status' => 'available',
                ]
            ),
        ];

        $demoShipments = [
            [
                'tracking_number' => 'TRK-20261210-0037',
                'sender_id' => $bika->id,
                'courier_id' => $couriers[0]->id,
                'receiver_name' => 'Ahmad Fauzi',
                'receiver_phone' => '081299887766',
                'receiver_address' => 'Jl. Sudirman Kav. 45, Jakarta Selatan',
                'origin_city' => 'Pringsewu',
                'destination_city' => 'Jakarta Selatan',
                'service_type' => 'express',
                'distance_km' => 280,
                'current_status' => 'In Transit',
                'shipped_at' => now()->subDays(4), // Melewati SLA Express (2 hari) -> Trigger Delay Risk Detector!
                'delivered_at' => null,
                'packages' => [
                    [
                        'item_name' => 'Laptop Workstation Asus',
                        'category' => 'Elektronik',
                        'weight_kg' => 2.8,
                        'length_cm' => 45,
                        'width_cm' => 35,
                        'height_cm' => 18,
                        'is_fragile' => true,
                        'declared_value' => 14500000,
                    ],
                ],
                'logs' => [
                    ['location' => 'Hub Pringsewu', 'status' => 'Pending', 'notes' => 'Pesanan dibuat oleh pengirim.', 'hours_ago' => 98],
                    ['location' => 'Agen Pringsewu Kota', 'status' => 'Picked Up', 'notes' => 'Paket dijemput kurir Andi Pratama.', 'hours_ago' => 92],
                    ['location' => 'Pelabuhan Bakauheni - Sortir Merak', 'status' => 'In Transit', 'notes' => 'Kendala antrean penyeberangan feri menuju Jakarta.', 'hours_ago' => 30],
                ],
                'incident' => [
                    'issue_type' => 'Cuaca & Antrean Penyeberangan',
                    'description' => 'Antrean kapal penyeberangan Bakauheni-Merak menyebabkan keterlambatan transit lintas pulau.',
                    'resolved_status' => 'investigating',
                ],
            ],
            [
                'tracking_number' => 'TRK-20261209-1042',
                'sender_id' => $bika->id,
                'courier_id' => $couriers[1]->id,
                'receiver_name' => 'Nadia Putri',
                'receiver_phone' => '085611223344',
                'receiver_address' => 'Jl. Soekarno Hatta No. 88, Bandung',
                'origin_city' => 'Bandar Lampung',
                'destination_city' => 'Bandung',
                'service_type' => 'reguler',
                'distance_km' => 390,
                'current_status' => 'Out for Delivery',
                'shipped_at' => now()->subDays(3),
                'delivered_at' => null,
                'packages' => [
                    [
                        'item_name' => 'Buku Referensi PBO & Modul Praktikum',
                        'category' => 'Dokumen & Buku',
                        'weight_kg' => 3.5,
                        'length_cm' => 32,
                        'width_cm' => 24,
                        'height_cm' => 15,
                        'is_fragile' => false,
                        'declared_value' => 450000,
                    ],
                ],
                'logs' => [
                    ['location' => 'Hub Bandar Lampung', 'status' => 'Pending', 'notes' => 'Resi diterbitkan.', 'hours_ago' => 76],
                    ['location' => 'Hub Bandar Lampung', 'status' => 'Picked Up', 'notes' => 'Diterima di drop point.', 'hours_ago' => 70],
                    ['location' => 'Gateway Jakarta Timur', 'status' => 'In Transit', 'notes' => 'Menuju hub Bandung.', 'hours_ago' => 38],
                    ['location' => 'Hub Bandung Kota', 'status' => 'Out for Delivery', 'notes' => 'Kurir sedang menuju alamat penerima.', 'hours_ago' => 4],
                ],
                'incident' => null,
            ],
            [
                'tracking_number' => 'TRK-20261201-2099',
                'sender_id' => $bika->id,
                'courier_id' => $couriers[2]->id,
                'receiver_name' => 'PT Maju Logistik Nusantara',
                'receiver_phone' => '081122334455',
                'receiver_address' => 'Kawasan Industri Rungkut Blok C-12, Surabaya',
                'origin_city' => 'Metro',
                'destination_city' => 'Surabaya',
                'service_type' => 'kargo',
                'distance_km' => 980,
                'current_status' => 'Delivered',
                'shipped_at' => now()->subDays(8),
                'delivered_at' => now()->subDays(2),
                'packages' => [
                    [
                        'item_name' => 'Mesin Printer Thermal Industri (2 Unit)',
                        'category' => 'Mesin & Peralatan',
                        'weight_kg' => 18.5,
                        'length_cm' => 70,
                        'width_cm' => 55,
                        'height_cm' => 50,
                        'is_fragile' => true,
                        'declared_value' => 8200000,
                    ],
                ],
                'logs' => [
                    ['location' => 'Hub Metro', 'status' => 'Pending', 'notes' => 'Order kargo masuk sistem.', 'hours_ago' => 196],
                    ['location' => 'Hub Metro', 'status' => 'Picked Up', 'notes' => 'Paket diambil truk kargo.', 'hours_ago' => 190],
                    ['location' => 'Hub Semarang', 'status' => 'In Transit', 'notes' => 'Transit jalur pantura.', 'hours_ago' => 110],
                    ['location' => 'Hub Surabaya Rungkut', 'status' => 'Out for Delivery', 'notes' => 'Diantar ke gudang penerima.', 'hours_ago' => 52],
                    ['location' => 'Rungkut, Surabaya', 'status' => 'Delivered', 'notes' => 'Diterima oleh bagian gudang (Bpk. Hendra).', 'hours_ago' => 48],
                ],
                'incident' => null,
            ],
            [
                'tracking_number' => 'TRK-20261203-3310',
                'sender_id' => $siti->id,
                'courier_id' => $couriers[1]->id,
                'receiver_name' => 'Dewi Lestari',
                'receiver_phone' => '081344556677',
                'receiver_address' => 'Jl. Malioboro No. 19, Yogyakarta',
                'origin_city' => 'Bandar Lampung',
                'destination_city' => 'Yogyakarta',
                'service_type' => 'reguler',
                'distance_km' => 710,
                'current_status' => 'In Transit',
                'shipped_at' => now()->subDays(7), // Melewati SLA Reguler (5 hari) -> Delay Risk High!
                'delivered_at' => null,
                'packages' => [
                    [
                        'item_name' => 'Kopi Robusta Lampung Kemasan Box',
                        'category' => 'Makanan & Minuman',
                        'weight_kg' => 5.0,
                        'length_cm' => 40,
                        'width_cm' => 30,
                        'height_cm' => 25,
                        'is_fragile' => false,
                        'declared_value' => 650000,
                    ],
                ],
                'logs' => [
                    ['location' => 'Hub Kemiling', 'status' => 'Pending', 'notes' => 'Input resi oleh pengirim.', 'hours_ago' => 170],
                    ['location' => 'Hub Bandar Lampung', 'status' => 'Picked Up', 'notes' => 'Paket disortir.', 'hours_ago' => 165],
                    ['location' => 'Gudang Sortir Cirebon', 'status' => 'In Transit', 'notes' => 'Penjadwalan ulang armada tujuan Jateng/DIY.', 'hours_ago' => 40],
                ],
                'incident' => [
                    'issue_type' => 'Kemacetan & Overload Sortir',
                    'description' => 'Volume paket meningkat di hub transit Cirebon sehingga mengalami antrean muat.',
                    'resolved_status' => 'open',
                ],
            ],
            [
                'tracking_number' => 'TRK-20261210-4481',
                'sender_id' => $bika->id,
                'courier_id' => $couriers[0]->id,
                'receiver_name' => 'Rama Wijaya',
                'receiver_phone' => '082177889900',
                'receiver_address' => 'Jl. Veteran No. 5, Palembang',
                'origin_city' => 'Pringsewu',
                'destination_city' => 'Palembang',
                'service_type' => 'express',
                'distance_km' => 360,
                'current_status' => 'Picked Up',
                'shipped_at' => now()->subHours(14),
                'delivered_at' => null,
                'packages' => [
                    [
                        'item_name' => 'Aksesoris Kamera & Lensa',
                        'category' => 'Elektronik',
                        'weight_kg' => 1.4,
                        'length_cm' => 28,
                        'width_cm' => 22,
                        'height_cm' => 16,
                        'is_fragile' => true,
                        'declared_value' => 4200000,
                    ],
                ],
                'logs' => [
                    ['location' => 'Agen Pringsewu', 'status' => 'Pending', 'notes' => 'Order Express dibuat.', 'hours_ago' => 16],
                    ['location' => 'Hub Bandar Lampung', 'status' => 'Picked Up', 'notes' => 'Kurir Andi menjemput paket dan masuk jalur Express.', 'hours_ago' => 14],
                ],
                'incident' => null,
            ],
            [
                'tracking_number' => 'TRK-20261210-5590',
                'sender_id' => $siti->id,
                'courier_id' => null,
                'receiver_name' => 'Fajar Nugroho',
                'receiver_phone' => '081900112233',
                'receiver_address' => 'Jl. Pemuda No. 102, Semarang',
                'origin_city' => 'Pringsewu',
                'destination_city' => 'Semarang',
                'service_type' => 'reguler',
                'distance_km' => 640,
                'current_status' => 'Pending',
                'shipped_at' => null,
                'delivered_at' => null,
                'packages' => [
                    [
                        'item_name' => 'Kerajinan Tapis Lampung',
                        'category' => 'Fashion & Kerajinan',
                        'weight_kg' => 1.2,
                        'length_cm' => 50,
                        'width_cm' => 35,
                        'height_cm' => 12,
                        'is_fragile' => false,
                        'declared_value' => 950000,
                    ],
                ],
                'logs' => [
                    ['location' => 'Pringsewu', 'status' => 'Pending', 'notes' => 'Menunggu penugasan kurir untuk penjemputan.', 'hours_ago' => 2],
                ],
                'incident' => null,
            ],
        ];

        foreach ($demoShipments as $data) {
            if (ShipmentModel::where('tracking_number', $data['tracking_number'])->exists()) {
                continue;
            }

            $totalWeight = 0;
            $volumetricWeight = 0;
            $fragileSurcharge = 0;

            foreach ($data['packages'] as $pkg) {
                $item = new PackageItem(
                    itemName: $pkg['item_name'],
                    category: $pkg['category'],
                    weightKg: $pkg['weight_kg'],
                    lengthCm: $pkg['length_cm'],
                    widthCm: $pkg['width_cm'],
                    heightCm: $pkg['height_cm'],
                    isFragile: $pkg['is_fragile'],
                    declaredValue: $pkg['declared_value']
                );
                $totalWeight += $item->getWeightKg();
                $volumetricWeight += $item->calculateVolumetricWeight();
                $fragileSurcharge += $item->getFragileSurcharge();
            }

            $chargeableWeight = max($totalWeight, $volumetricWeight);
            $domainShipment = DomainShipment::forType($data['service_type']);
            $shippingCost = $domainShipment->calculateCost($chargeableWeight, $data['distance_km']) + $fragileSurcharge;

            $shipment = ShipmentModel::create([
                'tracking_number' => $data['tracking_number'],
                'sender_id' => $data['sender_id'],
                'courier_id' => $data['courier_id'],
                'receiver_name' => $data['receiver_name'],
                'receiver_phone' => $data['receiver_phone'],
                'receiver_address' => $data['receiver_address'],
                'origin_city' => $data['origin_city'],
                'destination_city' => $data['destination_city'],
                'service_type' => $data['service_type'],
                'total_weight' => round($totalWeight, 2),
                'volumetric_weight' => round($volumetricWeight, 2),
                'chargeable_weight' => round($chargeableWeight, 2),
                'distance_km' => $data['distance_km'],
                'shipping_cost' => round($shippingCost, 2),
                'estimated_days' => $domainShipment->getEstimatedDays(),
                'current_status' => $data['current_status'],
                'shipped_at' => $data['shipped_at'],
                'delivered_at' => $data['delivered_at'],
            ]);

            foreach ($data['packages'] as $pkg) {
                Package::create(array_merge($pkg, ['shipment_id' => $shipment->id]));
            }

            foreach ($data['logs'] as $log) {
                TrackingLog::create([
                    'shipment_id' => $shipment->id,
                    'courier_id' => $data['courier_id'],
                    'location' => $log['location'],
                    'status' => $log['status'],
                    'notes' => $log['notes'],
                    'scanned_at' => now()->subHours($log['hours_ago']),
                ]);
            }

            if ($data['incident']) {
                DeliveryIncident::create([
                    'shipment_id' => $shipment->id,
                    'issue_type' => $data['incident']['issue_type'],
                    'description' => $data['incident']['description'],
                    'resolved_status' => $data['incident']['resolved_status'],
                ]);
            }
        }
    }
}
