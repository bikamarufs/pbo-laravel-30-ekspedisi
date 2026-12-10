@extends('layouts.app')

@section('title', 'Kendala Pengiriman — SwiftTrack')
@section('page-title', 'Manajemen Kendala Pengiriman')

@section('content')
<div class="card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="d-flex gap-2">
            <select name="resolved_status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="open" {{ request('resolved_status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="investigating" {{ request('resolved_status') === 'investigating' ? 'selected' : '' }}>Investigating</option>
                <option value="resolved" {{ request('resolved_status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
            </select>
            <button type="submit" class="btn btn-navy btn-sm">Filter</button>
        </form>
        <a href="{{ route('incidents.create') }}" class="btn btn-emerald btn-sm fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Catat Kendala
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Resi</th>
                    <th>Jenis Kendala</th>
                    <th>Deskripsi</th>
                    <th>Status Penanganan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($incidents as $incident)
                    <tr>
                        <td><a href="{{ route('shipments.show', $incident->shipment) }}" class="fw-bold text-navy text-decoration-none">{{ $incident->shipment->tracking_number }}</a></td>
                        <td class="fw-semibold">{{ $incident->issue_type }}</td>
                        <td class="small text-muted">{{ $incident->description }}</td>
                        <td>
                            @if($incident->resolved_status === 'resolved')
                                <span class="badge bg-success">Resolved</span>
                            @elseif($incident->resolved_status === 'investigating')
                                <span class="badge bg-warning text-dark">Investigating</span>
                            @else
                                <span class="badge bg-danger">Open</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('incidents.edit', $incident) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('incidents.destroy', $incident) }}" onsubmit="return confirm('Hapus catatan kendala ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada laporan kendala pengiriman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $incidents->links('pagination::bootstrap-5') }}
</div>
@endsection
