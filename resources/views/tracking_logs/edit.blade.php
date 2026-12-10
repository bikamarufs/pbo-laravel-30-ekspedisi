@extends('layouts.app')

@section('title', 'Edit Log Pelacakan — SwiftTrack')
@section('page-title', 'Edit Catatan Log Pelacakan')

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('tracking-logs.update', $trackingLog) }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label small fw-semibold">Nomor Resi & Status</label>
            <input type="text" class="form-control" value="{{ $trackingLog->shipment->tracking_number }} ({{ $trackingLog->status }})" disabled>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Kurir</label>
            <select name="courier_id" class="form-select">
                <option value="">-- Tidak Ada --</option>
                @foreach($couriers as $c)
                    <option value="{{ $c->id }}" {{ $trackingLog->courier_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Lokasi</label>
            <input type="text" name="location" value="{{ old('location', $trackingLog->location) }}" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Catatan</label>
            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $trackingLog->notes) }}</textarea>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tracking-logs.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Update Log</button>
        </div>
    </form>
</div>
@endsection
