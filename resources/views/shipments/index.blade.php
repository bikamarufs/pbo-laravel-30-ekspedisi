@extends('layouts.app')

@section('title', 'Daftar Pengiriman — SwiftTrack')
@section('page-title', 'Manajemen Pengiriman & Resi')

@section('content')
<div class="card p-4 mb-4">
    <form method="GET" action="{{ route('shipments.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Cari Resi / Penerima</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="TRK-... / Nama">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Kota Tujuan</label>
            <input type="text" name="destination_city" value="{{ request('destination_city') }}" class="form-control form-control-sm" placeholder="Contoh: Jakarta">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Layanan</label>
            <select name="service_type" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="express" {{ request('service_type') === 'express' ? 'selected' : '' }}>Express</option>
                <option value="reguler" {{ request('service_type') === 'reguler' ? 'selected' : '' }}>Reguler</option>
                <option value="kargo" {{ request('service_type') === 'kargo' ? 'selected' : '' }}>Kargo</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-navy btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-navy mb-0">Data Pengiriman</h5>
        <a href="{{ route('shipments.create') }}" class="btn btn-emerald btn-sm fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Buat Pengiriman
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle table-sm mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-nowrap">Nomor Resi</th>
                    <th>Rute</th>
                    <th>Penerima</th>
                    <th class="text-nowrap">Layanan</th>
                    <th class="text-nowrap">Berat</th>
                    <th class="text-nowrap">Ongkir</th>
                    <th class="text-nowrap">Status</th>
                    <th class="text-nowrap">SLA Monitor</th>
                    <th class="text-end text-nowrap" style="min-width: 145px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shipments as $shipment)
                    <tr>
                        <td class="text-nowrap">
                            <a href="{{ route('shipments.show', $shipment) }}" class="fw-bold text-navy text-decoration-none">
                                {{ $shipment->tracking_number }}
                            </a>
                        </td>
                        <td class="small">{{ $shipment->origin_city }} → {{ $shipment->destination_city }}</td>
                        <td class="small">
                            <div class="fw-semibold">{{ $shipment->receiver_name }}</div>
                            <span class="text-muted">{{ $shipment->receiver_phone }}</span>
                        </td>
                        <td class="text-nowrap"><span class="badge bg-light text-dark border text-uppercase">{{ $shipment->service_code }}</span></td>
                        <td class="small text-nowrap">{{ $shipment->chargeable_weight }} kg</td>
                        <td class="small fw-semibold text-nowrap">Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}</td>
                        <td class="text-nowrap">@include('partials.status_badge', ['status' => $shipment->current_status])</td>
                        <td class="text-nowrap">@include('partials.sla_badge', ['slaRisk' => $shipment->sla_risk])</td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-sm btn-outline-primary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('shipments.print', $shipment) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Cetak Resi">
                                    <i class="bi bi-upc-scan"></i>
                                </a>
                                <a href="{{ route('shipments.invoice', $shipment) }}" target="_blank" class="btn btn-sm btn-outline-success" title="Invoice">
                                    <i class="bi bi-receipt"></i>
                                </a>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('shipments.edit', $shipment) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Hapus pengiriman {{ $shipment->tracking_number }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Tidak ada data pengiriman sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $shipments->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
