<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class CleanupImpact extends Model
{
    protected string $table = 'cleanup_impacts';
    protected array  $fillable = ['event_id', 'volunteers_attended', 'total_waste_kg', 'summary', 'published_at'];
    protected bool   $softDelete = false;

    public const MAX_SUMMARY = 2000;

    public function forEvent(int $eventId): ?array
    {
        return Database::one('SELECT * FROM cleanup_impacts WHERE event_id = ? LIMIT 1', [$eventId]) ?: null;
    }

    public function attendedCount(int $eventId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM attendance a
               JOIN event_registrations r ON r.id = a.registration_id
              WHERE r.event_id = ? AND a.checked_in_at IS NOT NULL",
            [$eventId]
        );
    }

    public function publish(int $eventId, string $summary): void
    {
        Database::run(
            "INSERT INTO cleanup_impacts (event_id, volunteers_attended, total_waste_kg, summary, published_at)
             VALUES (?, ?, (SELECT COALESCE(SUM(quantity_kg), 0) FROM waste_records WHERE event_id = ? AND deleted_at IS NULL), ?, NOW())
             ON DUPLICATE KEY UPDATE volunteers_attended = VALUES(volunteers_attended),
                                     total_waste_kg = VALUES(total_waste_kg),
                                     summary = VALUES(summary)",
            [$eventId, $this->attendedCount($eventId), $eventId, $summary]
        );
    }
}
