<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class WasteRecord extends Model
{
    protected string $table = 'waste_records';
    protected array  $fillable = [
        'event_id', 'description', 'waste_type', 'quantity_kg', 'disposal_status',
    ];

    public const DISPOSAL = [
        'pending'   => 'Awaiting disposal',
        'scheduled' => 'Disposal scheduled',
        'disposed'  => 'Disposed',
    ];

    public function forEvent(int $eventId): array
    {
        return Database::all(
            'SELECT * FROM waste_records
              WHERE event_id = ? AND deleted_at IS NULL
           ORDER BY id ASC',
            [$eventId]
        );
    }

    public const TONES = [
        'pending'   => 'pending',
        'scheduled' => 'blue',
        'disposed'  => 'success',
    ];

    public function forEventRecord(int $id, int $eventId): ?array
    {
        return Database::one(
            'SELECT * FROM waste_records WHERE id = ? AND event_id = ? AND deleted_at IS NULL',
            [$id, $eventId]
        ) ?: null;
    }

    public function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE waste_records SET disposal_status = ? WHERE id = ?', [$status, $id]);
    }

    public static function line(array $row): string
    {
        $text = trim((string) ($row['description'] ?? ''));
        if ($text !== '') {
            return $text;
        }

        $type = trim((string) ($row['waste_type'] ?? ''));
        $kg   = $row['quantity_kg'];

        if ($type !== '' && $kg !== null) {
            return $type . ' - ' . rtrim(rtrim(number_format((float) $kg, 2), '0'), '.') . ' kg';
        }

        return $type !== '' ? $type : 'Recorded';
    }
}

