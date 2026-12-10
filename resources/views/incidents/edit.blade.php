@extends('layouts.app')

@section('title', 'Update Kendala — SwiftTrack')
@section('page-title', 'Edit Kendala Pengiriman')

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('incidents.update', $incident) }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label small fw-semibold">Nomor Resi</label>
            <input type="text" class="form-control" value="{{ $incident->shipment->tracking_number }}" disabled>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Jenis Kendala</label>
            <input type="text" name="issue_type" value="{{ old('issue_type', $incident->issue_type) }}" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Deskripsi</label>
            <textarea name="description" rows="3" class="form-control" required>{{ old('description', $incident->description) }}</textarea>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">Status Penanganan</label>
            <select name="resolved_status" class="form-select" required>
                <option value="open" {{ $incident->resolved_status === 'open' ? 'selected' : '' }}>Open</option>
                <option value="investigating" {{ $incident->resolved_status === 'investigating' ? 'selected' : '' }}>Investigating</option>
                <option value="resolved" {{ $incident->resolved_status === 'resolved' ? 'selected' : '' }}>Resolved</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('incidents.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Update Kendala</button>
        </div>
    </form>
</div>
@endsection
