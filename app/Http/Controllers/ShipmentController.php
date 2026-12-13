<?php

namespace App\Http\Controllers;

use App\Domain\Shipment as DomainShipment;
use App\Domain\RoutePlanner;
use App\Exceptions\InvalidShipmentStatusException;
use App\Models\Courier;
use App\Models\Shipment as ShipmentModel;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = ShipmentModel::with(['sender', 'courier', 'packages']);

        if (!$user->isAdmin()) {
            $query->where('sender_id', $user->id);
        }

        if ($search = trim($request->string('search')->toString())) {
            $query->where(function ($q) use ($search): void {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('destination_city', 'like', "%{$search}%")
                    ->orWhere('origin_city', 'like', "%{$search}%")
                    ->orWhere('receiver_name', 'like', "%{$search}%");
            });
        }

        if ($destination = trim($request->string('destination_city')->toString())) {
            $query->where('destination_city', 'like', "%{$destination}%");
        }

        if ($serviceType = $request->string('service_type')->toString()) {
            $query->where('service_type', $serviceType);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('current_status', $status);
        }

        $shipments = $query->latest()->paginate(10)->withQueryString();
        $statuses = DomainShipment::STATUS_FLOW;

        return view('shipments.index', compact('shipments', 'statuses'));
    }

    public function create(Request $request): View
    {
        $couriers = $request->user()->isAdmin() ? Courier::orderBy('name')->get() : collect();
        $routePlanner = new RoutePlanner();
        $cities = RoutePlanner::getSupportedCities();
        $cityCoordinates = [];
        foreach ($cities as $city) {
            $cityCoordinates[$city] = $routePlanner->getCoordinates($city);
        }
        $fallbackDistance = RoutePlanner::DEFAULT_DISTANCE_KM;

        return view('shipments.create', compact('couriers', 'cities', 'cityCoordinates', 'fallbackDistance'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'receiver_name' => ['required', 'string', 'max:120'],
            'receiver_phone' => ['required', 'string', 'max:25'],
            'receiver_address' => ['required', 'string', 'max:500'],
            'origin_city' => ['required', 'string', 'max:100'],
            'destination_city' => ['required', 'string', 'max:100'],
            'service_type' => ['required', 'in:reguler,express,kargo'],
            'distance_km' => ['required', 'numeric', 'min:0'],
            'courier_id' => ['nullable', 'exists:couriers,id'],
            'packages' => ['required', 'array', 'min:1'],
            'packages.*.item_name' => ['required', 'string', 'max:150'],
            'packages.*.category' => ['required', 'string', 'max:80'],
            'packages.*.weight_kg' => ['required', 'numeric'],
            'packages.*.length_cm' => ['required', 'numeric', 'min:1'],
            'packages.*.width_cm' => ['required', 'numeric', 'min:1'],
            'packages.*.height_cm' => ['required', 'numeric', 'min:1'],
            'packages.*.is_fragile' => ['nullable', 'boolean'],
            'packages.*.declared_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $shipment = $this->trackingService->createShipment(
                $request->user(),
                $validated,
                $validated['packages']
            );

            return redirect()
                ->route('shipments.show', $shipment)
                ->with('success', "Pengiriman berhasil dibuat dengan nomor resi {$shipment->tracking_number}.");
        } catch (InvalidShipmentStatusException|Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, ShipmentModel $shipment): View
    {
        $this->authorizeAccess($request, $shipment);

        $shipment->load(['sender', 'courier', 'packages', 'trackingLogs.courier', 'incidents']);
        $couriers = Courier::orderBy('name')->get();
        $statuses = DomainShipment::STATUS_FLOW;

        return view('shipments.show', compact('shipment', 'couriers', 'statuses'));
    }

    public function edit(Request $request, ShipmentModel $shipment): View
    {
        $this->authorizeAdmin($request);
        $couriers = Courier::orderBy('name')->get();
        return view('shipments.edit', compact('shipment', 'couriers'));
    }

    public function update(Request $request, ShipmentModel $shipment): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'receiver_name' => ['required', 'string', 'max:120'],
            'receiver_phone' => ['required', 'string', 'max:25'],
            'receiver_address' => ['required', 'string', 'max:500'],
            'origin_city' => ['required', 'string', 'max:100'],
            'destination_city' => ['required', 'string', 'max:100'],
            'service_type' => ['required', 'in:reguler,express,kargo'],
            'distance_km' => ['required', 'numeric', 'min:1'],
            'courier_id' => ['nullable', 'exists:couriers,id'],
        ]);

        $shipment->update($validated);
        $this->trackingService->recalculateShipmentTotals($shipment);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Data pengiriman dan kalkulasi ongkir berhasil diperbarui.');
    }

    public function updateStatus(Request $request, ShipmentModel $shipment): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'location' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'courier_id' => ['nullable', 'exists:couriers,id'],
        ]);

        try {
            $this->trackingService->updateShipmentStatus(
                shipment: $shipment,
                nextStatus: $validated['status'],
                location: $validated['location'],
                notes: $validated['notes'] ?? null,
                courierId: !empty($validated['courier_id']) ? (int) $validated['courier_id'] : null
            );

            return redirect()
                ->route('shipments.show', $shipment)
                ->with('success', "Status pengiriman berhasil diperbarui menjadi {$validated['status']}.");
        } catch (InvalidShipmentStatusException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function advanceAutoTransit(Request $request, ShipmentModel $shipment): RedirectResponse
    {
        $this->authorizeAdmin($request);

        try {
            $log = $this->trackingService->advanceShipmentRoute($shipment);

            return redirect()
                ->route('shipments.show', $shipment)
                ->with('success', "Auto-transit mencatat {$log->status} — {$log->location}.");
        } catch (InvalidShipmentStatusException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, ShipmentModel $shipment): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $resi = $shipment->tracking_number;
        $shipment->delete();

        return redirect()
            ->route('shipments.index')
            ->with('success', "Pengiriman {$resi} berhasil dihapus.");
    }

    public function invoice(Request $request, ShipmentModel $shipment): View
    {
        $this->authorizeAccess($request, $shipment);
        $shipment->load(['sender', 'courier', 'packages']);
        $invoice = $this->trackingService->generateFinalInvoice($shipment);

        return view('shipments.invoice', compact('shipment', 'invoice'));
    }

    public function printWaybill(Request $request, ShipmentModel $shipment): View
    {
        $this->authorizeAccess($request, $shipment);
        $shipment->load(['sender', 'courier', 'packages']);

        return view('shipments.print', compact('shipment'));
    }

    private function authorizeAccess(Request $request, ShipmentModel $shipment): void
    {
        $user = $request->user();
        if (!$user->isAdmin() && $shipment->sender_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses pengiriman ini.');
        }
    }

    private function authorizeAdmin(Request $request): void
    {
        if (!$request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat melakukan tindakan ini.');
        }
    }
}
