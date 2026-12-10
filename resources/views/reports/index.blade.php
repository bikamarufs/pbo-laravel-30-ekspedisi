@extends('layouts.app')

@section('title', 'Laporan Pengiriman — SwiftTrack')
@section('page-title', 'Laporan & Rekapitulasi Pengiriman')

@section('content')
<div class="card p-4 mb-4">
    <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Akhir</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Jenis Layanan</label>
            <select name="service_type" class="form-select form-select-sm">
                <option value="">Semua Layanan</option>
                <option value="express" {{ $serviceType === 'express' ? 'selected' : '' }}>Express</option>
                <option value="reguler" {{ $serviceType === 'reguler' ? 'selected' : '' }}>Reguler</option>
                <option value="kargo" {{ $serviceType === 'kargo' ? 'selected' : '' }}>Kargo</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-navy btn-sm flex-grow-1">Tampilkan</button>
            <a href="{{ route('reports.print', ['start_date' => $startDate, 'end_date' => $endDate, 'service_type' => $serviceType]) }}" target="_blank" class="btn btn-emerald btn-sm">
                <i class="bi bi-printer me-1"></i>Print Ready
            </a>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3">
            <small class="text-muted">Total Pengiriman</small>
            <div class="fs-4 fw-bold text-navy">{{ $shipments->count() }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <small class="text-muted">Total Berat Tertagih</small>
            <div class="fs-4 fw-bold text-navy">{{ $totalWeight }} kg</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <small class="text-muted">Total Pendapatan Ongkir</small>
            <div class="fs-4 fw-bold text-emerald">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <small class="text-muted">Terdeteksi Delay SLA</small>
            <div class="fs-4 fw-bold text-danger">{{ $delayedCount }}</div>
        </div>
    </div>
</div>

<div class="card p-4 mb-4">
    <h5 class="fw-bold text-navy mb-3">Rekap per Jenis Layanan</h5>
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Layanan</th>
                    <th>Jumlah Resi</th>
                    <th>Total Berat (kg)</th>
                    <th>Terkirim (Delivered)</th>
                    <th>Total Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($byService as $row)
                    <tr>
                        <td class="fw-bold">{{ $row['service_type'] }}</td>
                        <td>{{ $row['count'] }}</td>
                        <td>{{ $row['total_weight'] }} kg</td>
                        <td>{{ $row['delivered'] }}</td>
                        <td class="fw-semibold text-emerald">Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">Tidak ada data pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card p-4">
    <h5 class="fw-bold text-navy mb-3">Rincian Transaksi Pengiriman</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Resi</th>
                    <th>Tanggal</th>
                    <th>Pengirim</th>
                    <th>Rute</th>
                    <th>Layanan</th>
                    <th>Berat</th>
                    <th>Status</th>
                    <th>Ongkir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shipments as $s)
                    <tr>
                        <td class="fw-bold text-navy">{{ $s->tracking_number }}</td>
                        <td class="small">{{ $s->created_at->format('d/m/Y') }}</td>
                        <td class="small">{{ $s->sender->name }}</td>
                        <td class="small">{{ $s->origin_city }} → {{ $s->destination_city }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $s->service_type }}</span></td>
                        <td class="small">{{ $s->chargeable_weight }} kg</td>
                        <td>@include('partials.status_badge', ['status' => $s->current_status])</td>
                        <td class="fw-semibold">Rp {{ number_format($s->shipping_cost, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Tidak ada pengiriman pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
