@extends('layouts.guest')

@section('title', 'SwiftTrack — Lacak Resi & Cek Ongkir Ala JNE / J&T')

@push('styles')
<style>
    .hero-logistics {
        background: linear-gradient(135deg, #071626 0%, #0F2942 55%, #0D4B4B 100%);
        position: relative;
        overflow: hidden;
    }
    .hero-logistics::after {
        content: "";
        position: absolute;
        top: -80px;
        right: -80px;
        width: 340px;
        height: 340px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(220, 38, 38, 0.22) 0%, rgba(16, 185, 129, 0.08) 55%, transparent 75%);
        pointer-events: none;
    }
    .crimson-pill {
        background: linear-gradient(90deg, #DC2626 0%, #B91C1C 100%);
        color: #fff;
    }
    .tracker-tabs .nav-link {
        color: #E2E8F0;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        font-weight: 600;
        padding: 0.75rem 1.4rem;
        border-radius: 0.65rem;
    }
    .tracker-tabs .nav-link.active {
        background: #10B981;
        border-color: #10B981;
        color: #fff;
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35);
    }
    .stepper-horizontal {
        display: flex;
        justify-content: space-between;
        position: relative;
        gap: 0.5rem;
    }
    .stepper-step {
        flex: 1;
        text-align: center;
        position: relative;
        z-index: 1;
    }
    .stepper-icon {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.4rem;
        border: 2px solid #CBD5E1;
        background: #fff;
        color: #64748B;
        font-size: 1.1rem;
    }
    .stepper-step.completed .stepper-icon {
        background: #10B981;
        border-color: #10B981;
        color: #fff;
    }
    .stepper-step.active .stepper-icon {
        background: #0F2942;
        border-color: #10B981;
        color: #fff;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.25);
    }
    .timeline-vertical {
        position: relative;
        padding-left: 2.35rem;
    }
    .timeline-vertical::before {
        content: "";
        position: absolute;
        left: 15px;
        top: 6px;
        bottom: 10px;
        width: 2px;
        background: #CBD5E1;
    }
    .timeline-item {
        position: relative;
        padding-bottom: 1.35rem;
    }
    .timeline-item:last-child {
        padding-bottom: 0;
    }
    .timeline-dot {
        position: absolute;
        left: -2.35rem;
        top: 0;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        border: 2px solid #94A3B8;
        color: #475569;
        font-size: 0.9rem;
    }
    .timeline-item.is-latest .timeline-dot {
        background: #10B981;
        border-color: #059669;
        color: #fff;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2);
    }
    .rate-card {
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .rate-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 41, 66, 0.1);
    }
