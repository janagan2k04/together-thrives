<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class EventRegistration extends Model
{
    protected string $table = 'event_registrations';
    protected array  $fillable = [
        'event_id', 'user_id', 'emergency_contact_name', 'emergency_contact_phone',
        'skills', 'attend_dates', 'status', 'work_area_id',
    ];

    public static function packDates(array $dates): ?string
    {
        $dates = array_values(array_unique(array_filter($dates)));
        sort($dates);

        return $dates ? implode(',', $dates) : null;
    }

    public static function unpackDates(?string $stored): array
    {
        $stored = trim((string) $stored);

        return $stored === '' ? [] : array_filter(array_map('trim', explode(',', $stored)));
    }

    public const STATUSES = [
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
    ];

    public function forEvent(int $eventId, array $filters = []): array
    {
        $where  = "r.event_id = ? AND r.deleted_at IS NULL AND r.status <> 'cancelled'";
        $params = [$eventId];

        $state = $filters['state'] ?? '';
        if ($state === 'confirmed' || $state === 'pending') {
            $where   .= ' AND r.status = ?';
            $params[] = $state;
        } elseif ($state === 'checked_in') {
            $where .= ' AND a.checked_in_at IS NOT NULL';
        } elseif ($state === 'not_checked') {
            $where .= ' AND a.checked_in_at IS NULL';
        }

        if (!empty($filters['work_area'])) {
            $where   .= ' AND r.work_area_id = ?';
            $params[] = (int) $filters['work_area'];
        }

        if (!empty($filters['q'])) {
            $where   .= ' AND (u.full_name LIKE ? OR u.nic LIKE ? OR u.phone LIKE ?)';
            $like     = '%' . $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        return Database::all(
            "SELECT r.id, r.status, r.skills, r.attend_dates, r.work_area_id, r.created_at,
                    u.id AS user_id, u.full_name, u.phone, u.nic,
                    ct.name AS city,
                    w.name AS work_area,
                    a.checked_in_at, a.checked_out_at
               FROM event_registrations r
               JOIN users u       ON u.id = r.user_id
          LEFT JOIN cities ct     ON ct.id = u.city_id
          LEFT JOIN work_areas w  ON w.id = r.work_area_id AND w.deleted_at IS NULL
          LEFT JOIN attendance a  ON a.registration_id = r.id
              WHERE {$where}
           ORDER BY r.created_at ASC",
            $params
        );
    }

    public function findWithEvent(int $id): ?array
    {
        return Database::one(
            'SELECT r.*, e.organization_id, e.title AS event_title
               FROM event_registrations r
               JOIN cleanup_events e ON e.id = r.event_id
              WHERE r.id = ? AND r.deleted_at IS NULL
              LIMIT 1',
            [$id]
        );
    }

    public function forUserAndEvent(int $userId, int $eventId): ?array
    {
        return Database::one(
            'SELECT * FROM event_registrations
              WHERE user_id = ? AND event_id = ? AND deleted_at IS NULL
              LIMIT 1',
            [$userId, $eventId]
        );
    }

    public function alreadyJoined(int $userId, int $eventId): bool
    {
        $row = $this->forUserAndEvent($userId, $eventId);
        return $row !== null && $row['status'] !== 'cancelled';
    }

    public function countFor(int $eventId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM event_registrations
              WHERE event_id = ? AND deleted_at IS NULL AND status <> 'cancelled'",
            [$eventId]
        );
    }

    public function forUser(int $userId, int $limit = PER_PAGE): array
    {
        return Database::all(
            "SELECT r.id, r.status, r.attend_dates, r.created_at,
                    e.id AS event_id, e.title, e.event_date, e.event_end_date,
                    e.start_time, e.end_time,
                    e.meeting_point, e.status AS event_status,
                    ct.name AS city,
                    o.org_name AS organiser,
                    a.checked_in_at
               FROM event_registrations r
               JOIN cleanup_events e   ON e.id = r.event_id
               JOIN cities ct          ON ct.id = e.city_id
               JOIN organizations o    ON o.id = e.organization_id
          LEFT JOIN attendance a       ON a.registration_id = r.id
              WHERE r.user_id = ? AND r.deleted_at IS NULL AND r.status <> 'cancelled'
           ORDER BY e.event_date DESC, r.id DESC
              LIMIT " . (int) $limit,
            [$userId]
        );
    }

    public function attendedCount(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*)
               FROM event_registrations r
               JOIN attendance a ON a.registration_id = r.id
              WHERE r.user_id = ? AND r.deleted_at IS NULL
                AND a.checked_in_at IS NOT NULL",
            [$userId]
        );
    }
}
