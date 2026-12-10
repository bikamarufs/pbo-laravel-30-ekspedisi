@extends('layouts.guest')

@section('title', 'SwiftTrack — Lacak Resi & Kalkulator Ongkir')

@section('content')
<section class="hero-banner py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-success bg-opacity-25 border border-success text-white mb-2 px-3 py-2">
                    <i class="bi bi-lightning-charge-fill me-1"></i>Public Live Waybill Tracker & Smart SLA Detector
                </span>
                <h1 class="display-6 fw-bold mb-3">Lacak Pengiriman Barang Secara Real-Time</h1>
                <p class="text-white-50 mb-4">
                    Pantau perjalanan paket Anda tanpa perlu login, lengkap dengan timeline visual, detektor keterlambatan SLA otomatis, serta kalkulator berat aktual vs berat volumetrik.
                </p>

                <form action="{{ route('tracker.index') }}" method="GET" class="bg-white p-2 rounded-3 shadow d-flex gap-2">
                    <input type="text" name="resi" value="{{ $resi }}" class="form-control border-0 form-control-lg" placeholder="Masukkan Nomor Resi (contoh: TRK-20261210-0037)" required>
                    <button type="submit" class="btn btn-emerald btn-lg px-4 fw-semibold">
                        <i class="bi bi-search me-1"></i>Lacak
                    </button>
                </form>

                @if($sampleShipments->isNotEmpty())
                    <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
                        <small class="text-white-50">Resi Demo:</small>
                        @foreach($sampleShipments as $sample)
                            <a href="{{ route('tracker.index', ['resi' => $sample->tracking_number]) }}" class="badge text-bg-light text-decoration-none py-2 px-2">
                                {{ $sample->tracking_number }} ({{ $sample->current_status }})
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="col-lg-5">
                <div class="card bg-white text-dark p-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-calculator me-2 text-emerald"></i>Kalkulator Ongkir & Berat Volumetrik</h5>
                    <form id="rateCalculatorForm">
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Berat Aktual (kg)</label>
                                <input type="number" step="0.1" min="0.1" class="form-control form-control-sm" id="calc_weight" value="2" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Jarak Estimasi (km)</label>
                                <input type="number" step="1" min="1" class="form-control form-control-sm" id="calc_distance" value="250" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Panjang (cm)</label>
                                <input type="number" step="1" min="1" class="form-control form-control-sm" id="calc_length" value="40" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Lebar (cm)</label>
                                <input type="number" step="1" min="1" class="form-control form-control-sm" id="calc_width" value="30" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Tinggi (cm)</label>
                                <input type="number" step="1" min="1" class="form-control form-control-sm" id="calc_height" value="25" required>
                            </div>
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Layanan (Polymorphic)</label>
                                <select class="form-select form-select-sm" id="calc_service">
                                    <option value="reguler">Reguler (3-5 Hari)</option>
                                    <option value="express">Express (1-2 Hari)</option>
                                    <option value="kargo">Kargo (5-10 Hari, Min 10kg)</option>
                                </select>
                            </div>
                            <div class="col-5 d-flex align-items-end">
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="calc_fragile">
                                    <label class="form-check-label small" for="calc_fragile">Fragile (+Asuransi)</label>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <button type="submit" class="btn btn-navy btn-sm w-100 fw-semibold">
                                    Hitung Estimasi Ongkir
                                </button>
                            </div>
                        </div>
                    </form>

                    <div id="calcResultBox" class="mt-3 p-3 rounded bg-light border d-none">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Berat Aktual vs Volumetrik:</span>
                            <strong id="resWeights">-</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Berat Tertagih:</span>
                            <strong id="resChargeable" class="text-navy">-</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Estimasi SLA:</span>
                            <strong id="resSla">-</strong>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Estimasi Total:</span>
                            <span class="fs-5 fw-bold text-emerald" id="resTotal">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container my-5">
    @if($notFound)
        <div class="card p-5 text-center border-danger">
            <i class="bi bi-search text-danger display-4 mb-3"></i>
            <h4 class="fw-bold">Nomor Resi "{{ $resi }}" Tidak Ditemukan</h4>
            <p class="text-muted mb-0">Pastikan penulisan nomor resi sudah benar (format: TRK-YYYYMMDD-XXXX).</p>
        </div>
    @elseif($trackingResult)
        @php
            $shipment = $trackingResult['shipment'];
            $sla = $trackingResult['sla_risk'];
            $steps = $trackingResult['steps'];
            $currentIndex = $trackingResult['current_step_index'];
        @endphp

        <div class="card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <span class="text-muted small">Nomor Resi</span>
                    <h2 class="fw-bold text-navy mb-1">{{ $shipment->tracking_number }}</h2>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @include('partials.status_badge', ['status' => $shipment->current_status])
                        <span class="badge bg-light text-dark border text-uppercase">{{ $shipment->service_type }}</span>
                        @include('partials.sla_badge', ['slaRisk' => $sla])
                    </div>
                </div>
                <div class="text-md-end">
                    <div class="text-muted small">Rute Pengiriman</div>
                    <div class="fw-bold fs-5 text-navy">{{ $shipment->origin_city }} <i class="bi bi-arrow-right mx-1 text-emerald"></i> {{ $shipment->destination_city }}</div>
                    <small class="text-muted">Estimasi Layanan: {{ $shipment->estimated_days }} hari | Berat Tertagih: {{ $shipment->chargeable_weight }} kg</small>
                </div>
            </div>

            @if($sla['is_delayed'])
                <div class="alert alert-danger d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                    <div>
                        <strong>Peringatan Smart SLA & Delay Risk Detector:</strong>
                        <div>{{ $sla['message'] }}</div>
                    </div>
                </div>
            @elseif($sla['risk_level'] === 'warning')
                <div class="alert alert-warning d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-clock-history fs-3"></i>
                    <div>
                        <strong>Info Smart SLA:</strong> {{ $sla['message'] }}
                    </div>
                </div>
            @endif

            {{-- Visual Progress Bar --}}
            @if($shipment->current_status === 'Returned')
                <div class="alert alert-danger mb-4">
                    <i class="bi bi-arrow-return-left me-2"></i>Paket berstatus <strong>Returned</strong> (Dikembalikan ke pengirim).
                </div>
            @else
                <div class="mb-4">
                    <div class="progress mb-3" style="height: 10px;">
                        <div class="progress-bar bg-success progress-bar-striped" style="width: {{ $trackingResult['progress_percent'] }}%;"></div>
                    </div>
                    <div class="row text-center g-2">
                        @foreach($steps as $idx => $stepName)
                            @php $done = $idx <= $currentIndex; @endphp
                            <div class="col">
                                <div class="p-2 rounded border {{ $done ? 'bg-success bg-opacity-10 border-success text-success fw-semibold' : 'bg-light text-muted' }}">
                                    <i class="bi {{ $done ? 'bi-check-circle-fill' : 'bi-circle' }} d-block fs-5 mb-1"></i>
                                    <small>{{ $stepName }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-7">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-clock-history me-2 text-emerald"></i>Riwayat Pelacakan (Timeline)</h5>
                    <div class="list-group">
                        @forelse($shipment->trackingLogs as $log)
                            <div class="list-group-item border-start border-4 {{ $loop->first ? 'border-success bg-success bg-opacity-10' : 'border-secondary' }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>{{ $log->status }} — {{ $log->location }}</strong>
                                    <small class="text-muted">{{ $log->scanned_at->format('d M Y, H:i') }}</small>
                                </div>
                                <p class="mb-1 small text-muted">{{ $log->notes }}</p>
                                @if($log->courier)
                                    <small class="text-navy"><i class="bi bi-person-badge me-1"></i>Kurir: {{ $log->courier->name }} ({{ $log->courier->courier_code }})</small>
                                @endif
                            </div>
                        @empty
                            <div class="list-group-item text-muted">Belum ada riwayat pelacakan.</div>
                        @endforelse
                    </div>
                </div>

                <div class="col-lg-5">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-box-seam me-2 text-emerald"></i>Detail Paket & Pengiriman</h5>
                    <div class="bg-light p-3 rounded border mb-3 small">
                        <div><strong>Pengirim:</strong> {{ $shipment->sender->name }}</div>
                        <div><strong>Penerima:</strong> {{ $shipment->receiver_name }} ({{ $shipment->receiver_phone }})</div>
                        <div><strong>Alamat:</strong> {{ $shipment->receiver_address }}</div>
                        <div><strong>Berat Aktual:</strong> {{ $shipment->total_weight }} kg | <strong>Volumetrik:</strong> {{ $shipment->volumetric_weight }} kg</div>
                        <div><strong>Ongkos Kirim:</strong> Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}</div>
                    </div>

                    <ul class="list-group mb-3">
                        @foreach($shipment->packages as $pkg)
                            <li class="list-group-item d-flex justify-content-between align-items-center small">
                                <div>
                                    <div class="fw-semibold">{{ $pkg->item_name }}</div>
                                    <span class="text-muted">{{ $pkg->category }} • {{ $pkg->length_cm }}x{{ $pkg->width_cm }}x{{ $pkg->height_cm }} cm</span>
                                    @if($pkg->is_fragile)
                                        <span class="badge bg-warning text-dark ms-1">Fragile</span>
                                    @endif
                                </div>
                                <span class="badge bg-navy">{{ $pkg->weight_kg }} kg</span>
                            </li>
                        @endforeach
                    </ul>

                    @if($shipment->incidents->isNotEmpty())
                        <h6 class="fw-bold text-danger"><i class="bi bi-exclamation-circle me-1"></i>Catatan Kendala</h6>
                        @foreach($shipment->incidents as $incident)
                            <div class="alert alert-warning py-2 px-3 small mb-2">
                                <strong>{{ $incident->issue_type }}</strong> ({{ strtoupper($incident->resolved_status) }}):
                                <div>{{ $incident->description }}</div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <i class="bi bi-diagram-3 fs-2 text-emerald mb-2"></i>
                    <h5 class="fw-bold text-navy">3 Layanan Polymorphic</h5>
                    <p class="text-muted small mb-0">Express (SLA 1-2 hari), Reguler (3-5 hari), dan Kargo (5-10 hari) dengan kalkulasi tarif otomatis.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <i class="bi bi-rulers fs-2 text-emerald mb-2"></i>
                    <h5 class="fw-bold text-navy">Berat Aktual vs Volumetrik</h5>
                    <p class="text-muted small mb-0">Perhitungan otomatis menggunakan rumus <code>(P x L x T) / 6000</code> untuk menentukan berat tertagih yang adil.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <i class="bi bi-shield-exclamation fs-2 text-emerald mb-2"></i>
                    <h5 class="fw-bold text-navy">Smart SLA & Delay Risk</h5>
                    <p class="text-muted small mb-0">Deteksi keterlambatan pengiriman secara real-time berdasarkan jenis layanan dan durasi transit.</p>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.getElementById('rateCalculatorForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const payload = {
        weight_kg: document.getElementById('calc_weight').value,
        length_cm: document.getElementById('calc_length').value,
        width_cm: document.getElementById('calc_width').value,
        height_cm: document.getElementById('calc_height').value,
        distance_km: document.getElementById('calc_distance').value,
        service_type: document.getElementById('calc_service').value,
        is_fragile: document.getElementById('calc_fragile').checked ? 1 : 0,
        declared_value: 1000000
    };

    const res = await fetch('{{ route('tracker.estimate') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
    });

    const json = await res.json();
    if (!res.ok || !json.success) {
        alert(json.message || 'Gagal menghitung ongkir');
        return;
    }

    const d = json.data;
    document.getElementById('resWeights').innerText = `${d.actual_weight_kg} kg vs ${d.volumetric_weight_kg} kg`;
    document.getElementById('resChargeable').innerText = `${d.chargeable_weight_kg} kg ` + (d.used_volumetric ? '(Volumetrik)' : '(Aktual)');
    document.getElementById('resSla').innerText = `${d.estimated_days} hari (Maks SLA ${d.max_sla_days} hari)`;
    document.getElementById('resTotal').innerText = 'Rp ' + Number(d.total_cost).toLocaleString('id-ID');
    document.getElementById('calcResultBox').classList.remove('d-none');
});
</script>
@endpush
