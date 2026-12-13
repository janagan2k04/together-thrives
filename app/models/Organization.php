<?php
namespace Models;

use Core\Database;
use Core\Model;

class Organization extends Model
{
    protected string $table = 'organizations';
    protected array  $fillable = [
        'user_id', 'org_name', 'reg_number', 'org_type', 'address', 'city_id',
        'website', 'description', 'logo_path', 'document_path',
        'verified_at', 'verified_by',
    ];

    public const TYPES = [
        'non_profit'      => 'Non-Profit Organization',
        'community_group' => 'Community Group',
        'blood_bank'      => 'Blood Bank',
    ];

    public function browseForAdmin(array $filters = []): array
    {
        $wantType = $filters['org_type'] ?? '';
        $wantStat = $filters['status'] ?? '';

        $parts  = [];
        $params = [];

        if ($wantType !== 'blood_bank') {
            $sql = "SELECT o.id, o.org_name AS name, o.reg_number AS reference,
                           o.org_type, o.website, o.verified_at,
                           u.id AS user_id, u.email, u.status, u.created_at, u.email_verified_at,
                           c.name AS city
                      FROM organizations o
                      JOIN users u ON u.id = o.user_id
                 LEFT JOIN cities c ON c.id = o.city_id
                     WHERE o.deleted_at IS NULL AND u.deleted_at IS NULL
                       AND u.role = '" . ROLE_ORGANIZATION . "'";
            if ($wantType !== '') {
                $sql .= " AND o.org_type = ?";
                $params[] = $wantType;
            }
            if ($wantStat !== '') {
                $sql .= " AND u.status = ?";
                $params[] = $wantStat;
            }
            $parts[] = $sql;
        }

        if ($wantType === '' || $wantType === 'blood_bank') {
            $sql = "SELECT b.id, b.bank_name AS name, b.license_no AS reference,
                           'blood_bank' AS org_type, NULL AS website, b.verified_at,
                           u.id AS user_id, u.email, u.status, u.created_at, u.email_verified_at,
                           c.name AS city
                      FROM blood_banks b
                      JOIN users u ON u.id = b.user_id
                 LEFT JOIN cities c ON c.id = b.city_id
                     WHERE b.deleted_at IS NULL AND u.deleted_at IS NULL";
            if ($wantStat !== '') {
                $sql .= " AND u.status = ?";
                $params[] = $wantStat;
            }
            $parts[] = $sql;
        }

        if (!$parts) {
            return [];
        }

        return Database::all(
            '(' . implode(') UNION ALL (', $parts) . ') ORDER BY created_at DESC',
            $params
        );
    }

    public function browseGramaNiladharis(array $filters = []): array
    {
        $sql = "SELECT g.id, u.full_name AS name, g.gn_division AS reference,
                       g.ds_division, g.division_code, g.office_phone, g.verified_at,
                       u.id AS user_id, u.email, u.status, u.created_at, u.email_verified_at,
                       d.name AS district
                  FROM grama_niladharis g
                  JOIN users u ON u.id = g.user_id
             LEFT JOIN districts d ON d.id = g.district_id
                 WHERE g.deleted_at IS NULL AND u.deleted_at IS NULL";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND u.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['district_id'])) {
            $sql .= " AND g.district_id = ?";
            $params[] = (int) $filters['district_id'];
        }

        return Database::all($sql . ' ORDER BY u.created_at DESC', $params);
    }
}
