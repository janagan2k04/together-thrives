<?php
namespace Models;

use Core\Database;
use Core\Model;

class DengueAlertImage extends Model
{
    protected string $table = 'dengue_alert_images';
    protected array  $fillable = ['alert_id', 'file_path'];
    protected bool   $softDelete = false;

    public const MAX_PHOTOS = 4;

    public function forAlert(int $alertId): array
    {
        return Database::all(
            'SELECT * FROM dengue_alert_images WHERE alert_id = ? ORDER BY id ASC',
            [$alertId]
        );
    }

    public function forAlerts(array $alertIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $alertIds)));
        if (!$ids) {
            return [];
        }

        $rows = Database::all(
            'SELECT * FROM dengue_alert_images
              WHERE alert_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
           ORDER BY alert_id ASC, id ASC',
            $ids
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['alert_id']][] = $row;
        }
        return $out;
    }
}
