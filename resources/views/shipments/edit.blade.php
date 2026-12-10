@extends('layouts.app')

@section('title', 'Edit Pengiriman — SwiftTrack')
@section('page-title', 'Edit Data Pengiriman: ' . $shipment->tracking_number)

@section('content')
<div class="card p-4 col-lg-8">
    <form method="POST" action="{{ route('shipments.update', $shipment) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nama Penerima</label>
                <input type="text" name="receiver_name" value="{{ old('receiver_name', $shipment->receiver_name) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">No. HP Penerima</label>
                <input type="text" name="receiver_phone" value="{{ old('receiver_phone', $shipment->receiver_phone) }}" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Alamat Penerima</label>
                <textarea name="receiver_address" rows="2" class="form-control" required>{{ old('receiver_address', $shipment->receiver_address) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kota Asal</label>
                <input type="text" name="origin_city" value="{{ old('origin_city', $shipment->origin_city) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kota Tujuan</label>
                <input type="text" name="destination_city" value="{{ old('destination_city', $shipment->destination_city) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Layanan</label>
                <select name="service_type" class="form-select" required>
                    <option value="reguler" {{ $shipment->service_type === 'reguler' ? 'selected' : '' }}>Reguler</option>
                    <option value="express" {{ $shipment->service_type === 'express' ? 'selected' : '' }}>Express</option>
                    <option value="kargo" {{ $shipment->service_type === 'kargo' ? 'selected' : '' }}>Kargo</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Jarak (km)</label>
                <input type="number" step="1" min="1" name="distance_km" value="{{ old('distance_km', $shipment->distance_km) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kurir</label>
                <select name="courier_id" class="form-select">
                    <option value="">-- Belum Ditugaskan --</option>
                    @foreach($couriers as $c)
                        <option value="{{ $c->id }}" {{ $shipment->courier_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald fw-semibold">Simpan & Hitung Ulang Tarif</button>
        </div>
    </form>
</div>
@endsection