</style>
@if($trackingResult && $trackingResult['route_map'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        #routeMap {
            width: 100%;
            height: 360px;
            border-radius: 0.75rem;
            background: #e2e8f0;
            z-index: 0;
        }
        .route-map-icon {
            background: transparent;
            border: 0;
        }
        .route-marker {
            display: block;
            width: 16px;
            height: 16px;
            border: 3px solid #fff;
            border-radius: 50%;
            box-shadow: 0 1px 5px rgba(15, 41, 66, 0.5);
        }
        .route-marker-origin { background: #059669; }
        .route-marker-destination { background: #dc2626; }
        .route-marker-visited { background: #0ea5e9; }
        .route-marker-planned { background: #64748b; }
        .route-marker-current {
            width: 20px;
            height: 20px;
            background: #f59e0b;
            border: 3px solid #fff;
            border-radius: 50%;
            box-shadow: 0 0 0 rgba(245, 158, 11, 0.6);
            animation: route-marker-pulse 1.8s infinite;
        }
        @keyframes route-marker-pulse {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.6); }
            70% { box-shadow: 0 0 0 12px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }
        @media (max-width: 575.98px) {
            #routeMap { height: 300px; }
        }
    </style>
@endif
@endpush

@section('content')
<section class="hero-logistics text-white py-5">
    <div class="container position-relative" style="z-index: 2;">
        <div class="text-center mx-auto mb-4" style="max-width: 760px;">
            <span class="badge crimson-pill px-3 py-2 mb-3">
                <i class="bi bi-lightning-charge-fill me-1"></i>SwiftTrack Express &amp; Logistics — Live Waybill System
            </span>
            <h1 class="display-6 fw-bold mb-2">Lacak Paket &amp; Cek Tarif Ongkir Secara Real-Time</h1>
            <p class="text-white-50 mb-0">
                Pantau posisi paket dengan progress stepper &amp; timeline checkpoint, deteksi keterlambatan SLA otomatis, serta bandingkan tarif Reguler, Express, dan Kargo sekaligus.
            </p>
        </div>

        <div class="mx-auto" style="max-width: 920px;">
            <ul class="nav nav-pills justify-content-center gap-2 tracker-tabs mb-3" id="trackerTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeTab === 'track' ? 'active' : '' }}" id="tab-track-btn" data-bs-toggle="pill" data-bs-target="#tab-track" type="button" role="tab">
                        <i class="bi bi-geo-alt-fill me-2"></i>Lacak Paket (Track &amp; Trace)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeTab === 'tarif' ? 'active' : '' }}" id="tab-tarif-btn" data-bs-toggle="pill" data-bs-target="#tab-tarif" type="button" role="tab">
                        <i class="bi bi-calculator-fill me-2"></i>Cek Estimasi Ongkir
                    </button>
                </li>
            </ul>

            <div class="tab-content bg-white text-dark rounded-4 shadow-lg p-4 p-md-4">
                {{-- TAB 1: LACAK PAKET --}}
                <div class="tab-pane fade {{ $activeTab === 'track' ? 'show active' : '' }}" id="tab-track" role="tabpanel">
                    <form action="{{ route('tracker.index') }}" method="GET">
                        <input type="hidden" name="tab" value="track">
                        <div class="input-group input-group-lg shadow-sm border rounded-3 overflow-hidden">
                            <span class="input-group-text bg-white border-0 text-navy"><i class="bi bi-upc-scan fs-4"></i></span>
                            <input type="text" name="resi" value="{{ $resi }}" class="form-control border-0 fs-5" placeholder="Masukkan Nomor Resi (contoh: TRK-20261210-0037)" required>
                            <button type="submit" class="btn btn-emerald px-4 fw-bold">
                                <i class="bi bi-search me-1"></i>Lacak Resi
                            </button>
                        </div>
                    </form>

                    @if($sampleShipments->isNotEmpty())
                        <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
                            <span class="small text-muted fw-semibold"><i class="bi bi-tags me-1"></i>Coba Resi Demo:</span>
                            @foreach($sampleShipments as $sample)
                                <a href="{{ route('tracker.index', ['resi' => $sample->tracking_number, 'tab' => 'track']) }}" class="badge bg-light text-navy border text-decoration-none py-2 px-2">
                                    {{ $sample->tracking_number }} <span class="text-muted">({{ $sample->service_code }} • {{ $sample->current_status }})</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- TAB 2: CEK ESTIMASI ONGKIR --}}
                <div class="tab-pane fade {{ $activeTab === 'tarif' ? 'show active' : '' }}" id="tab-tarif" role="tabpanel">
                    <form id="compareRatesForm" action="{{ route('tracker.index') }}" method="GET">
                        <input type="hidden" name="tab" value="tarif">
                        <input type="hidden" name="calc_submit" value="1">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kota Asal</label>
                                <input type="text" name="origin_city" id="cmp_origin" value="{{ request('origin_city', 'Pringsewu') }}" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kota Tujuan</label>
                                <input type="text" name="destination_city" id="cmp_destination" value="{{ request('destination_city', 'Jakarta Selatan') }}" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Estimasi Jarak (km)</label>
                                <input type="number" step="1" min="1" name="distance_km" id="cmp_distance" value="{{ request('distance_km', 280) }}" class="form-control" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Berat Aktual (kg)</label>
                                <input type="number" step="0.1" min="0.1" name="weight_kg" id="cmp_weight" value="{{ request('weight_kg', 2.5) }}" class="form-control" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Panjang (cm)</label>
                                <input type="number" step="1" min="1" name="length_cm" id="cmp_length" value="{{ request('length_cm', 40) }}" class="form-control" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Lebar (cm)</label>
                                <input type="number" step="1" min="1" name="width_cm" id="cmp_width" value="{{ request('width_cm', 30) }}" class="form-control" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Tinggi (cm)</label>
                                <input type="number" step="1" min="1" name="height_cm" id="cmp_height" value="{{ request('height_cm', 25) }}" class="form-control" required>
                            </div>
                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" name="is_fragile" id="cmp_fragile" {{ request()->boolean('is_fragile') ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="cmp_fragile">Barang Pecah Belah / Fragile (+Proteksi)</label>
                                </div>
                                <button type="submit" class="btn btn-navy fw-semibold px-4">
                                    <i class="bi bi-lightning-charge me-1"></i>Bandingkan Tarif Layanan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container my-5">
    {{-- HASIL TAB 2: PERBANDINGAN TARIF POLYMORPHIC --}}
    <div id="compareResultSection" class="{{ $rateComparison ? '' : 'd-none' }} mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="fw-bold text-navy mb-0"><i class="bi bi-grid-3x3-gap-fill me-2 text-emerald"></i>Perbandingan Tarif Pengiriman</h4>
                <small class="text-muted" id="cmpSummaryText">
                    @if($rateComparison)
                        Rute {{ $rateComparison['origin_city'] }} → {{ $rateComparison['destination_city'] }} ({{ $rateComparison['distance_km'] }} km) •
                        Berat Aktual: {{ $rateComparison['actual_weight_kg'] }} kg vs Volumetrik: {{ $rateComparison['volumetric_weight_kg'] }} kg →
                        <strong>Berat Tertagih: {{ $rateComparison['chargeable_weight_kg'] }} kg</strong>
                    @endif
                </small>
            </div>
            <span class="badge bg-light text-navy border px-3 py-2">Rumus Volumetrik: (P × L × T) / 6000</span>
        </div>

        <div class="row g-3" id="cmpCardsContainer">
            @if($rateComparison)
                @foreach($rateComparison['services'] as $svc)
                    <div class="col-md-4">
                        <div class="card rate-card p-4 h-100 {{ $svc['service_type'] === 'express' ? 'border-success border-2' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge {{ $svc['service_type'] === 'express' ? 'bg-danger' : ($svc['service_type'] === 'kargo' ? 'bg-primary' : 'bg-success') }} fs-6 px-3">
                                    {{ $svc['service_code'] }}
                                </span>
                                <span class="small text-muted"><i class="bi bi-clock me-1"></i>{{ $svc['sla_label'] }}</span>
                            </div>
                            <h5 class="fw-bold text-navy mb-1">{{ $svc['title'] }}</h5>
                            <div class="fs-3 fw-bold text-emerald my-2">Rp {{ number_format($svc['total_cost'], 0, ',', '.') }}</div>
                            <div class="small text-muted">
                                Estimasi tiba: <strong>{{ $svc['estimated_days'] }} hari</strong> (Batas SLA: {{ $svc['max_sla_days'] }} hari)
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- HASIL TAB 1: TRACK & TRACE --}}
    @if($notFound)
        <div class="card p-5 text-center border-danger">
            <i class="bi bi-search text-danger display-4 mb-3"></i>
            <h4 class="fw-bold">Nomor Resi "{{ $resi }}" Tidak Ditemukan</h4>
            <p class="text-muted mb-0">Pastikan penulisan nomor resi sudah benar (contoh: TRK-20261210-0037).</p>
        </div>
    @elseif($trackingResult)
        @php
            $shipment = $trackingResult['shipment'];
            $sla = $trackingResult['sla_risk'];
            $steps = $trackingResult['steps'];
            $currentIndex = $trackingResult['current_step_index'];
            $hasFragile = $shipment->packages->contains(fn ($p) => (bool) $p->is_fragile);
        @endphp

        <div class="card p-4 p-md-5 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-4 border-bottom mb-4">
                <div>
                    <div class="text-muted small mb-1">Nomor Resi Pengiriman</div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h2 class="fw-bold text-navy mb-0">{{ $shipment->tracking_number }}</h2>
                        <span class="badge bg-dark fs-6">{{ $shipment->service_code }}</span>
                        @include('partials.status_badge', ['status' => $shipment->current_status])
                        @include('partials.sla_badge', ['slaRisk' => $sla])
                    </div>
                </div>
                <div class="text-md-end">
                    <div class="small text-muted">Rute Perjalanan</div>
                    <div class="fw-bold fs-5 text-navy">{{ $shipment->origin_city }} <i class="bi bi-arrow-right text-emerald mx-1"></i> {{ $shipment->destination_city }}</div>
                    <div class="small text-muted">Estimasi {{ $shipment->estimated_days }} hari • Berat Tertagih {{ $shipment->chargeable_weight }} kg</div>
                </div>
            </div>

            @if($sla['is_delayed'])
                <div class="alert alert-danger d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                    <div>
                        <strong>Peringatan Smart SLA &amp; Delay Risk Detector:</strong>
                        <div>{{ $sla['message'] }}</div>
                    </div>
                </div>
            @elseif($sla['risk_level'] === 'warning')
                <div class="alert alert-warning d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-clock-history fs-3"></i>
                    <div><strong>Info Smart SLA:</strong> {{ $sla['message'] }}</div>
                </div>
            @endif

            {{-- Horizontal Progress Stepper --}}
            @if($shipment->current_status === 'Returned')
                <div class="alert alert-danger mb-4">
                    <i class="bi bi-arrow-return-left me-2"></i>Paket berstatus <strong>Returned</strong> (Dikembalikan ke pengirim).
                </div>
            @else
                <div class="mb-4">
                    <div class="progress mb-3" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: {{ $trackingResult['progress_percent'] }}%;"></div>
                    </div>
                    <div class="stepper-horizontal">
                        @php
                            $stepIcons = [
                                'Pending' => 'bi-receipt',
                                'Picked Up' => 'bi-box-seam',
                                'In Transit' => 'bi-truck',
                                'Out for Delivery' => 'bi-bicycle',
                                'Delivered' => 'bi-house-check-fill',
                            ];
                        @endphp
                        @foreach($steps as $idx => $stepName)
                            @php
                                $stateClass = $idx < $currentIndex ? 'completed' : ($idx === $currentIndex ? 'active' : '');
                            @endphp
                            <div class="stepper-step {{ $stateClass }}">
                                <div class="stepper-icon">
                                    <i class="bi {{ $stepIcons[$stepName] ?? 'bi-circle' }}"></i>
                                </div>
                                <div class="small fw-semibold {{ $stateClass !== '' ? 'text-navy' : 'text-muted' }}">{{ $stepName }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($trackingResult['route_map'])
                <div class="card p-3 p-md-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="fw-bold text-navy mb-0"><i class="bi bi-map-fill me-2 text-emerald"></i>Peta Rute Pengiriman</h5>
                        <div class="d-flex flex-wrap gap-3 small text-muted">
                            <span><i class="bi bi-circle-fill text-success me-1"></i>Asal</span>
                            <span><i class="bi bi-circle-fill text-info me-1"></i>Hub terlewati</span>
                            <span><i class="bi bi-circle-fill text-warning me-1"></i>Posisi paket</span>
                            <span><i class="bi bi-circle-fill text-danger me-1"></i>Tujuan</span>
                        </div>
                    </div>
                    <div id="routeMap" role="application" aria-label="Peta interaktif rute pengiriman"></div>
                </div>
            @endif

            <div class="row g-4 mt-2">
                {{-- Vertical Timeline (Newest First) --}}
                <div class="col-lg-7">
                    <h5 class="fw-bold text-navy mb-4"><i class="bi bi-signpost-split-fill me-2 text-emerald"></i>Timeline Perjalanan Paket</h5>
                    <div class="timeline-vertical">
                        @forelse($shipment->trackingLogs as $log)
                            @php
                                $logIcon = match ($log->status) {
                                    'Pending' => 'bi-receipt',
                                    'Picked Up' => 'bi-box-seam-fill',
                                    'In Transit' => 'bi-truck',
                                    'Out for Delivery' => 'bi-send-fill',
                                    'Delivered' => 'bi-check-lg',
                                    'Returned' => 'bi-arrow-return-left',
                                    default => 'bi-geo-alt-fill',
                                };
                            @endphp
                            <div class="timeline-item {{ $loop->first ? 'is-latest' : '' }}">
                                <div class="timeline-dot">
                                    <i class="bi {{ $logIcon }}"></i>
                                </div>
                                <div class="p-3 rounded-3 border {{ $loop->first ? 'bg-success bg-opacity-10 border-success' : 'bg-light' }}">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                                        <span class="fw-bold text-navy">{{ $log->status }} — {{ $log->location }}</span>
                                        <span class="small text-muted">{{ $log->scanned_at->format('d M Y, H:i') }} WIB</span>
                                    </div>
                                    <p class="mb-1 small text-secondary">{{ $log->notes }}</p>
                                    @if($log->courier)
                                        <div class="small text-navy"><i class="bi bi-person-badge me-1"></i>Kurir: {{ $log->courier->name }} ({{ $log->courier->courier_code }})</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted">Belum ada checkpoint pelacakan.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Detail Ringkas Paket --}}
                <div class="col-lg-5">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-card-checklist me-2 text-emerald"></i>Informasi Pengiriman</h5>
                    <div class="bg-light p-3 rounded-3 border small mb-3">
                        <div class="mb-1"><strong>Pengirim:</strong> {{ $shipment->sender->name }} ({{ $shipment->origin_city }})</div>
                        <div class="mb-1"><strong>Penerima:</strong> {{ $shipment->receiver_name }} ({{ $shipment->receiver_phone }})</div>
                        <div class="mb-1"><strong>Alamat Tujuan:</strong> {{ $shipment->receiver_address }}</div>
                        <div class="mb-1"><strong>Berat Aktual / Volumetrik:</strong> {{ $shipment->total_weight }} kg / {{ $shipment->volumetric_weight }} kg</div>
                        <div><strong>Total Ongkos Kirim:</strong> <span class="fw-bold text-emerald">Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}</span></div>
                    </div>

                    @if($hasFragile)
                        <div class="alert alert-warning py-2 px-3 small fw-semibold mb-3">
                            <i class="bi bi-exclamation-diamond-fill me-1"></i>FRAGILE — Paket mengandung barang pecah belah
                        </div>
                    @endif

                    <ul class="list-group mb-3">
                        @foreach($shipment->packages as $pkg)
                            <li class="list-group-item d-flex justify-content-between align-items-center small">
                                <div>
                                    <div class="fw-semibold">{{ $pkg->item_name }}</div>
                                    <span class="text-muted">{{ $pkg->category }} • {{ $pkg->length_cm }}×{{ $pkg->width_cm }}×{{ $pkg->height_cm }} cm</span>
                                </div>
                                <span class="badge bg-navy">{{ $pkg->weight_kg }} kg</span>
                            </li>
                        @endforeach
                    </ul>

                    @if($shipment->incidents->isNotEmpty())
                        <h6 class="fw-bold text-danger"><i class="bi bi-exclamation-circle me-1"></i>Kendala Tercatat</h6>
                        @foreach($shipment->incidents as $incident)
                            <div class="alert alert-warning py-2 px-3 small mb-2">
                                <strong>{{ $incident->issue_type }}</strong> ({{ strtoupper($incident->resolved_status) }})
                                <div>{{ $incident->description }}</div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    @elseif(!$rateComparison)
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <i class="bi bi-diagram-3 fs-2 text-emerald mb-2"></i>
                    <h5 class="fw-bold text-navy">Layanan Polymorphic</h5>
                    <p class="text-muted small mb-0">Implementasi <code>RegularShipment</code>, <code>ExpressShipment</code>, dan <code>CargoShipment</code> turunan <code>abstract class Shipment</code>.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <i class="bi bi-rulers fs-2 text-emerald mb-2"></i>
                    <h5 class="fw-bold text-navy">Berat Aktual vs Volumetrik</h5>
                    <p class="text-muted small mb-0">Kalkulasi berat tertagih otomatis menggunakan rumus standar ekspedisi <code>(P × L × T) / 6000</code>.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 h-100">
                    <i class="bi bi-shield-exclamation fs-2 text-danger mb-2"></i>
                    <h5 class="fw-bold text-navy">Smart SLA &amp; Delay Risk</h5>
                    <p class="text-muted small mb-0">Deteksi otomatis keterlambatan pengiriman berdasarkan batas SLA masing-masing layanan.</p>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection

