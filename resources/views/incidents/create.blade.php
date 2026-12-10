@extends('layouts.app')

@section('title', 'Catat Kendala — SwiftTrack')
@section('page-title', 'Catat Kendala Pengiriman')

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('incidents.store') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold">Pengiriman (Resi)</label>
            <select name="shipment_id" class="form-select" required>
                @foreach($shipments as $s)
                    <option value="{{ $s->id }}">{{ $s->tracking_number }} — {{ $s->origin_city }} → {{ $s->destination_city }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Jenis Kendala</label>
            <input type="text" name="issue_type" value="{{ old('issue_type') }}" class="form-control" placeholder="Contoh: Alamat Tidak Ditemukan / Cuaca Buruk" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Deskripsi</label>
            <textarea name="description" rows="3" class="form-control" required>{{ old('description') }}</textarea>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">Status Penanganan</label>
            <select name="resolved_status" class="form-select" required>
                <option value="open">Open</option>
                <option value="investigating">Investigating</option>
                <option value="resolved">Resolved</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('incidents.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Simpan Kendala</button>
        </div>
    </form>
</div>
@endsection
