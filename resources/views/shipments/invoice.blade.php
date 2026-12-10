<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice['tracking_number'] }} — SwiftTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-light p-4">
<div class="container bg-white p-5 rounded shadow-sm" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <h2 class="fw-bold mb-0" style="color:#0F2942;">SwiftTrack Logistics</h2>
            <small class="text-muted">Final Invoice Receipt (PBO Final Class)</small>
        </div>
        <div class="text-end">
            <div class="fw-bold fs-5">{{ $invoice['tracking_number'] }}</div>
            <small class="text-muted">Diterbitkan: {{ $invoice['issued_at'] }}</small>
        </div>
    </div>

    <div class="row mb-4 small">
        <div class="col-6">
            <div class="text-muted">Pengirim</div>
            <div class="fw-bold">{{ $shipment->sender->name }}</div>
            <div>{{ $shipment->origin_city }}</div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted">Penerima</div>
            <div class="fw-bold">{{ $shipment->receiver_name }}</div>
            <div>{{ $shipment->receiver_address }} ({{ $shipment->destination_city }})</div>
        </div>
    </div>

    <table class="table table-bordered small mb-4">
        <thead class="table-light">
            <tr>
                <th>Item Paket</th>
                <th>Kategori</th>
                <th>Berat Aktual</th>
                <th>Dimensi</th>
                <th>Fragile</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shipment->packages as $pkg)
                <tr>
                    <td>{{ $pkg->item_name }}</td>
                    <td>{{ $pkg->category }}</td>
                    <td>{{ $pkg->weight_kg }} kg</td>
                    <td>{{ $pkg->length_cm }}×{{ $pkg->width_cm }}×{{ $pkg->height_cm }} cm</td>
                    <td>{{ $pkg->is_fragile ? 'Ya' : 'Tidak' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="row justify-content-end">
        <div class="col-md-5">
            <table class="table table-sm">
                <tr>
                    <th>Layanan</th>
                    <td class="text-end text-uppercase">{{ $invoice['service_type'] }}</td>
                </tr>
                <tr>
                    <th>Berat Tertagih</th>
                    <td class="text-end">{{ $invoice['chargeable_weight'] }} kg</td>
                </tr>
                <tr>
                    <th>Subtotal Ongkir</th>
                    <td class="text-end">Rp {{ number_format($invoice['subtotal'], 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th>PPN ({{ $invoice['tax_rate_percent'] }}%)</th>
                    <td class="text-end">Rp {{ number_format($invoice['tax_amount'], 0, ',', '.') }}</td>
                </tr>
                <tr class="table-success fw-bold">
                    <th>Grand Total</th>
                    <td class="text-end">Rp {{ number_format($invoice['grand_total'], 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="no-print mt-4 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary">Cetak Invoice</button>
        <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>
</body>
</html>
