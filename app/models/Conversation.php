<?php
namespace Models;

use Core\Database;
use Core\Model;

class Conversation extends Model
{
    protected string $table = 'conversations';
    protected array  $fillable = ['type', 'title', 'context_type', 'context_id'];

    public function findDirect(string $contextType, int $contextId, int $a, int $b): ?array
    {
        return Database::one(
            'SELECT c.*
               FROM conversations c
               JOIN conversation_members ma ON ma.conversation_id = c.id AND ma.user_id = ?
               JOIN conversation_members mb ON mb.conversation_id = c.id AND mb.user_id = ?
              WHERE c.type = \'direct\'
                AND c.context_type = ? AND c.context_id = ?
                AND c.deleted_at IS NULL
              LIMIT 1',
            [$a, $b, $contextType, $contextId]
        );
    }

    public function hasMember(int $conversationId, int $userId): bool
    {
        return (bool) Database::value(
            'SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ? LIMIT 1',
            [$conversationId, $userId]
        );
    }

    public function addMember(int $conversationId, int $userId): bool
    {
        return Database::run(
            'INSERT IGNORE INTO conversation_members (conversation_id, user_id) VALUES (?, ?)',
            [$conversationId, $userId]
        )->rowCount() > 0;
    }

    public function findGroup(string $contextType, int $contextId): ?array
    {
        return Database::one(
            "SELECT * FROM conversations
              WHERE type = 'group' AND context_type = ? AND context_id = ? AND deleted_at IS NULL
              LIMIT 1",
            [$contextType, $contextId]
        ) ?: null;
    }

    public function groupIdFor(string $contextType, int $contextId, int $userId): ?int
    {
        $id = Database::value(
            "SELECT c.id FROM conversations c
               JOIN conversation_members m ON m.conversation_id = c.id AND m.user_id = ?
              WHERE c.type = 'group' AND c.context_type = ? AND c.context_id = ? AND c.deleted_at IS NULL
              LIMIT 1",
            [$userId, $contextType, $contextId]
        );
        return $id ? (int) $id : null;
    }

    public function removeMember(int $conversationId, int $userId): void
    {
        Database::run(
            'DELETE FROM conversation_members WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );
    }

    public function unreadCount(int $userId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*)
               FROM messages ms
               JOIN conversation_members m ON m.conversation_id = ms.conversation_id AND m.user_id = ?
               JOIN conversations c ON c.id = ms.conversation_id AND c.deleted_at IS NULL
              WHERE ms.sender_id <> ? AND ms.deleted_at IS NULL
                AND (m.last_read_at IS NULL OR ms.created_at > m.last_read_at)',
            [$userId, $userId]
        );
    }

    public function markRead(int $conversationId, int $userId): void
    {
        Database::run(
            'UPDATE conversation_members SET last_read_at = NOW()
              WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        );
    }

    public function members(int $conversationId): array
    {
        return Database::all(
            'SELECT u.id, u.full_name, u.role
               FROM conversation_members m
               JOIN users u ON u.id = m.user_id
              WHERE m.conversation_id = ?
           ORDER BY u.full_name ASC',
            [$conversationId]
        );
    }

    public function otherMember(int $conversationId, int $userId): ?array
    {
        return Database::one(
            'SELECT u.id, u.full_name, u.role
               FROM conversation_members m
               JOIN users u ON u.id = m.user_id
              WHERE m.conversation_id = ? AND m.user_id <> ?
              LIMIT 1',
            [$conversationId, $userId]
        );
    }

    public function forUser(int $userId): array
    {
        return Database::all(
            "SELECT c.id, c.type, c.title, c.context_type, c.context_id, c.created_at,
                    o.full_name AS other_name,
                    (SELECT COUNT(*) FROM messages ms
                      WHERE ms.conversation_id = c.id AND ms.deleted_at IS NULL) AS message_count,
                    (SELECT ms.body FROM messages ms
                      WHERE ms.conversation_id = c.id AND ms.deleted_at IS NULL
                   ORDER BY ms.id DESC LIMIT 1) AS last_body,
                    (SELECT ms.created_at FROM messages ms
                      WHERE ms.conversation_id = c.id AND ms.deleted_at IS NULL
                   ORDER BY ms.id DESC LIMIT 1) AS last_at,
                    (SELECT COUNT(*) FROM messages ms
                      WHERE ms.conversation_id = c.id AND ms.deleted_at IS NULL
                        AND ms.sender_id <> m.user_id
                        AND (m.last_read_at IS NULL OR ms.created_at > m.last_read_at)) AS unread
               FROM conversations c
               JOIN conversation_members m ON m.conversation_id = c.id AND m.user_id = ?
          LEFT JOIN conversation_members mo ON mo.conversation_id = c.id AND mo.user_id <> ?
                                          AND c.type = 'direct'
          LEFT JOIN users o ON o.id = mo.user_id
              WHERE c.deleted_at IS NULL
           ORDER BY COALESCE((SELECT MAX(ms.created_at) FROM messages ms
                               WHERE ms.conversation_id = c.id), c.created_at) DESC,
                    c.id DESC",
            [$userId, $userId]
        );
    }
}
