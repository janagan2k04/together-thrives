<?php
namespace Models\Cleanup;

use Core\Database;
use Core\Model;

class CleanupPriority extends Model
{
    protected string $table = 'cleanup_priorities';
    protected array  $fillable = ['gn_user_id', 'city_id', 'area', 'reason', 'urgency', 'status'];

    public const URGENCY = ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'];

    public const STATUSES = ['open' => 'Open', 'addressed' => 'Addressed', 'withdrawn' => 'Withdrawn'];

    public function forOfficer(int $userId): array
    {
        return Database::all(
            "SELECT p.*, c.name AS district
               FROM cleanup_priorities p JOIN cities c ON c.id = p.city_id
              WHERE p.gn_user_id = ? AND p.deleted_at IS NULL
           ORDER BY p.created_at DESC, p.id DESC",
            [$userId]
        );
    }

    public function open(?int $cityId = null): array
    {
        $sql    = "SELECT p.*, c.name AS district, g.gn_division, u.full_name AS officer
                     FROM cleanup_priorities p
                     JOIN cities c ON c.id = p.city_id
                     JOIN users u  ON u.id = p.gn_user_id
                LEFT JOIN grama_niladharis g ON g.user_id = p.gn_user_id
                    WHERE p.status = 'open' AND p.deleted_at IS NULL";
        $params = [];
        if ($cityId) {
            $sql     .= ' AND p.city_id = ?';
            $params[] = $cityId;
        }
        $sql .= " ORDER BY FIELD(p.urgency, 'high', 'medium', 'low'), p.created_at DESC";

        return Database::all($sql, $params);
    }
}
