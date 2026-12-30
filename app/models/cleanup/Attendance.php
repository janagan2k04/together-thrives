<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class Attendance extends Model
{
    protected string $table = 'attendance';
    protected array  $fillable = ['registration_id', 'checked_in_at', 'checked_out_at', 'marked_by'];
    protected bool   $softDelete = false;

    public function checkIn(int $registrationId, int $markedBy): void
    {
        Database::run(
            'INSERT INTO attendance (registration_id, checked_in_at, marked_by, created_at)
             VALUES (?, NOW(), ?, NOW())
             ON DUPLICATE KEY UPDATE checked_in_at = COALESCE(checked_in_at, NOW()),
                                     marked_by     = VALUES(marked_by)',
            [$registrationId, $markedBy]
        );
    }

    public function forRegistration(int $registrationId): ?array
    {
        return Database::one(
            'SELECT * FROM attendance WHERE registration_id = ? LIMIT 1',
            [$registrationId]
        );
    }

    public function isCheckedIn(int $registrationId): bool
    {
        return (bool) Database::value(
            'SELECT COUNT(*) FROM attendance
              WHERE registration_id = ? AND checked_in_at IS NOT NULL',
            [$registrationId]
        );
    }

    public function countForEvent(int $eventId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*)
               FROM attendance a
               JOIN event_registrations r ON r.id = a.registration_id
              WHERE r.event_id = ? AND a.checked_in_at IS NOT NULL',
            [$eventId]
        );
    }
}
