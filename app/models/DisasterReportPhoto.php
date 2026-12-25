<?php
namespace Models;

use Core\Database;
use Core\Model;

class DisasterReportPhoto extends Model
{
    protected string $table = 'disaster_report_photos';
    protected array  $fillable = ['report_id', 'file_path'];
    protected bool   $softDelete = false;

    public const MAX_PHOTOS = 4;

    public function forReport(int $reportId): array
    {
        return Database::all(
            'SELECT * FROM disaster_report_photos WHERE report_id = ? ORDER BY id ASC',
            [$reportId]
        );
    }

    public function withReporter(int $id): ?array
    {
        return Database::one(
            'SELECT p.*, d.reporter_id
               FROM disaster_report_photos p
               JOIN disaster_reports d ON d.id = p.report_id
              WHERE p.id = ? AND d.deleted_at IS NULL
              LIMIT 1',
            [$id]
        ) ?: null;
    }
}
