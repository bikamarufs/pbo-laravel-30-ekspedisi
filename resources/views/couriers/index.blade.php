@extends('layouts.app')

@section('title', 'Manajemen Kurir — SwiftTrack')
@section('page-title', 'Manajemen Kurir')

@section('content')
<div class="card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama / Kode / Plat...">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="available" {{ request('status') === 'available' ? 'selected' : '' }}>Available</option>
                <option value="on_delivery" {{ request('status') === 'on_delivery' ? 'selected' : '' }}>On Delivery</option>
                <option value="off" {{ request('status') === 'off' ? 'selected' : '' }}>Off</option>
            </select>
            <button type="submit" class="btn btn-navy btn-sm">Filter</button>
        </form>
        <a href="{{ route('couriers.create') }}" class="btn btn-emerald btn-sm fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Tambah Kurir
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Kurir</th>
                    <th>Kendaraan</th>
                    <th>Plat Nomor</th>
                    <th>Status</th>
                    <th>Total Tugas</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($couriers as $courier)
                    <tr>
                        <td class="fw-bold text-navy">{{ $courier->courier_code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $courier->name }}</div>
                            <small class="text-muted">{{ $courier->phone ?? '-' }}</small>
                        </td>
                        <td>{{ $courier->vehicle_type }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $courier->license_plate }}</span></td>
                        <td>
                            @if($courier->status === 'available')
                                <span class="badge bg-success">Available</span>
                            @elseif($courier->status === 'on_delivery')
                                <span class="badge bg-warning text-dark">On Delivery</span>
                            @else
                                <span class="badge bg-secondary">Off</span>
                            @endif
                        </td>
                        <td>{{ $courier->shipments_count }} kiriman</td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('couriers.edit', $courier) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('couriers.destroy', $courier) }}" onsubmit="return confirm('Hapus kurir {{ $courier->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data kurir.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $couriers->links('pagination::bootstrap-5') }}
</div>
@endsection
