<?php

namespace App\Domain\Ledger\Services;

use App\Models\AuditEvent;
use App\Models\User;

class AuditLogger
{
    public function log(
        User $user,
        string $entityType,
        ?int $entityId,
        string $action,
        array $metadata = [],
        string $actorType = 'user',
    ): AuditEvent {
        return AuditEvent::create([
            'user_id' => $user->id,
            'actor_type' => $actorType,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
