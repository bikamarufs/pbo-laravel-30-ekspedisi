<?php

namespace App\Http\Controllers;

use App\Models\DeliveryIncident;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryIncidentController extends Controller
{
    public function index(Request $request): View
    {
        $query = DeliveryIncident::with('shipment');

        if ($status = $request->string('resolved_status')->toString()) {
            $query->where('resolved_status', $status);
        }

        $incidents = $query->latest()->paginate(10)->withQueryString();
        return view('incidents.index', compact('incidents'));
    }

    public function create(): View
    {
        $shipments = Shipment::latest()->get();
        return view('incidents.create', compact('shipments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'issue_type' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
            'resolved_status' => ['required', 'in:open,investigating,resolved'],
        ]);

        DeliveryIncident::create($validated);

        return redirect()->route('incidents.index')->with('success', 'Laporan kendala pengiriman berhasil dicatat.');
    }

    public function edit(DeliveryIncident $incident): View
    {
        return view('incidents.edit', compact('incident'));
    }

    public function update(Request $request, DeliveryIncident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'issue_type' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
            'resolved_status' => ['required', 'in:open,investigating,resolved'],
        ]);

        $incident->update($validated);

        return redirect()->route('incidents.index')->with('success', 'Status kendala pengiriman berhasil diperbarui.');
    }

    public function destroy(DeliveryIncident $incident): RedirectResponse
    {
        $incident->delete();
        return redirect()->route('incidents.index')->with('success', 'Data kendala berhasil dihapus.');
    }
}
