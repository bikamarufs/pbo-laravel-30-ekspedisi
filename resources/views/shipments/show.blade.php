@extends('layouts.app')

@section('title', 'Detail Resi ' . $shipment->tracking_number)
@section('page-title', 'Detail Pengiriman: ' . $shipment->tracking_number)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('tracker.index', ['resi' => $shipment->tracking_number]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-box-arrow-up-right me-1"></i>Tracker Publik
        </a>
        <a href="{{ route('shipments.print', $shipment) }}" target="_blank" class="btn btn-sm btn-navy">
            <i class="bi bi-upc-scan me-1"></i>Cetak Resi
        </a>
        <a href="{{ route('shipments.invoice', $shipment) }}" target="_blank" class="btn btn-sm btn-emerald">
            <i class="bi bi-printer me-1"></i>Cetak Invoice Resmi
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h4 class="fw-bold text-navy mb-1">{{ $shipment->tracking_number }}</h4>
                    <div class="d-flex flex-wrap gap-2">
                        @include('partials.status_badge', ['status' => $shipment->current_status])
                        <span class="badge bg-light text-dark border text-uppercase">{{ $shipment->service_type }}</span>
                        @include('partials.sla_badge', ['slaRisk' => $shipment->sla_risk])
                    </div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Total Ongkos Kirim</div>
                    <div class="fs-4 fw-bold text-emerald">Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="progress mb-3" style="height: 10px;">
                <div class="progress-bar bg-success" style="width: {{ $shipment->progress_percent }}%;"></div>
            </div>

            <div class="row g-3 small bg-light p-3 rounded border">
                <div class="col-md-6">
                    <div><strong>Pengirim:</strong> {{ $shipment->sender->name }} ({{ $shipment->sender->phone ?? '-' }})</div>
                    <div><strong>Kota Asal:</strong> {{ $shipment->origin_city }}</div>
                    <div><strong>Kurir Bertugas:</strong> {{ $shipment->courier ? $shipment->courier->name . ' (' . $shipment->courier->courier_code . ')' : 'Belum ditugaskan' }}</div>
                </div>
                <div class="col-md-6">
                    <div><strong>Penerima:</strong> {{ $shipment->receiver_name }} ({{ $shipment->receiver_phone }})</div>
                    <div><strong>Kota Tujuan:</strong> {{ $shipment->destination_city }}</div>
                    <div><strong>Alamat:</strong> {{ $shipment->receiver_address }}</div>
                </div>
                <div class="col-12 border-top pt-2 mt-2 d-flex flex-wrap gap-4">
                    <span><strong>Berat Aktual:</strong> {{ $shipment->total_weight }} kg</span>
                    <span><strong>Berat Volumetrik:</strong> {{ $shipment->volumetric_weight }} kg</span>
                    <span><strong>Berat Tertagih:</strong> {{ $shipment->chargeable_weight }} kg</span>
                    <span><strong>Jarak:</strong> {{ $shipment->distance_km }} km</span>
                    <span><strong>Estimasi SLA:</strong> {{ $shipment->estimated_days }} hari</span>
                </div>
            </div>
        </div>

        <div class="card p-4 mb-4">
            <h5 class="fw-bold text-navy mb-3">Daftar Paket dalam Pengiriman</h5>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Barang</th>
                            <th>Kategori</th>
                            <th>Dimensi (P×L×T)</th>
                            <th>Berat Aktual</th>
                            <th>Volumetrik</th>
                            <th>Fragile</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($shipment->packages as $pkg)
                            @php $domainPkg = $pkg->toDomainObject(); @endphp
                            <tr>
                                <td class="fw-semibold">{{ $pkg->item_name }}</td>
                                <td>{{ $pkg->category }}</td>
                                <td>{{ $pkg->length_cm }}×{{ $pkg->width_cm }}×{{ $pkg->height_cm }} cm</td>
                                <td>{{ $pkg->weight_kg }} kg</td>
                                <td>{{ $domainPkg->calculateVolumetricWeight() }} kg</td>
                                <td>
                                    @if($pkg->is_fragile)
                                        <span class="badge bg-warning text-dark">Ya</span>
                                    @else
                                        <span class="text-muted">Tidak</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-4">
            <h5 class="fw-bold text-navy mb-3">Riwayat Pelacakan (Tracking Logs)</h5>
            <div class="list-group">
                @foreach($shipment->trackingLogs as $log)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $log->status }} — {{ $log->location }}</strong>
                            <small class="text-muted">{{ $log->scanned_at->format('d M Y H:i') }}</small>
                        </div>
                        <div class="small text-muted">{{ $log->notes }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if(auth()->user()->isAdmin())
            <div class="card p-4 mb-4">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-arrow-repeat me-2 text-emerald"></i>Update Status Pelacakan</h5>
                @if(!in_array($shipment->current_status, ['Delivered', 'Returned'], true))
                    <form method="POST" action="{{ route('shipments.auto-transit', $shipment) }}" class="mb-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-success w-100 fw-semibold">
                            <i class="bi bi-signpost-split me-1"></i>Lanjut Checkpoint Berikutnya (Auto-Transit)
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('shipments.update-status', $shipment) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status Baru</label>
                        <select name="status" class="form-select" required>
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" {{ $shipment->current_status === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Catatan: Paket berstatus Delivered/Returned akan memicu <code>InvalidShipmentStatusException</code> jika diubah mundur.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Lokasi Checkpoint</label>
                        <input type="text" name="location" class="form-control" placeholder="Contoh: Hub Jakarta Selatan" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kurir</label>
                        <select name="courier_id" class="form-select">
                            <option value="">-- Gunakan Kurir Saat Ini --</option>
                            @foreach($couriers as $c)
                                <option value="{{ $c->id }}" {{ $shipment->courier_id === $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->courier_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Keterangan scan checkpoint"></textarea>
                    </div>
                    <button type="submit" class="btn btn-navy w-100 fw-semibold">Simpan Status</button>
                </form>
            </div>
        @endif

        <div class="card p-4">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Kendala Pengiriman</h5>
            @forelse($shipment->incidents as $incident)
                <div class="alert alert-warning small">
                    <strong>{{ $incident->issue_type }}</strong>
                    <span class="badge bg-dark float-end">{{ $incident->resolved_status }}</span>
                    <div class="mt-1">{{ $incident->description }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">Tidak ada laporan kendala untuk pengiriman ini.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
