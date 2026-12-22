<?php
namespace Services;

use Core\Database;
use Core\Logger;
use Core\Request;

final class Audit
{
    private const MAX_ACTION = 120;

    public static function record(string $message, ?string $entity = null, ?int $entityId = null, ?int $userId = null): void
    {
        Logger::audit($message);
        self::row($message, $entity, $entityId, $userId);
    }

    public static function row(string $message, ?string $entity = null, ?int $entityId = null, ?int $userId = null): void
    {
        $userId ??= isset(auth()['id']) ? (int) auth()['id'] : null;

        $action = mb_strlen($message) > self::MAX_ACTION
            ? mb_substr($message, 0, self::MAX_ACTION - 3) . '...'
            : $message;

        try {
            Database::run(
                "INSERT INTO audit_logs (user_id, action, entity, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)",
                [$userId, $action, $entity, $entityId, mb_substr((string) Request::ip(), 0, 45)]
            );
        } catch (\Throwable $e) {
            Logger::error('Audit row not written: ' . $e->getMessage());
        }
    }
}
