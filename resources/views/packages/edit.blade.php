@extends('layouts.app')

@section('title', 'Edit Paket — SwiftTrack')
@section('page-title', 'Edit Detail Paket')

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('packages.update', $package) }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label small fw-semibold">Nomor Resi</label>
            <input type="text" class="form-control" value="{{ $package->shipment->tracking_number }}" disabled>
        </div>
        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Nama Barang</label>
                <input type="text" name="item_name" value="{{ old('item_name', $package->item_name) }}" class="form-control" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Kategori</label>
                <input type="text" name="category" value="{{ old('category', $package->category) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Berat (kg)</label>
                <input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg', $package->weight_kg) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Panjang (cm)</label>
                <input type="number" step="1" min="1" name="length_cm" value="{{ old('length_cm', $package->length_cm) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Lebar (cm)</label>
                <input type="number" step="1" min="1" name="width_cm" value="{{ old('width_cm', $package->width_cm) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tinggi (cm)</label>
                <input type="number" step="1" min="1" name="height_cm" value="{{ old('height_cm', $package->height_cm) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nilai Barang (Rp)</label>
                <input type="number" step="1000" min="0" name="declared_value" value="{{ old('declared_value', $package->declared_value) }}" class="form-control">
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" name="is_fragile" id="isFragile" {{ $package->is_fragile ? 'checked' : '' }}>
                    <label class="form-check-label" for="isFragile">Barang Pecah Belah</label>
                </div>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('packages.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Update Paket</button>
        </div>
    </form>
</div>
@endsection
