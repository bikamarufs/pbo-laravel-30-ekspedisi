@extends('layouts.app')

@section('title', 'Tambah Kurir — SwiftTrack')
@section('page-title', 'Tambah Data Kurir')

@section('content')
<div class="card p-4 col-lg-7">
    <form method="POST" action="{{ route('couriers.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kode Kurir</label>
                <input type="text" name="courier_code" value="{{ old('courier_code', 'KUR-004') }}" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Nama Kurir</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">No. HP</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Jenis Kendaraan</label>
                <input type="text" name="vehicle_type" value="{{ old('vehicle_type', 'Mobil Box') }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Plat Nomor</label>
                <input type="text" name="license_plate" value="{{ old('license_plate') }}" class="form-control" placeholder="BE 1234 XX" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select" required>
                    <option value="available">Available</option>
                    <option value="on_delivery">On Delivery</option>
                    <option value="off">Off</option>
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('couriers.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Simpan Kurir</button>
        </div>
    </form>
</div>
@endsection
