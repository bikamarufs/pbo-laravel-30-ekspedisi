<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Resi Thermal {{ $shipment->tracking_number }} — SwiftTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #E2E8F0;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .waybill-sticker {
            width: 420px;
            max-width: 100%;
            margin: 1.5rem auto;
            background: #fff;
            border: 2px solid #0F2942;
            padding: 16px;
            color: #0F172A;
        }
        .service-box {
            border: 3px solid #0F2942;
            font-weight: 900;
            font-size: 2rem;
            line-height: 1;
            padding: 8px 14px;
            letter-spacing: 2px;
        }
        .fragile-banner {
            background: #DC2626;
            color: #fff;
            font-weight: 800;
            text-align: center;
            padding: 6px 10px;
            letter-spacing: 1px;
            border: 2px dashed #7F1D1D;
        }
        @media print {
            body {
                background: #fff;
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .waybill-sticker {
                margin: 0;
                width: 100mm;
                border: 2px solid #000;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
@php
    $hasFragile = $shipment->packages->contains(fn ($p) => (bool) $p->is_fragile);
    $resiHash = hash('sha256', $shipment->tracking_number);
    $bars = [];
    for ($i = 0; $i < 42; $i++) {
        $val = hexdec($resiHash[$i % strlen($resiHash)]);
        $bars[] = ($val % 3) + 1;
    }
@endphp

<div class="no-print text-center pt-3 d-flex justify-content-center gap-2">
    <button onclick="window.print()" class="btn btn-primary btn-sm px-4">Cetak Label Thermal</button>
    <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Detail</a>
</div>

<div class="waybill-sticker shadow">
    {{-- Header Logo & Service Code --}}
    <div class="d-flex justify-content-between align-items-center border-bottom border-2 border-dark pb-2 mb-2">
        <div>
            <div class="fw-bold fs-4 lh-1" style="color:#0F2942;">SwiftTrack</div>
            <small class="text-muted" style="font-size:0.7rem;">EXPRESS &amp; LOGISTICS</small>
        </div>
        <div class="service-box">{{ $shipment->service_code }}</div>
    </div>

    {{-- Barcode Visual Nomor Resi --}}
    <div class="text-center border-bottom border-dark pb-2 mb-2">
        <svg viewBox="0 0 240 46" width="100%" height="52" aria-label="Barcode {{ $shipment->tracking_number }}">
            @php $x = 6; @endphp
            @foreach($bars as $idx => $w)
                @if($idx % 2 === 0)
                    <rect x="{{ $x }}" y="2" width="{{ $w * 1.4 }}" height="38" fill="#000"/>
                @endif
                @php $x += ($w * 1.8) + 1.5; @endphp
            @endforeach
        </svg>
        <div class="fw-bold fs-5 tracking-wide" style="letter-spacing: 2px;">{{ $shipment->tracking_number }}</div>
    </div>

    {{-- Peringatan Fragile --}}
    @if($hasFragile)
        <div class="fragile-banner mb-2">
            FRAGILE - JANGAN DIBANTING
        </div>
    @endif

    {{-- Rute Utama --}}
    <div class="d-flex justify-content-between align-items-center bg-light border border-dark px-2 py-1 mb-2 fw-bold">
        <span>ASAL: {{ strtoupper($shipment->origin_city) }}</span>
        <span>→</span>
        <span>TUJUAN: {{ strtoupper($shipment->destination_city) }}</span>
    </div>

    {{-- Pengirim & Penerima --}}
    <div class="border border-dark p-2 mb-2 small">
        <div class="border-bottom pb-1 mb-1">
            <div class="text-uppercase fw-bold" style="font-size:0.7rem;">Pengirim (Shipper):</div>
            <div class="fw-semibold">{{ $shipment->sender->name }} ({{ $shipment->sender->phone ?? '-' }})</div>
            <div class="text-muted">{{ $shipment->origin_city }}</div>
        </div>
        <div>
            <div class="text-uppercase fw-bold" style="font-size:0.7rem;">Penerima (Consignee):</div>
            <div class="fw-bold fs-6">{{ $shipment->receiver_name }} — {{ $shipment->receiver_phone }}</div>
            <div>{{ $shipment->receiver_address }}</div>
        </div>
    </div>

    {{-- Rincian Berat, Ongkir & QR Mini --}}
    <div class="row g-2 align-items-center small">
        <div class="col-8">
            <table class="table table-sm table-bordered border-dark mb-0" style="font-size:0.78rem;">
                <tr>
                    <th>Layanan</th>
                    <td class="text-uppercase fw-semibold">{{ $shipment->service_type }} ({{ $shipment->estimated_days }} hr)</td>
                </tr>
                <tr>
                    <th>Berat / Koli</th>
                    <td>{{ $shipment->chargeable_weight }} kg ({{ $shipment->packages->count() }} item)</td>
                </tr>
                <tr>
                    <th>Total Ongkir</th>
                    <td class="fw-bold">Rp {{ number_format($shipment->shipping_cost, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>
        <div class="col-4 text-center">
            {{-- Deterministic mini QR matrix --}}
            <svg viewBox="0 0 70 70" width="66" height="66" class="border border-dark p-1">
                @for($r = 0; $r < 7; $r++)
                    @for($c = 0; $c < 7; $c++)
                        @php
                            $bit = hexdec($resiHash[($r * 7 + $c) % strlen($resiHash)]) % 2 === 0;
                        @endphp
                        @if($bit)
                            <rect x="{{ $c * 10 }}" y="{{ $r * 10 }}" width="9" height="9" fill="#0F2942"/>
                        @endif
                    @endfor
                @endfor
            </svg>
            <div style="font-size:0.65rem;" class="text-muted mt-1">{{ $shipment->created_at->format('d/m/Y') }}</div>
        </div>
    </div>
</div>
</body>
</html>
