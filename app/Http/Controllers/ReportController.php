<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $reportData = $this->buildReportData($request);
        return view('reports.index', $reportData);
    }

    public function print(Request $request): View
    {
        $reportData = $this->buildReportData($request);
        return view('reports.print', $reportData);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $startDate = $request->string('start_date')->toString() ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->string('end_date')->toString() ?: now()->format('Y-m-d');
        $serviceType = $request->string('service_type')->toString();

        $query = Shipment::with(['sender', 'courier'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($serviceType !== '') {
            $query->where('service_type', $serviceType);
        }

        $shipments = $query->latest()->get();

        $byService = $shipments->groupBy('service_type')->map(function ($group, $type) {
            return [
                'service_type' => strtoupper($type),
                'count' => $group->count(),
                'total_weight' => round($group->sum('chargeable_weight'), 2),
                'total_revenue' => round($group->sum('shipping_cost'), 2),
                'delivered' => $group->where('current_status', 'Delivered')->count(),
            ];
        });

        return [
            'shipments' => $shipments,
            'byService' => $byService,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'serviceType' => $serviceType,
            'totalRevenue' => round($shipments->sum('shipping_cost'), 2),
            'totalWeight' => round($shipments->sum('chargeable_weight'), 2),
            'delayedCount' => $shipments->filter(fn (Shipment $s) => $s->sla_risk['is_delayed'])->count(),
        ];
    }
}
