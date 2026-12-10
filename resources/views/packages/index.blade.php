@extends('layouts.app')

@section('title', 'Manajemen Detail Paket — SwiftTrack')
@section('page-title', 'Manajemen Detail Paket')

@section('content')
<div class="card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari barang / resi...">
            <button type="submit" class="btn btn-navy btn-sm">Cari</button>
        </form>
        <a href="{{ route('packages.create') }}" class="btn btn-emerald btn-sm fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Tambah Paket
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Resi</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Berat Aktual</th>
                    <th>Volumetrik</th>
                    <th>Fragile</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($packages as $package)
                    @php $domainPkg = $package->toDomainObject(); @endphp
                    <tr>
                        <td><a href="{{ route('shipments.show', $package->shipment) }}" class="fw-bold text-navy text-decoration-none">{{ $package->shipment->tracking_number }}</a></td>
                        <td class="fw-semibold">{{ $package->item_name }}</td>
                        <td>{{ $package->category }}</td>
                        <td>{{ $package->weight_kg }} kg</td>
                        <td>{{ $domainPkg->calculateVolumetricWeight() }} kg</td>
                        <td>
                            @if($package->is_fragile)
                                <span class="badge bg-warning text-dark">Fragile</span>
                            @else
                                <span class="text-muted">Normal</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('packages.edit', $package) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('packages.destroy', $package) }}" onsubmit="return confirm('Hapus paket ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data paket.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $packages->links('pagination::bootstrap-5') }}
</div>
@endsection
