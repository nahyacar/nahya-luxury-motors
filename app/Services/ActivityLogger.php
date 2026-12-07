<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Arr;

class ActivityLogger
{
    /**
     * Record a structured activity entry for the admin activity page.
     */
    public static function log(
        string $action,
        string $tableName,
        int|string|null $recordId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $descriptionKey = null,
        array $descriptionParams = [],
        ?int $actorId = null,
    ): void {
        $actor = $actorId
            ? User::find($actorId)
            : auth()->user();

        AuditLog::create([
            'user_id' => $actor?->id,
            'user_name' => $actor?->name,
            'action' => strtoupper($action),
            'table_name' => $tableName,
            'record_id' => is_numeric($recordId) ? (int) $recordId : 0,
            'description' => $descriptionKey
                ? json_encode(['key' => $descriptionKey, 'params' => $descriptionParams], JSON_UNESCAPED_UNICODE)
                : null,
            'old_values' => self::clean($oldValues),
            'new_values' => self::clean($newValues),
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
        ]);
    }

    /**
     * Remove sensitive values before they reach the audit table.
     */
    private static function clean(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        return Arr::except($values, [
            'password',
            'password_confirmation',
            'current_password',
            'remember_token',
            'token',
        ]);
    }
}
