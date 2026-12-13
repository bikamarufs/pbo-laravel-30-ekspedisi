@extends('layouts.app')

@section('title', 'Dashboard Pengirim — SwiftTrack')
@section('page-title', 'Dashboard Pengirim')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-primary">
            <div class="text-muted small">Total Kiriman Saya</div>
            <div class="fs-3 fw-bold text-navy">{{ $analytics['total_shipments'] }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-warning">
            <div class="text-muted small">Sedang Diproses</div>
            <div class="fs-3 fw-bold text-navy">{{ $analytics['in_transit_count'] + $analytics['pending_count'] }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-success">
            <div class="text-muted small">Berhasil Terkirim</div>
            <div class="fs-3 fw-bold text-emerald">{{ $analytics['delivered_count'] }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-info">
            <div class="text-muted small text-truncate">Total Biaya Kirim</div>
            <div class="fs-5 fw-bold text-navy text-nowrap">Rp {{ number_format($analytics['total_revenue'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h5 class="fw-bold text-navy mb-2">Cek Resi Cepat</h5>
            <p class="text-muted small">Masukkan nomor resi untuk melihat timeline dan status SLA pengiriman.</p>
            <form action="{{ route('tracker.index') }}" method="GET" class="d-flex gap-2">
                <input type="text" name="resi" class="form-control" placeholder="TRK-YYYYMMDD-XXXX" required>
                <button type="submit" class="btn btn-navy px-4">Lacak</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h5 class="fw-bold text-navy mb-2">Kirim Barang Baru</h5>
                <p class="text-muted small">Buat pesanan pengiriman Express, Reguler, atau Kargo dengan perhitungan berat volumetrik otomatis.</p>
            </div>
            <div>
                <a href="{{ route('shipments.create') }}" class="btn btn-emerald fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i>Buat Pesanan Pengiriman
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-navy mb-0">Riwayat Pengiriman Saya</h5>
        <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-primary">Semua Kiriman</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor Resi</th>
                    <th>Penerima</th>
                    <th>Kota Tujuan</th>
                    <th>Layanan</th>
                    <th>Status</th>
                    <th>SLA Monitor</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analytics['recent_shipments'] as $shipment)
                    <tr>
                        <td class="fw-bold text-navy">{{ $shipment->tracking_number }}</td>
                        <td>{{ $shipment->receiver_name }}</td>
                        <td>{{ $shipment->destination_city }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $shipment->service_type }}</span></td>
                        <td>@include('partials.status_badge', ['status' => $shipment->current_status])</td>
                        <td>@include('partials.sla_badge', ['slaRisk' => $shipment->sla_risk])</td>
                        <td>
                            <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data pengiriman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
