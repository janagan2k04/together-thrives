<?php
namespace Models;

use Core\Database;
use Core\Model;

class DisasterReport extends Model
{
    protected string $table = 'disaster_reports';
    protected array  $fillable = [
        'reporter_id', 'title', 'disaster_type', 'description', 'location',
        'city_id', 'severity', 'status',
    ];

    public const STATUSES = [
        MOD_PENDING  => 'Pending Verification',
        MOD_APPROVED => 'Verified',
        MOD_REJECTED => 'Rejected',
    ];

    public function forReporter(int $reporterId, array $filters = []): array
    {
        $where  = 'd.reporter_id = ? AND d.deleted_at IS NULL';
        $params = [$reporterId];

        if (!empty($filters['status'])) {
            $where   .= ' AND d.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['severity'])) {
            $where   .= ' AND d.severity = ?';
            $params[] = $filters['severity'];
        }

        return Database::all(
            "SELECT d.*, ct.name AS district
               FROM disaster_reports d
               JOIN cities ct ON ct.id = d.city_id
              WHERE {$where}
           ORDER BY d.created_at DESC, d.id DESC",
            $params
        );
    }

    public function browseAll(array $filters = []): array
    {
        $where  = 'd.deleted_at IS NULL';
        $params = [];

        if (!empty($filters['status'])) {
            $where   .= ' AND d.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['severity'])) {
            $where   .= ' AND d.severity = ?';
            $params[] = $filters['severity'];
        }

        return Database::all(
            "SELECT d.*, ct.name AS district, u.full_name AS reporter
               FROM disaster_reports d
               JOIN cities ct ON ct.id = d.city_id
               JOIN users u   ON u.id  = d.reporter_id
              WHERE {$where}
           ORDER BY d.created_at DESC, d.id DESC",
            $params
        );
    }

    public function findDetail(int $id): ?array
    {
        return Database::one(
            "SELECT d.*, ct.name AS district, u.full_name AS reporter
               FROM disaster_reports d
               JOIN cities ct ON ct.id = d.city_id
               JOIN users u   ON u.id  = d.reporter_id
              WHERE d.id = ? AND d.deleted_at IS NULL
              LIMIT 1",
            [$id]
        );
    }

    public function verified(): array
    {
        return Database::all(
            "SELECT d.id, d.title, ct.name AS city
               FROM disaster_reports d
               JOIN cities ct ON ct.id = d.city_id
              WHERE d.status = ? AND d.deleted_at IS NULL
           ORDER BY d.created_at DESC",
            [MOD_APPROVED]
        );
    }
}
