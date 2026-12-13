<?php

declare(strict_types=1);

namespace App;

/**
 * Append-only activity trail. A failed audit write must never break the
 * request that triggered it, so errors are logged and swallowed.
 */
final class Audit
{
    private function __construct()
    {
    }

    public static function log(
        string $action,
        string $description,
        ?string $entity = null,
        ?int $entityId = null,
        ?int $userId = null
    ): void {
        try {
            $actorId = $userId ?? Auth::id();

            Database::insert('activity_log', [
                'user_id' => $actorId,
                'action' => mb_substr($action, 0, 64),
                'entity' => $entity !== null ? mb_substr($entity, 0, 32) : null,
                'entity_id' => $entityId,
                'description' => mb_substr($description, 0, 255),
                'ip' => client_ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            error_log('[ASM] activity log failed: ' . $e->getMessage());
        }
    }
}
