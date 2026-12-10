@extends('layouts.app')

@section('title', 'Scan Checkpoint — SwiftTrack')
@section('page-title', 'Tambah Log / Update Status Pelacakan')

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('tracking-logs.store') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold">Pengiriman (Resi)</label>
            <select name="shipment_id" class="form-select" required>
                @foreach($shipments as $s)
                    <option value="{{ $s->id }}">{{ $s->tracking_number }} ({{ $s->current_status }}) — {{ $s->destination_city }}</option>
                @endforeach
            </select>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status Baru</label>
                <select name="status" class="form-select" required>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kurir</label>
                <select name="courier_id" class="form-select">
                    <option value="">-- Opsional --</option>
                    @foreach($couriers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->courier_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Lokasi Checkpoint</label>
                <input type="text" name="location" value="{{ old('location') }}" class="form-control" placeholder="Contoh: Gudang Sortir Bekasi" required>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Catatan</label>
                <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('tracking-logs.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Simpan Log Pelacakan</button>
        </div>
    </form>
</div>
@endsection
