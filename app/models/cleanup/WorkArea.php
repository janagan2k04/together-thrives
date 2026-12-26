<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class WorkArea extends Model
{
    protected string $table = 'work_areas';
    protected array  $fillable = ['event_id', 'name', 'team_leader_id'];

    public function forEvent(int $eventId): array
    {
        return Database::all(
            'SELECT w.*, u.full_name AS leader
               FROM work_areas w
          LEFT JOIN users u ON u.id = w.team_leader_id
              WHERE w.event_id = ? AND w.deleted_at IS NULL
           ORDER BY w.id ASC',
            [$eventId]
        );
    }

    public function belongsToEvent(int $id, int $eventId): bool
    {
        return (bool) Database::value(
            'SELECT COUNT(*) FROM work_areas
              WHERE id = ? AND event_id = ? AND deleted_at IS NULL',
            [$id, $eventId]
        );
    }
}
