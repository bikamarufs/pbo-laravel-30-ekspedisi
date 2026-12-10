<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidShipmentStatusException;
use App\Models\Shipment;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PublicTrackerController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        $resi = $request->string('resi')->toString();
        $trackingResult = null;
        $notFound = false;

        if ($resi !== '') {
            $trackingResult = $this->trackingService->trackByResi($resi);
            $notFound = $trackingResult === null;
        }

        $sampleShipments = Shipment::select('tracking_number', 'origin_city', 'destination_city', 'service_type', 'current_status')
            ->latest()
            ->take(4)
            ->get();

        return view('public.tracker', compact('resi', 'trackingResult', 'notFound', 'sampleShipments'));
    }

    public function estimateRate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'weight_kg' => ['required', 'numeric', 'min:0.1'],
            'length_cm' => ['required', 'numeric', 'min:1'],
            'width_cm' => ['required', 'numeric', 'min:1'],
            'height_cm' => ['required', 'numeric', 'min:1'],
            'distance_km' => ['required', 'numeric', 'min:1'],
            'service_type' => ['required', 'in:reguler,express,kargo'],
            'is_fragile' => ['nullable', 'boolean'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $result = $this->trackingService->estimateShippingRate(
                weightKg: (float) $validated['weight_kg'],
                lengthCm: (float) $validated['length_cm'],
                widthCm: (float) $validated['width_cm'],
                heightCm: (float) $validated['height_cm'],
                distanceKm: (float) $validated['distance_km'],
                serviceType: $validated['service_type'],
                isFragile: (bool) ($validated['is_fragile'] ?? false),
                declaredValue: (float) ($validated['declared_value'] ?? 0)
            );

            return response()->json(['success' => true, 'data' => $result]);
        } catch (InvalidShipmentStatusException|Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