@push('scripts')
@if($trackingResult && $trackingResult['route_map'])
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const routeMapData = @json($trackingResult['route_map']);
const routeMap = L.map('routeMap', { scrollWheelZoom: false });
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
}).addTo(routeMap);

function routeLatLng(coordinates) {
    return [coordinates.lat, coordinates.lng];
}

function routeIcon(markerClass, size) {
    return L.divIcon({
        className: 'route-map-icon',
        html: `<span class="route-marker ${markerClass}"></span>`,
        iconSize: [size, size],
        iconAnchor: [size / 2, size / 2]
    });
}

function addRouteMarker(coordinates, label, markerClass, size) {
    const popup = document.createElement('span');
    popup.textContent = label;
    return L.marker(routeLatLng(coordinates), { icon: routeIcon(markerClass, size) })
        .addTo(routeMap)
        .bindPopup(popup);
}

const routeLine = routeMapData.polyline.map(routeLatLng);
L.polyline(routeLine, { color: '#0f766e', weight: 4, opacity: 0.8 }).addTo(routeMap);
addRouteMarker(routeMapData.origin.coordinates, `Kota Asal: ${routeMapData.origin.name}`, 'route-marker-origin', 18);

routeMapData.checkpoints.forEach(checkpoint => {
    if (!checkpoint.coordinates) return;
    const markerClass = checkpoint.visited ? 'route-marker-visited' : 'route-marker-planned';
    const label = `${checkpoint.location} — ${checkpoint.visited ? 'sudah dilewati' : 'rute transit'}`;
    addRouteMarker(checkpoint.coordinates, label, markerClass, 16);
});

