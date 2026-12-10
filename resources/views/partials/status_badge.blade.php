@php
    $badgeClass = match ($status) {
        'Pending' => 'bg-secondary',
        'Picked Up' => 'bg-info text-dark',
        'In Transit' => 'bg-primary',
        'Out for Delivery' => 'bg-warning text-dark',
        'Delivered' => 'bg-success',
        'Returned' => 'bg-danger',
        default => 'bg-dark',
    };
@endphp
<span class="badge {{ $badgeClass }} px-2 py-1">{{ $status }}</span>
