<?php
namespace Models;

use Core\Database;
use Core\Model;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'full_name', 'email', 'phone', 'nic', 'nic_document_path', 'password_hash',
        'role', 'status', 'city_id', 'blood_group', 'avatar_path',
        'ds_division', 'gn_division',
        'locale', 'email_verified_at',
    ];

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        return $this->exists('email', $email, $exceptId);
    }

    public function accountDetail(int $id): ?array
    {
        return Database::one(
            "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status,
                    u.nic, u.nic_document_path, u.created_at, u.email_verified_at,
                    o.org_name, o.reg_number, o.org_type, o.website, o.description,
                    o.document_path  AS org_document,
                    COALESCE(g.gn_division, u.gn_division) AS gn_division,
                    COALESCE(g.ds_division, u.ds_division) AS ds_division,
                    g.document_path AS gn_document,
                    b.bank_name, b.license_no, b.hospital_name, b.hotline,
                    b.document_path  AS bank_document,
                    d.name AS district, c.name AS city
             FROM users u
             LEFT JOIN organizations    o ON o.user_id = u.id AND o.deleted_at IS NULL
             LEFT JOIN grama_niladharis g ON g.user_id = u.id AND g.deleted_at IS NULL
             LEFT JOIN blood_banks      b ON b.user_id = u.id AND b.deleted_at IS NULL
             LEFT JOIN districts        d ON d.id = g.district_id
             LEFT JOIN cities           c ON c.id = u.city_id
             WHERE u.id = ? AND u.role <> ? AND u.deleted_at IS NULL",
            [$id, ROLE_ADMIN]
        ) ?: null;
    }

    public function browseForAdmin(array $filters = []): array
    {
        $sql = "SELECT u.id, u.full_name, u.email, u.role, u.status, u.created_at,
                       u.email_verified_at, COALESCE(c.name, d.name) AS district
                FROM users u
                LEFT JOIN cities           c ON c.id = u.city_id
                LEFT JOIN grama_niladharis g ON g.user_id = u.id AND g.deleted_at IS NULL
                LEFT JOIN districts        d ON d.id = g.district_id
                WHERE u.deleted_at IS NULL AND u.role <> ?";
        $params = [ROLE_ADMIN];

        if (!empty($filters['role'])) {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND u.status = ?";
            $params[] = $filters['status'];
        }

        $sql .= " ORDER BY u.created_at DESC";
        return Database::all($sql, $params);
    }

    public function pendingCountFor(string ...$roles): int
    {
        if (!$roles) {
            return 0;
        }
        $ph = implode(',', array_fill(0, count($roles), '?'));

        return (int) Database::value(
            "SELECT COUNT(*) FROM users
              WHERE status = ? AND role IN ({$ph})
                AND email_verified_at IS NOT NULL AND deleted_at IS NULL",
            array_merge([STATUS_PENDING], $roles)
        );
    }

    public function pendingCount(): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM users
              WHERE status = ? AND email_verified_at IS NOT NULL AND deleted_at IS NULL",
            [STATUS_PENDING]
        );
    }
}
