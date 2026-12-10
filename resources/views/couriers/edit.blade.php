@extends('layouts.app')

@section('title', 'Edit Kurir — SwiftTrack')
@section('page-title', 'Edit Kurir: ' . $courier->courier_code)

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('couriers.update', $courier) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kode Kurir</label>
                <input type="text" name="courier_code" value="{{ old('courier_code', $courier->courier_code) }}" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Nama Kurir</label>
                <input type="text" name="name" value="{{ old('name', $courier->name) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">No. HP</label>
                <input type="text" name="phone" value="{{ old('phone', $courier->phone) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Jenis Kendaraan</label>
                <input type="text" name="vehicle_type" value="{{ old('vehicle_type', $courier->vehicle_type) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Plat Nomor</label>
                <input type="text" name="license_plate" value="{{ old('license_plate', $courier->license_plate) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select" required>
                    <option value="available" {{ $courier->status === 'available' ? 'selected' : '' }}>Available</option>
                    <option value="on_delivery" {{ $courier->status === 'on_delivery' ? 'selected' : '' }}>On Delivery</option>
                    <option value="off" {{ $courier->status === 'off' ? 'selected' : '' }}>Off</option>
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('couriers.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Update Kurir</button>
        </div>
    </form>
</div>
@endsection
