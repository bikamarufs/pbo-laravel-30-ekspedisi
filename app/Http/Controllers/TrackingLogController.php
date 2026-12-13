<?php

namespace App\Http\Controllers;

use App\Domain\Shipment as DomainShipment;
use App\Exceptions\InvalidShipmentStatusException;
use App\Models\Courier;
use App\Models\Shipment as ShipmentModel;
use App\Models\TrackingLog;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingLogController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        $query = TrackingLog::with(['shipment', 'courier']);

        if ($search = trim($request->string('search')->toString())) {
            $query->where(function ($q) use ($search): void {
                $q->where('location', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('tracking_number', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $logs = $query->orderByDesc('scanned_at')->orderByDesc('id')->paginate(12)->withQueryString();
        $statuses = DomainShipment::STATUS_FLOW;

        return view('tracking_logs.index', compact('logs', 'statuses'));
    }

    public function create(): View
    {
        $shipments = ShipmentModel::latest()->get();
        $couriers = Courier::orderBy('name')->get();
        $statuses = DomainShipment::STATUS_FLOW;

        return view('tracking_logs.create', compact('shipments', 'couriers', 'statuses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'courier_id' => ['nullable', 'exists:couriers,id'],
            'location' => ['required', 'string', 'max:150'],
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shipment = ShipmentModel::findOrFail($validated['shipment_id']);

        try {
            $this->trackingService->updateShipmentStatus(
                shipment: $shipment,
                nextStatus: $validated['status'],
                location: $validated['location'],
                notes: $validated['notes'] ?? null,
                courierId: !empty($validated['courier_id']) ? (int) $validated['courier_id'] : null
            );

            return redirect()->route('tracking-logs.index')->with('success', 'Log pelacakan baru berhasil dicatat.');
        } catch (InvalidShipmentStatusException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit(TrackingLog $trackingLog): View
    {
        $couriers = Courier::orderBy('name')->get();
        return view('tracking_logs.edit', compact('trackingLog', 'couriers'));
    }

    public function update(Request $request, TrackingLog $trackingLog): RedirectResponse
    {
        $validated = $request->validate([
            'courier_id' => ['nullable', 'exists:couriers,id'],
            'location' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $trackingLog->update($validated);

        return redirect()->route('tracking-logs.index')->with('success', 'Catatan log pelacakan berhasil diperbarui.');
    }

    public function destroy(TrackingLog $trackingLog): RedirectResponse
    {
        $trackingLog->delete();
        return redirect()->route('tracking-logs.index')->with('success', 'Log pelacakan berhasil dihapus.');
    }
}
