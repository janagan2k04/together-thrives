<?php
namespace Models;

use Core\Database;
use Core\Model;

class Notification extends Model
{
    protected string $table = 'notifications';
    protected bool $softDelete = false;

    protected array $fillable = ['user_id', 'title', 'body', 'category', 'link', 'read_at'];

    public const CATEGORY_VERIFICATION = 'verification';
    public const CATEGORY_SYSTEM       = 'system';

    public function forUser(int $userId, int $limit = 20, ?string $category = null): array
    {
        $where  = 'user_id = ?';
        $params = [$userId];

        if ($category !== null) {
            $where   .= ' AND category = ?';
            $params[] = $category;
        }

        return Database::all(
            "SELECT * FROM notifications WHERE {$where} ORDER BY created_at DESC LIMIT " . (int) $limit,
            $params
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
            [$userId]
        );
    }

    public function forOwner(int $id, int $userId): ?array
    {
        return Database::one(
            "SELECT * FROM notifications WHERE id = ? AND user_id = ?",
            [$id, $userId]
        ) ?: null;
    }

    public function markRead(int $id, int $userId): void
    {
        Database::run(
            "UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ? AND read_at IS NULL",
            [$id, $userId]
        );
    }

    public function markAllRead(int $userId): void
    {
        Database::run(
            "UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL",
            [$userId]
        );
    }
}
