<?php

namespace App\Http\Controllers;

use App\Domain\CourierAgent;
use App\Models\Courier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CourierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Courier::withCount('shipments');

        if ($search = trim($request->string('search')->toString())) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('courier_code', 'like', "%{$search}%")
                    ->orWhere('license_plate', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $couriers = $query->latest()->paginate(10)->withQueryString();

        return view('couriers.index', compact('couriers'));
    }

    public function create(): View
    {
        return view('couriers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'courier_code' => ['required', 'string', 'max:30', 'unique:couriers,courier_code'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'vehicle_type' => ['required', 'string', 'max:50'],
            'license_plate' => ['required', 'string', 'max:25'],
            'status' => ['required', 'in:available,on_delivery,off'],
        ]);

        try {
            $agent = new CourierAgent(
                courierCode: $validated['courier_code'],
                name: $validated['name'],
                vehicleType: $validated['vehicle_type'],
                licensePlate: $validated['license_plate'],
                status: $validated['status']
            );

            Courier::create([
                'courier_code' => $agent->getCourierCode(),
                'name' => $agent->getName(),
                'phone' => $validated['phone'] ?? null,
                'vehicle_type' => $agent->getVehicleType(),
                'license_plate' => $agent->getLicensePlate(),
                'status' => $agent->getStatus(),
            ]);

            return redirect()->route('couriers.index')->with('success', 'Kurir baru berhasil ditambahkan.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit(Courier $courier): View
    {
        return view('couriers.edit', compact('courier'));
    }

    public function update(Request $request, Courier $courier): RedirectResponse
    {
        $validated = $request->validate([
            'courier_code' => ['required', 'string', 'max:30', 'unique:couriers,courier_code,' . $courier->id],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'vehicle_type' => ['required', 'string', 'max:50'],
            'license_plate' => ['required', 'string', 'max:25'],
            'status' => ['required', 'in:available,on_delivery,off'],
        ]);

        try {
            $agent = new CourierAgent(
                courierCode: $validated['courier_code'],
                name: $validated['name'],
                vehicleType: $validated['vehicle_type'],
                licensePlate: $validated['license_plate'],
                status: $validated['status']
            );

            $courier->update([
                'courier_code' => $agent->getCourierCode(),
                'name' => $agent->getName(),
                'phone' => $validated['phone'] ?? null,
                'vehicle_type' => $agent->getVehicleType(),
                'license_plate' => $agent->getLicensePlate(),
                'status' => $agent->getStatus(),
            ]);

            return redirect()->route('couriers.index')->with('success', 'Data kurir berhasil diperbarui.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Courier $courier): RedirectResponse
    {
        $courier->delete();
        return redirect()->route('couriers.index')->with('success', 'Data kurir berhasil dihapus.');
    }
}
