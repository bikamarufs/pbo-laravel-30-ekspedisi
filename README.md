# SwiftTrack (LogiTrack) — Sistem Pelacakan Pengiriman Barang

Aplikasi web manajemen ekspedisi dan pelacakan pengiriman barang setara web ekspedisi komersial (JNE / J&T Express) berbasis **Laravel 12**, **PHP 8.2+**, **MySQL**, dan **Bootstrap 5** yang mengimplementasikan secara lengkap 14 konsep **Pemrograman Berorientasi Objek (PBO)**.

---

## Identitas Mahasiswa & Project

| Keterangan | Detail |
| :--- | :--- |
| **Nama Aplikasi** | SwiftTrack / LogiTrack — Sistem Pelacakan Pengiriman Barang |
| **Nama Mahasiswa** | Bika Ma'ruf Sabarudin |
| **NIM / NPM** | 2025606601037 |
| **Kelas** | PBO - A (Universitas Muhammadiyah Pringsewu / UMPRI) |
| **Nomor Urut / Tema** | 37 (Urutan Tema 30 — Pelacakan Pengiriman Barang) |
| **Repository Resmi** | [pbo-laravel-30-ekspedisi](https://github.com/bikamarufs/pbo-laravel-30-ekspedisi.git) |

---

## Teknologi yang Digunakan

- **Backend Framework:** Laravel 12 (PHP 8.2+)
- **Database:** MySQL (6 tabel utama dengan relasi Eloquent)
- **Frontend UI:** Bootstrap 5.3, Bootstrap Icons, Chart.js
- **Testing:** PHPUnit 11 (`tests/Feature/ShipmentPboTest.php`)

---

## Daftar Fitur Utama

1. **Autentikasi & Otorisasi Multi-Role (`admin` & `user`)**
   - Login, Register Pengirim, Logout, dan proteksi rute berbasis `RoleMiddleware`.
2. **Dashboard Admin & Dashboard User (Pengirim)**
   - **Admin:** Statistik total pengiriman, paket dalam perjalanan, kurir aktif, total pendapatan ongkir, grafik rekap status pengiriman (Chart.js), dan panel deteksi keterlambatan SLA.
   - **User:** Riwayat pengiriman pribadi, form buat pesanan pengiriman baru, dan cek resi cepat.
3. **CRUD Lengkap Entitas Utama**
   - Manajemen Pengiriman & Resi (dilengkapi **Cetak Label Resi Thermal (`Print Waybill`)** & **Cetak Invoice Resmi**).
   - Manajemen Detail Paket (dengan kalkulasi berat volumetrik `(P × L × T) / 6000` & surcharge barang pecah belah).
   - Manajemen Kurir.
   - Manajemen Log & Update Status Pelacakan.
   - Manajemen Kendala Pengiriman (`delivery_incidents`).
4. **Pencarian, Filter & Laporan Print-Ready**
   - Filter pengiriman berdasarkan Nomor Resi, Kota Tujuan, Jenis Layanan, dan Status (`Pending`, `Picked Up`, `In Transit`, `Out for Delivery`, `Delivered`, `Returned`).
   - Rekapitulasi laporan per periode tanggal dan per jenis layanan dengan tampilan siap cetak (`Print Ready`).
5. **Fitur Unik & UI/UX Ala Ekspedisi Komersial (JNE / J&T)**
   - **Tab 1 — Lacak Paket (Track & Trace):** Halaman publik tanpa login dengan input resi besar, progress stepper horizontal (`Pending` → `Picked Up` → `In Transit` → `Out for Delivery` → `Delivered`), dan **Timeline Vertikal** riwayat perjalanan paket terbaru di paling atas.
   - **Tab 2 — Cek Estimasi Ongkir:** Simulasi rute, jarak, berat aktual, dan dimensi (`P × L × T`) yang memanggil `RegularShipment`, `ExpressShipment`, dan `CargoShipment` secara *polymorphic* untuk menampilkan kartu perbandingan tarif berdampingan.
   - **Smart SLA & Delay Risk Detector:** Mendeteksi otomatis keterlambatan berdasarkan batas SLA layanan (`Express` maks 2 hari, `Reguler` maks 5 hari, `Kargo` maks 10 hari) dengan badge peringatan merah.
   - **Auto-Distance Estimator & Smart Hub Transit:** Jarak kota terdaftar dihitung dengan rumus Haversine dan checkpoint transit dibuat otomatis; Admin dapat melanjutkan status/log hingga paket terkirim.
   - **Interactive Route Map:** Leaflet.js menampilkan rute, kota asal/tujuan, hub yang sudah dilewati, dan posisi paket pada halaman lacak resi publik.
   - **Cetak Label Resi Thermal (`Print Waybill`):** Stiker label siap cetak (`@media print`) dengan barcode & QR visual resi, kode layanan besar (`REG` / `EXP` / `CRG`), detail pengirim/penerima, serta label peringatan **`FRAGILE - JANGAN DIBANTING`**.

---

## Pemetaan 14 Materi PBO

| Materi | Konsep PBO | Nama Class / Trait / Interface | Path File | Penjelasan Implementasi |
| :---: | :--- | :--- | :--- | :--- |
| **1–2** | Class & Object | `Shipment`, `RegularShipment`, `ExpressShipment`, `CargoShipment`, `PackageItem`, `CourierAgent`, `WaybillGenerator`, `SlaMonitor`, `RoutePlanner` | `app/Domain/*.php`, `app/Domain/RoutePlanner.php` | Pemodelan class domain bisnis di luar Model & Controller Eloquent. |
| **3** | Property & Method | `Shipment`, `PackageItem`, `SlaMonitor` | `app/Domain/Shipment.php`, `app/Domain/PackageItem.php`, `app/Domain/SlaMonitor.php` | Method bisnis nyata: hitung berat volumetrik `(P×L×T)/6000`, validasi transisi status, evaluasi SLA. |
| **4** | Constructor & Destructor | `Shipment`, `ShippingRateCalculator` | `app/Domain/Shipment.php`, `app/Domain/ShippingRateCalculator.php` | `__construct()` untuk inisialisasi state awal & `__destruct()` untuk pencatatan audit trail sesi objek. |
| **5** | Encapsulation | `Shipment`, `PackageItem`, `CourierAgent`, `ShippingRateCalculator`, `RoutePlanner` | `app/Domain/*.php`, `app/Domain/RoutePlanner.php` | Visibility `private` dan `protected` pada properti sensitif (`$baseFee`, `$trackingNumber`, `$weightKg`, koordinat kota) disertai akses tervalidasi. |
| **6** | Inheritance | `Shipment` (Parent), `RegularShipment`, `ExpressShipment`, `CargoShipment` (Child) | `app/Domain/Shipment.php`, `RegularShipment.php`, `ExpressShipment.php`, `CargoShipment.php` | Pewarisan atribut tarif dasar, tracking timeline, dan validasi dari `Shipment` ke 3 jenis layanan pengiriman. |
| **7** | Polymorphism | `RegularShipment`, `ExpressShipment`, `CargoShipment` | `app/Domain/RegularShipment.php`, `ExpressShipment.php`, `CargoShipment.php` | Override `calculateCost(float $weight, float $distance)` dan `getEstimatedDays()` dengan rumus tarif, aturan minimum berat, & SLA berbeda. |
| **8** | Abstraction | `abstract class Shipment` | `app/Domain/Shipment.php` | Abstract class dengan method abstrak (`calculateCost()`, `getEstimatedDays()`, `getServiceCode()`) yang tidak dapat diinstansiasi langsung. |
| **9** | Interface | `TrackableInterface`, `BillableInterface` | `app/Interfaces/TrackableInterface.php`, `app/Interfaces/BillableInterface.php` | Kontrak method pelacakan dan tagihan yang diimplementasikan oleh `Shipment`, `ShippingRateCalculator`, dan `FinalInvoiceReceipt`. |
| **10** | Static, Final, & Trait | `GeneratesResiCode`, `LogsActivity`, `FinalInvoiceReceipt`, `RoutePlanner`, `WaybillGenerator::formatResi()`, `ShippingRateCalculator::$taxRate` | `app/Traits/*.php`, `app/Domain/RoutePlanner.php`, `FinalInvoiceReceipt.php`, `WaybillGenerator.php`, `ShippingRateCalculator.php` | Trait pembuatan kode resi `TRK-YYYYMMDD-XXXX` & log aktivitas; data koordinat kota statis; static property/method; `final class` & `final function validateResiFormat()`. |
| **11** | Exception Handling | `InvalidShipmentStatusException` | `app/Exceptions/InvalidShipmentStatusException.php` | Custom exception saat berat `<= 0` atau status `Delivered`/`Returned` diubah mundur; ditangani `try-catch` di Controller/Service. |
| **12** | Relasi Objek & Database | `User`, `Courier`, `Shipment`, `Package`, `TrackingLog`, `DeliveryIncident` | `app/Models/*.php` | Relasi Eloquent `hasMany`, `belongsTo`, `hasOne` (6 tabel) serta method `toDomainObject()` penghubung ke class domain (dengan alias `ShipmentModel`). |
| **13** | MVC & Service Layer | `ShipmentTrackingService`, Controllers, `RoleMiddleware` | `app/Services/ShipmentTrackingService.php`, `app/Http/Controllers/*.php` | Pemisahan bersih: Controller hanya menangani Request/Response, orkestrasi PBO berada di Service Layer. |
| **14** | Testing & Dokumentasi | `ShipmentPboTest` & `README.md` | `tests/Feature/ShipmentPboTest.php`, `README.md` | Pengujian otomatis PHPUnit untuk polymorphism, abstraction, final, exception, SLA, compare tarif, print waybill, dan dokumentasi lengkap. |

---

## Struktur Database (6 Tabel)

1. `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `address`)
2. `couriers` (`id`, `user_id`, `courier_code`, `name`, `phone`, `vehicle_type`, `license_plate`, `status`)
3. `shipments` (`id`, `tracking_number`, `sender_id`, `courier_id`, `receiver_name`, `receiver_phone`, `receiver_address`, `origin_city`, `destination_city`, `service_type`, `total_weight`, `volumetric_weight`, `chargeable_weight`, `distance_km`, `shipping_cost`, `estimated_days`, `current_status`, `shipped_at`, `delivered_at`)
4. `packages` (`id`, `shipment_id`, `item_name`, `category`, `weight_kg`, `length_cm`, `width_cm`, `height_cm`, `is_fragile`, `declared_value`)
5. `tracking_logs` (`id`, `shipment_id`, `courier_id`, `location`, `status`, `notes`, `scanned_at`)
6. `delivery_incidents` (`id`, `shipment_id`, `issue_type`, `description`, `resolved_status`)

---

## Panduan Instalasi dari Awal

1. **Clone repository**
   ```bash
   git clone https://github.com/bikamarufs/pbo-laravel-30-ekspedisi.git
   cd pbo-laravel-30-ekspedisi
   ```
2. **Install dependensi Composer**
   ```bash
   composer install
   ```
3. **Konfigurasi file `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database MySQL pada `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pbo_laravel_37_pengiriman
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. **Buat database MySQL, jalankan migrasi dan seeder**
   ```bash
   php artisan migrate --seed
   ```
5. **Jalankan server pengembangan & pengujian**
   ```bash
   php artisan serve
   php artisan test
   ```

---

## Akun Demo (Hasil Seeder)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@umpri.ac.id` | `password` |
| **User (Pengirim)** | `bika@umpri.ac.id` | `password` |

Contoh nomor resi demo untuk diuji pada **Public Live Waybill Tracker**:
- `TRK-20261210-0037` (Express — terdeteksi **SLA Delay Risk**)
- `TRK-20261209-1042` (Reguler — *Out for Delivery*)
- `TRK-20261201-2099` (Kargo — *Delivered*)

---

## Screenshot Aplikasi

> _Placeholder: Tambahkan tangkapan layar halaman utama aplikasi setelah dijalankan._

1. **Public Live Waybill Tracker (Tab Track & Trace + Tab Cek Ongkir)** — `[Screenshot Placeholder: docs/screenshots/public-tracker.png]`
2. **Dashboard Admin & Smart SLA Delay Risk Detector** — `[Screenshot Placeholder: docs/screenshots/admin-dashboard.png]`
3. **Cetak Label Resi Thermal (Print Waybill)** — `[Screenshot Placeholder: docs/screenshots/print-waybill.png]`
4. **Laporan Rekapitulasi Pengiriman (Print Ready)** — `[Screenshot Placeholder: docs/screenshots/reports.png]`

---

## Link Video Demo YouTube

- **Video Presentasi & Demo Aplikasi:** `[Placeholder Link Video YouTube — akan diperbarui setelah upload]`
