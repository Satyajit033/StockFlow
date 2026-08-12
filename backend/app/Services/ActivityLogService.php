<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /**
     * Log an important system action.
     *
     * @param string      $action      Short description of the action performed.
     * @param string      $module      The module/area where the action occurred (e.g. 'Product', 'Order').
     * @param int|null    $recordId    The ID of the affected record.
     * @param string|null $recordType  The model class or type name of the affected record.
     * @param string|null $description Additional context or details.
     * @param int|null    $userId      Override the authenticated user ID if needed.
     */
    public static function log(
        string $action,
        string $module,
        ?int $recordId = null,
        ?string $recordType = null,
        ?string $description = null,
        ?int $userId = null
    ): void {
        try {
            ActivityLog::create([
                'user_id'     => $userId ?? Auth::id(),
                'action'      => $action,
                'module'      => $module,
                'record_id'   => $recordId,
                'record_type' => $recordType,
                'description' => $description,
            ]);
        } catch (\Throwable $e) {
            // Never let logging failure break the main request.
            logger()->error('ActivityLog failed: ' . $e->getMessage());
        }
    }
}
