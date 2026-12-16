@extends('layouts.app')

@section('title', 'Dashboard Admin — SwiftTrack')
@section('page-title', 'Dashboard Operasional Admin')

@section('content')
<div class="d-flex justify-content-end mb-3">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-danger">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar
        </button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-primary">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0 flex-grow-1">
                    <div class="text-muted small text-truncate">Total Pengiriman</div>
                    <div class="fs-4 fw-bold text-navy mb-0">{{ $analytics['total_shipments'] }}</div>
                </div>
                <span class="rounded-3 bg-primary bg-opacity-10 p-2 p-md-3 text-primary flex-shrink-0"><i class="bi bi-box-seam fs-5"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-warning">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0 flex-grow-1">
                    <div class="text-muted small text-truncate">Dalam Perjalanan</div>
                    <div class="fs-4 fw-bold text-navy mb-0">{{ $analytics['in_transit_count'] }}</div>
                </div>
                <span class="rounded-3 bg-warning bg-opacity-10 p-2 p-md-3 text-warning flex-shrink-0"><i class="bi bi-truck fs-5"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-info">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0 flex-grow-1">
                    <div class="text-muted small text-truncate">Kurir Aktif</div>
                    <div class="fs-4 fw-bold text-navy mb-0">{{ $analytics['active_couriers'] }} / {{ $analytics['total_couriers'] }}</div>
                </div>
                <span class="rounded-3 bg-info bg-opacity-10 p-2 p-md-3 text-info flex-shrink-0"><i class="bi bi-person-badge fs-5"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0 flex-grow-1">
                    <div class="text-muted small text-truncate">Total Pendapatan Ongkir</div>
                    <div class="fs-5 fw-bold text-emerald mb-0 text-nowrap">Rp {{ number_format($analytics['total_revenue'], 0, ',', '.') }}</div>
                </div>
                <span class="rounded-3 bg-success bg-opacity-10 p-2 p-md-3 text-success flex-shrink-0"><i class="bi bi-cash-stack fs-5"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-bar-chart-fill me-2 text-emerald"></i>Rekap Status Pengiriman</h5>
            <canvas id="statusChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-shield-exclamation me-2 text-danger"></i>Smart SLA & Delay Risk Detector</h5>
                <span class="badge bg-danger">{{ $analytics['delayed_shipments']->count() }} Terlambat</span>
            </div>

            @if($analytics['delayed_shipments']->isEmpty() && $analytics['warning_shipments']->isEmpty())
                <div class="alert alert-success mb-0">
                    <i class="bi bi-check-circle-fill me-2"></i>Seluruh pengiriman saat ini berada dalam batas SLA yang aman.
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($analytics['delayed_shipments'] as $item)
                        <a href="{{ route('shipments.show', $item) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-danger">{{ $item->tracking_number }} ({{ strtoupper($item->service_type) }})</div>
                                <small class="text-muted">{{ $item->origin_city }} → {{ $item->destination_city }} • {{ $item->sla_risk['message'] }}</small>
                            </div>
                            <span class="badge bg-danger">Delay Risk</span>
                        </a>
                    @endforeach
                    @foreach($analytics['warning_shipments'] as $item)
                        <a href="{{ route('shipments.show', $item) }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-warning">{{ $item->tracking_number }} ({{ strtoupper($item->service_type) }})</div>
                                <small class="text-muted">{{ $item->origin_city }} → {{ $item->destination_city }} • {{ $item->sla_risk['message'] }}</small>
                            </div>
                            <span class="badge bg-warning text-dark">Warning</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-navy mb-0">Pengiriman Terbaru</h5>
        <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Resi</th>
                    <th>Pengirim</th>
                    <th>Rute</th>
                    <th>Layanan</th>
                    <th>Status</th>
                    <th>SLA Monitor</th>
                    <th>Ongkir</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analytics['recent_shipments'] as $shipment)
                    <tr>
                        <td><a href="{{ route('shipments.show', $shipment) }}" class="fw-bold text-navy text-decoration-none">{{ $shipment->tracking_number }}</a></td>
                        <td>{{ $shipment->sender->name }}</td>
                        <td>{{ $shipment->origin_city }} → {{ $shipment->destination_city }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $shipment->service_type }}</span></td>
                        <td>@include('partials.status_badge', ['status' => $shipment->current_status])</td>
                        <td>@include('partials.sla_badge', ['slaRisk' => $shipment->sla_risk])</td>
                        <td>Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const statusData = @json($analytics['status_counts']);
new Chart(document.getElementById('statusChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(statusData),
        datasets: [{
            label: 'Jumlah Pengiriman',
            data: Object.values(statusData),
            backgroundColor: ['#64748B', '#0EA5E9', '#2563EB', '#F59E0B', '#10B981', '#EF4444'],
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>
@endpush
