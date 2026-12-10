<?php

namespace App\Traits;

/**
 * Materi 10 PBO: Trait untuk pencatatan aktivitas objek domain.
 */
trait LogsActivity
{
    /** @var array<int, string> */
    protected array $activityLogs = [];

    public function logDomainActivity(string $action, string $detail = ''): void
    {
        $entry = sprintf('[%s] %s: %s', date('Y-m-d H:i:s'), $action, $detail);
        $this->activityLogs[] = $entry;
    }

    /**
     * @return array<int, string>
     */
    public function getDomainActivityLogs(): array
    {
        return $this->activityLogs;
    }
}
