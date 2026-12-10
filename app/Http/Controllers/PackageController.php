<?php

namespace App\Http\Controllers;

use App\Domain\PackageItem;
use App\Exceptions\InvalidShipmentStatusException;
use App\Models\Package;
use App\Models\Shipment;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PackageController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Package::with('shipment');

        if (!$user->isAdmin()) {
            $query->whereHas('shipment', fn ($q) => $q->where('sender_id', $user->id));
        }

        if ($search = trim($request->string('search')->toString())) {
            $query->where(function ($q) use ($search): void {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('tracking_number', 'like', "%{$search}%"));
            });
        }

        $packages = $query->latest()->paginate(12)->withQueryString();

        return view('packages.index', compact('packages'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $shipments = Shipment::when(!$user->isAdmin(), fn ($q) => $q->where('sender_id', $user->id))
            ->latest()
            ->get();

        return view('packages.create', compact('shipments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'weight_kg' => ['required', 'numeric'],
            'length_cm' => ['required', 'numeric', 'min:1'],
            'width_cm' => ['required', 'numeric', 'min:1'],
            'height_cm' => ['required', 'numeric', 'min:1'],
            'is_fragile' => ['nullable', 'boolean'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        if (!$request->user()->isAdmin() && $shipment->sender_id !== $request->user()->id) {
            abort(403);
        }

        try {
            // Validasi melalui Domain Class PackageItem (Materi 5 & 11)
            new PackageItem(
                itemName: $validated['item_name'],
                category: $validated['category'],
                weightKg: (float) $validated['weight_kg'],
                lengthCm: (float) $validated['length_cm'],
                widthCm: (float) $validated['width_cm'],
                heightCm: (float) $validated['height_cm'],
                isFragile: $request->boolean('is_fragile'),
                declaredValue: (float) ($validated['declared_value'] ?? 0)
            );

            Package::create([
                'shipment_id' => $shipment->id,
                'item_name' => $validated['item_name'],
                'category' => $validated['category'],
                'weight_kg' => $validated['weight_kg'],
                'length_cm' => $validated['length_cm'],
                'width_cm' => $validated['width_cm'],
                'height_cm' => $validated['height_cm'],
                'is_fragile' => $request->boolean('is_fragile'),
                'declared_value' => $validated['declared_value'] ?? 0,
            ]);

            $this->trackingService->recalculateShipmentTotals($shipment);

            return redirect()
                ->route('packages.index')
                ->with('success', 'Paket berhasil ditambahkan dan berat pengiriman diperbarui.');
        } catch (InvalidShipmentStatusException|Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit(Request $request, Package $package): View
    {
        if (!$request->user()->isAdmin() && $package->shipment->sender_id !== $request->user()->id) {
            abort(403);
        }

        $shipments = Shipment::when(!$request->user()->isAdmin(), fn ($q) => $q->where('sender_id', $request->user()->id))
            ->latest()
            ->get();

        return view('packages.edit', compact('package', 'shipments'));
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        if (!$request->user()->isAdmin() && $package->shipment->sender_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'weight_kg' => ['required', 'numeric'],
            'length_cm' => ['required', 'numeric', 'min:1'],
            'width_cm' => ['required', 'numeric', 'min:1'],
            'height_cm' => ['required', 'numeric', 'min:1'],
            'is_fragile' => ['nullable', 'boolean'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            new PackageItem(
                itemName: $validated['item_name'],
                category: $validated['category'],
                weightKg: (float) $validated['weight_kg'],
                lengthCm: (float) $validated['length_cm'],
                widthCm: (float) $validated['width_cm'],
                heightCm: (float) $validated['height_cm'],
                isFragile: $request->boolean('is_fragile'),
                declaredValue: (float) ($validated['declared_value'] ?? 0)
            );

            $package->update([
                'item_name' => $validated['item_name'],
                'category' => $validated['category'],
                'weight_kg' => $validated['weight_kg'],
                'length_cm' => $validated['length_cm'],
                'width_cm' => $validated['width_cm'],
                'height_cm' => $validated['height_cm'],
                'is_fragile' => $request->boolean('is_fragile'),
                'declared_value' => $validated['declared_value'] ?? 0,
            ]);

            $this->trackingService->recalculateShipmentTotals($package->shipment);

            return redirect()
                ->route('packages.index')
                ->with('success', 'Detail paket berhasil diperbarui.');
        } catch (InvalidShipmentStatusException|Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, Package $package): RedirectResponse
    {
        if (!$request->user()->isAdmin() && $package->shipment->sender_id !== $request->user()->id) {
            abort(403);
        }

        $shipment = $package->shipment;
        $package->delete();
        $this->trackingService->recalculateShipmentTotals($shipment);

        return redirect()
            ->route('packages.index')
            ->with('success', 'Paket berhasil dihapus.');
    }
}
