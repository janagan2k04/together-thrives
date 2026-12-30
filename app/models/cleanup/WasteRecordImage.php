<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class WasteRecordImage extends Model
{
    protected string $table = 'waste_record_images';
    protected array  $fillable = ['waste_record_id', 'file_path'];
    protected bool   $softDelete = false;

    public const MAX_PHOTOS = 4;

    public function forRecords(array $recordIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $recordIds)));
        if (!$ids) {
            return [];
        }

        $rows = Database::all(
            'SELECT * FROM waste_record_images
              WHERE waste_record_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
           ORDER BY waste_record_id ASC, id ASC',
            $ids
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['waste_record_id']][] = $row;
        }
        return $out;
    }

    public function withEvent(int $id): ?array
    {
        return Database::one(
            'SELECT i.*, w.event_id
               FROM waste_record_images i
               JOIN waste_records w ON w.id = i.waste_record_id AND w.deleted_at IS NULL
              WHERE i.id = ?',
            [$id]
        ) ?: null;
    }
}
