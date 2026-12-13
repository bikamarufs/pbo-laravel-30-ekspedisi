@extends('layouts.app')

@section('title', 'Log Pelacakan — SwiftTrack')
@section('page-title', 'Manajemen Log & Status Pelacakan')

@section('content')
<div class="card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Resi / Lokasi...">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-navy btn-sm">Filter</button>
        </form>
        <a href="{{ route('tracking-logs.create') }}" class="btn btn-emerald btn-sm fw-semibold">
            <i class="bi bi-qr-code-scan me-1"></i>Scan Checkpoint Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Waktu Scan</th>
                    <th>Nomor Resi</th>
                    <th>Status</th>
                    <th>Lokasi</th>
                    <th>Kurir</th>
                    <th>Catatan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-muted">{{ $log->scanned_at->format('d M Y H:i') }}</td>
                        <td><a href="{{ route('shipments.show', $log->shipment) }}" class="fw-bold text-navy text-decoration-none">{{ $log->shipment->tracking_number }}</a></td>
                        <td>@include('partials.status_badge', ['status' => $log->status])</td>
                        <td class="small fw-semibold">{{ $log->location }}</td>
                        <td class="small">{{ $log->courier ? $log->courier->name : '-' }}</td>
                        <td class="small text-muted">{{ $log->notes }}</td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('tracking-logs.edit', $log) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                @if(!in_array($log->shipment->current_status, ['Delivered', 'Returned'], true))
                                    <form method="POST" action="{{ route('shipments.auto-transit', $log->shipment) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success" title="Lanjut Checkpoint Berikutnya (Auto-Transit)" aria-label="Lanjut Checkpoint Berikutnya (Auto-Transit)">
                                            <i class="bi bi-signpost-split"></i>
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('tracking-logs.destroy', $log) }}" onsubmit="return confirm('Hapus log pelacakan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada log pelacakan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('pagination::bootstrap-5') }}
</div>
@endsection
