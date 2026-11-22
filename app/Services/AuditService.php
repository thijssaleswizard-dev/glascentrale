<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\RoleContext;

class AuditService
{
    public static function record(
        string $action,
        string $entityType,
        ?int $entityId,
        string $summary,
        ?int $projectId = null,
        string $source = 'gebruiker',
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        $user = RoleContext::currentUser();

        return AuditLog::create([
            'project_id' => $projectId,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->roleLabel(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'source' => $source,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'summary' => $summary,
        ]);
    }
}
