<?php
namespace Models;

use Core\Database;
use Core\Model;

class DengueRiskDistrict extends Model
{
    protected string $table = 'dengue_risk_districts';
    protected array  $fillable = [
        'district_id', 'risk_level', 'address', 'description', 'case_count',
        'source_file', 'reported_on', 'added_by',
        'recommendation',
    ];
    protected bool $softDelete = false;

    public const LEVELS = [
        'high'   => 'High risk',
        'medium' => 'Medium risk',
        'low'    => 'Low risk',
    ];

    public const TONES = [
        'high'   => 'red',
        'medium' => 'amber',
        'low'    => 'green',
    ];

    public const PREVENTION = [
        'Empty and scrub water containers weekly',
        'Clear blocked roof gutters and drains',
        'Cover water storage tanks tightly',
        'Dispose of tyres, tins and coconut shells',
        'Seek medical advice for fever lasting 2+ days',
    ];

    public const ACTIVE_DAYS = 30;

    public const MAX_ADDRESS     = 255;
    public const MAX_DESCRIPTION = 1000;

    public function withRecommendation(int $days = 60): array
    {
        return Database::all(
            "SELECT d.*, ds.name AS district
               FROM dengue_risk_districts d
               JOIN districts ds ON ds.id = d.district_id
              WHERE d.recommendation IS NOT NULL AND d.recommendation <> ''
                AND d.reported_on >= DATE_SUB(CURDATE(), INTERVAL " . (int) $days . " DAY)
           ORDER BY FIELD(d.risk_level, 'high', 'medium', 'low'), d.reported_on DESC"
        );
    }

    public function browse(int $limit = 50): array
    {
        return Database::all(
            "SELECT d.*, ds.name AS district, u.full_name AS author, u.role AS author_role
               FROM dengue_risk_districts d
               JOIN districts ds ON ds.id = d.district_id
               JOIN users u      ON u.id = d.added_by
           ORDER BY d.reported_on DESC, d.id DESC
              LIMIT " . (int) $limit
        );
    }

    public function latestPerDistrict(): array
    {
        $rows = Database::all(
            "SELECT ds.name, d.case_count
               FROM dengue_risk_districts d
               JOIN districts ds ON ds.id = d.district_id
              WHERE d.case_count IS NOT NULL
                AND d.id = (SELECT MAX(d2.id) FROM dengue_risk_districts d2
                             WHERE d2.district_id = d.district_id)
           ORDER BY d.case_count DESC"
        );

        $out = [];
        foreach ($rows as $row) {
            $out[$row['name']] = (int) $row['case_count'];
        }
        return $out;
    }

    public function stats(?int $districtId, int $userId): array
    {
        $since = date('Y-m-d', strtotime('-' . self::ACTIVE_DAYS . ' days'));

        return [
            'active' => (int) Database::value(
                'SELECT COUNT(*) FROM dengue_risk_districts WHERE reported_on >= ?',
                [$since]
            ),
            'near' => $districtId ? (int) Database::value(
                'SELECT COUNT(*) FROM dengue_risk_districts
                  WHERE reported_on >= ? AND district_id = ?',
                [$since, $districtId]
            ) : null,
            'mine' => (int) Database::value(
                'SELECT COUNT(*) FROM dengue_risk_districts WHERE added_by = ?',
                [$userId]
            ),
            'districts' => (int) Database::value(
                'SELECT COUNT(DISTINCT district_id) FROM dengue_risk_districts WHERE reported_on >= ?',
                [$since]
            ),
            'cases' => (int) Database::value(
                'SELECT COALESCE(SUM(case_count), 0) FROM dengue_risk_districts
                  WHERE reported_on >= ?',
                [$since]
            ),
        ];
    }

    public static function districtOf(int $userId): ?int
    {
        $id = Database::value(
            'SELECT c.district_id FROM users u JOIN cities c ON c.id = u.city_id WHERE u.id = ?',
            [$userId]
        );

        return $id ? (int) $id : null;
    }
}
