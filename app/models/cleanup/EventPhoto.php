<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class EventPhoto extends Model
{
    protected string $table = 'event_photos';
    protected array  $fillable = ['event_id', 'file_path', 'photo_type'];
    protected bool   $softDelete = false;

    public const TYPES = [
        'before' => 'Before',
        'during' => 'During',
        'after'  => 'After',
    ];

    public const MAX_PHOTOS = 12;

    public function forEvent(int $eventId): array
    {
        return Database::all(
            "SELECT * FROM event_photos WHERE event_id = ?
           ORDER BY FIELD(photo_type, 'before', 'during', 'after'), id ASC",
            [$eventId]
        );
    }

    public function countFor(int $eventId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM event_photos WHERE event_id = ?', [$eventId]);
    }

    public function remove(int $id): void
    {
        Database::run('DELETE FROM event_photos WHERE id = ?', [$id]);
    }
}
