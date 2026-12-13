@extends('layouts.app')

@section('title', 'Buat Pengiriman Baru — SwiftTrack')
@section('page-title', 'Buat Pesanan Pengiriman Baru')

@section('content')
<form method="POST" action="{{ route('shipments.store') }}">
    @csrf
    <datalist id="supportedCities">
        @foreach($cities as $city)
            <option value="{{ $city }}">
        @endforeach
    </datalist>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-person-lines-fill me-2 text-emerald"></i>Informasi Penerima & Rute</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Penerima</label>
                        <input type="text" name="receiver_name" value="{{ old('receiver_name') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. HP Penerima</label>
                        <input type="text" name="receiver_phone" value="{{ old('receiver_phone') }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap Penerima</label>
                        <textarea name="receiver_address" rows="2" class="form-control" required>{{ old('receiver_address') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kota Asal</label>
                        <input type="text" name="origin_city" id="originCity" list="supportedCities" value="{{ old('origin_city', 'Pringsewu') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kota Tujuan</label>
                        <input type="text" name="destination_city" id="destinationCity" list="supportedCities" value="{{ old('destination_city') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Layanan Pengiriman</label>
                        <select name="service_type" class="form-select" required>
                            <option value="reguler" {{ old('service_type') === 'reguler' ? 'selected' : '' }}>Reguler (SLA 3-5 Hari)</option>
                            <option value="express" {{ old('service_type') === 'express' ? 'selected' : '' }}>Express (SLA 1-2 Hari)</option>
                            <option value="kargo" {{ old('service_type') === 'kargo' ? 'selected' : '' }}>Kargo (SLA 5-10 Hari, Min 10 kg)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Estimasi Jarak (km)</label>
                        <input type="number" step="0.01" min="0" name="distance_km" id="distanceKm" value="{{ old('distance_km', $fallbackDistance) }}" class="form-control" required>
                        <small class="text-muted">Dihitung otomatis untuk kota terdaftar; kota bebas memakai jarak fallback yang dapat disesuaikan.</small>
                    </div>

                    @if(auth()->user()->isAdmin())
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tugaskan Kurir (Opsional)</label>
                            <select name="courier_id" class="form-select">
                                <option value="">-- Pilih Kurir --</option>
                                @foreach($couriers as $courier)
                                    <option value="{{ $courier->id }}">{{ $courier->name }} ({{ $courier->courier_code }} - {{ $courier->status }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-navy mb-0"><i class="bi bi-box-seam me-2 text-emerald"></i>Detail Paket Barang</h5>
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="addPackageRow()">
                        <i class="bi bi-plus-circle me-1"></i>Tambah Item
                    </button>
                </div>

                <div id="packageRows" class="d-flex flex-column gap-3">
                    <div class="border rounded p-3 bg-light package-row">
                        <div class="row g-2">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Nama Barang</label>
                                <input type="text" name="packages[0][item_name]" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Kategori</label>
                                <input type="text" name="packages[0][category]" value="Elektronik" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Berat (kg)</label>
                                <input type="number" step="0.1" name="packages[0][weight_kg]" value="2" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">P (cm)</label>
                                <input type="number" step="1" min="1" name="packages[0][length_cm]" value="30" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">L (cm)</label>
                                <input type="number" step="1" min="1" name="packages[0][width_cm]" value="25" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">T (cm)</label>
                                <input type="number" step="1" min="1" name="packages[0][height_cm]" value="20" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nilai Barang (Rp)</label>
                                <input type="number" step="1000" min="0" name="packages[0][declared_value]" value="500000" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" name="packages[0][is_fragile]" id="fragile0">
                                    <label class="form-check-label small" for="fragile0">Barang Pecah Belah (Fragile)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-emerald fw-semibold px-4">
                        <i class="bi bi-check2-circle me-1"></i>Terbitkan Resi & Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
const routeCityCoordinates = @json($cityCoordinates);
const fallbackDistanceKm = Number(@json($fallbackDistance));
const originCityInput = document.getElementById('originCity');
const destinationCityInput = document.getElementById('destinationCity');
const distanceInput = document.getElementById('distanceKm');

function findCityCoordinates(city) {
    const cityName = Object.keys(routeCityCoordinates).find(
        name => name.toLowerCase() === city.trim().toLowerCase()
    );
    return cityName ? routeCityCoordinates[cityName] : null;
}

function updateEstimatedDistance() {
    const origin = findCityCoordinates(originCityInput.value);
    const destination = findCityCoordinates(destinationCityInput.value);

    if (origin && destination) {
        const toRadians = degrees => degrees * Math.PI / 180;
        const latitudeDelta = toRadians(destination.lat - origin.lat);
        const longitudeDelta = toRadians(destination.lng - origin.lng);
        const originLatitude = toRadians(origin.lat);
        const destinationLatitude = toRadians(destination.lat);
        const a = Math.sin(latitudeDelta / 2) ** 2
            + Math.cos(originLatitude) * Math.cos(destinationLatitude) * Math.sin(longitudeDelta / 2) ** 2;
        distanceInput.value = (6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))).toFixed(2);
    } else if (originCityInput.value.trim() && destinationCityInput.value.trim()) {
        distanceInput.value = fallbackDistanceKm;
    }
}

originCityInput.addEventListener('input', updateEstimatedDistance);
destinationCityInput.addEventListener('input', updateEstimatedDistance);
updateEstimatedDistance();

let pkgIdx = 1;
function addPackageRow() {
    const container = document.getElementById('packageRows');
    const html = `
    <div class="border rounded p-3 bg-light package-row position-relative">
        <button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-2" onclick="this.parentElement.remove()">
            <i class="bi bi-x"></i>
        </button>
        <div class="row g-2">
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Nama Barang</label>
                <input type="text" name="packages[${pkgIdx}][item_name]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Kategori</label>
                <input type="text" name="packages[${pkgIdx}][category]" value="Umum" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Berat (kg)</label>
                <input type="number" step="0.1" name="packages[${pkgIdx}][weight_kg]" value="1" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">P (cm)</label>
                <input type="number" step="1" min="1" name="packages[${pkgIdx}][length_cm]" value="20" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">L (cm)</label>
                <input type="number" step="1" min="1" name="packages[${pkgIdx}][width_cm]" value="20" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">T (cm)</label>
                <input type="number" step="1" min="1" name="packages[${pkgIdx}][height_cm]" value="15" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nilai Barang (Rp)</label>
                <input type="number" step="1000" min="0" name="packages[${pkgIdx}][declared_value]" value="0" class="form-control form-control-sm">
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" name="packages[${pkgIdx}][is_fragile]" id="fragile${pkgIdx}">
                    <label class="form-check-label small" for="fragile${pkgIdx}">Barang Pecah Belah</label>
                </div>
            </div>
        </div>
    </div>`;
    container.insertAdjacentHTML('beforeend', html);
    pkgIdx++;
}
</script>
@endpush
