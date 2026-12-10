<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengiriman SwiftTrack ({{ $startDate }} s/d {{ $endDate }})</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="p-4 bg-white">
<div class="container">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
        <div>
            <h3 class="fw-bold mb-0" style="color:#0F2942;">SwiftTrack — Laporan Rekapitulasi Pengiriman</h3>
            <small class="text-muted">Periode: {{ $startDate }} s/d {{ $endDate }} | Layanan: {{ $serviceType ? strtoupper($serviceType) : 'Semua' }}</small>
        </div>
        <div class="no-print d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <div class="row g-3 mb-4 text-center">
        <div class="col-3 border p-2">
            <div class="small text-muted">Total Pengiriman</div>
            <div class="fw-bold fs-5">{{ $shipments->count() }}</div>
        </div>
        <div class="col-3 border p-2">
            <div class="small text-muted">Total Berat</div>
            <div class="fw-bold fs-5">{{ $totalWeight }} kg</div>
        </div>
        <div class="col-3 border p-2">
            <div class="small text-muted">Total Pendapatan</div>
            <div class="fw-bold fs-5">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="col-3 border p-2">
            <div class="small text-muted">Delay SLA</div>
            <div class="fw-bold fs-5">{{ $delayedCount }}</div>
        </div>
    </div>

    <h6 class="fw-bold">Rekap per Layanan</h6>
    <table class="table table-sm table-bordered mb-4">
        <thead class="table-light">
            <tr>
                <th>Layanan</th>
                <th>Jumlah</th>
                <th>Total Berat</th>
                <th>Terkirim</th>
                <th>Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($byService as $row)
                <tr>
                    <td>{{ $row['service_type'] }}</td>
                    <td>{{ $row['count'] }}</td>
                    <td>{{ $row['total_weight'] }} kg</td>
                    <td>{{ $row['delivered'] }}</td>
                    <td>Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h6 class="fw-bold">Detail Pengiriman</h6>
    <table class="table table-sm table-bordered">
        <thead class="table-light">
            <tr>
                <th>No. Resi</th>
                <th>Tanggal</th>
                <th>Pengirim</th>
                <th>Penerima</th>
                <th>Rute</th>
                <th>Layanan</th>
                <th>Status</th>
                <th>Ongkir</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shipments as $s)
                <tr>
                    <td>{{ $s->tracking_number }}</td>
                    <td>{{ $s->created_at->format('d/m/Y') }}</td>
                    <td>{{ $s->sender->name }}</td>
                    <td>{{ $s->receiver_name }}</td>
                    <td>{{ $s->origin_city }} → {{ $s->destination_city }}</td>
                    <td class="text-uppercase">{{ $s->service_type }}</td>
                    <td>{{ $s->current_status }}</td>
                    <td>Rp {{ number_format($s->shipping_cost, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-4 small text-muted text-end">
        Dicetak pada {{ now()->format('d M Y H:i') }} — SwiftTrack PBO-A UMPRI
    </div>
</div>
</body>
</html>
