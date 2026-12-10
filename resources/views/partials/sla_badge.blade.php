@php
    $risk = $slaRisk['risk_level'] ?? 'normal';
@endphp
@if($risk === 'high')
    <span class="badge bg-danger" title="{{ $slaRisk['message'] }}">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>SLA Delay Risk ({{ $slaRisk['elapsed_days'] }}/{{ $slaRisk['max_days'] }} hr)
    </span>
@elseif($risk === 'warning')
    <span class="badge bg-warning text-dark" title="{{ $slaRisk['message'] }}">
        <i class="bi bi-clock-history me-1"></i>Mendekati Batas SLA ({{ $slaRisk['elapsed_days'] }}/{{ $slaRisk['max_days'] }} hr)
    </span>
@elseif($risk === 'completed_late')
    <span class="badge bg-danger bg-opacity-75" title="{{ $slaRisk['message'] }}">
        <i class="bi bi-exclamation-circle me-1"></i>Tiba Terlambat ({{ $slaRisk['elapsed_days'] }} hr)
    </span>
@elseif($risk === 'on_time')
    <span class="badge bg-success" title="{{ $slaRisk['message'] }}">
        <i class="bi bi-check-circle me-1"></i>Tepat Waktu
    </span>
@else
    <span class="badge bg-success bg-opacity-75" title="{{ $slaRisk['message'] }}">
        <i class="bi bi-shield-check me-1"></i>SLA Aman
    </span>
@endif