addRouteMarker(routeMapData.destination.coordinates, `Kota Tujuan: ${routeMapData.destination.name}`, 'route-marker-destination', 18);
if (routeMapData.current.coordinates) {
    addRouteMarker(routeMapData.current.coordinates, `Posisi paket: ${routeMapData.current.name}`, 'route-marker-current', 22);
}

routeMap.fitBounds(routeLine, { padding: [24, 24], maxZoom: 8 });
setTimeout(() => routeMap.invalidateSize(), 0);
</script>
@endif
<script>
document.getElementById('compareRatesForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const payload = {
        origin_city: document.getElementById('cmp_origin').value,
        destination_city: document.getElementById('cmp_destination').value,
        distance_km: document.getElementById('cmp_distance').value,
        weight_kg: document.getElementById('cmp_weight').value,
        length_cm: document.getElementById('cmp_length').value,
        width_cm: document.getElementById('cmp_width').value,
        height_cm: document.getElementById('cmp_height').value,
        is_fragile: document.getElementById('cmp_fragile').checked ? 1 : 0,
        declared_value: 1000000
    };

    const res = await fetch('{{ route('tracker.compare') }}', {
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
        alert(json.message || 'Gagal menghitung perbandingan ongkir.');
        return;
    }

    const d = json.data;
    document.getElementById('cmpSummaryText').innerHTML =
        `Rute <strong>${d.origin_city} → ${d.destination_city}</strong> (${d.distance_km} km) • ` +
        `Aktual: ${d.actual_weight_kg} kg vs Volumetrik: ${d.volumetric_weight_kg} kg → ` +
        `<strong>Berat Tertagih: ${d.chargeable_weight_kg} kg</strong>`;

    const badgeMap = { express: 'bg-danger', kargo: 'bg-primary', reguler: 'bg-success' };
    const cardsHtml = d.services.map(svc => `
        <div class="col-md-4">
            <div class="card rate-card p-4 h-100 ${svc.service_type === 'express' ? 'border-success border-2' : ''}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge ${badgeMap[svc.service_type] || 'bg-secondary'} fs-6 px-3">${svc.service_code}</span>
                    <span class="small text-muted"><i class="bi bi-clock me-1"></i>${svc.sla_label}</span>
                </div>
                <h5 class="fw-bold text-navy mb-1">${svc.title}</h5>
                <div class="fs-3 fw-bold text-emerald my-2">Rp ${Number(svc.total_cost).toLocaleString('id-ID')}</div>
                <div class="small text-muted">
                    Estimasi tiba: <strong>${svc.estimated_days} hari</strong> (Batas SLA: ${svc.max_sla_days} hari)
                </div>
            </div>
        </div>
    `).join('');

    document.getElementById('cmpCardsContainer').innerHTML = cardsHtml;
    const section = document.getElementById('compareResultSection');
    section.classList.remove('d-none');
    section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});
</script>
@endpush
