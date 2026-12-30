<?php
namespace Models;

use Core\Database;
use Core\Model;

class Certificate extends Model
{
    protected string $table = 'certificates';
    protected array  $fillable = ['user_id', 'event_id', 'campaign_id', 'certificate_no', 'file_path'];
    protected bool   $softDelete = false;

    public function forEvent(int $userId, int $eventId): ?array
    {
        return Database::one(
            'SELECT * FROM certificates WHERE user_id = ? AND event_id = ? LIMIT 1',
            [$userId, $eventId]
        );
    }

    public function forCampaign(int $userId, int $campaignId): ?array
    {
        return Database::one(
            'SELECT * FROM certificates WHERE user_id = ? AND campaign_id = ? LIMIT 1',
            [$userId, $campaignId]
        );
    }

    public function issue(int $userId, string $column, int $campaignId, string $prefix): array
    {
        $existing = $column === 'event_id'
            ? $this->forEvent($userId, $campaignId)
            : $this->forCampaign($userId, $campaignId);

        if ($existing) {
            return $existing;
        }

        try {
            $this->insert($userId, $column, $campaignId,
                sprintf('%s-%d-%d', $prefix, $campaignId, $userId));
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }

        return ($column === 'event_id'
            ? $this->forEvent($userId, $campaignId)
            : $this->forCampaign($userId, $campaignId)) ?? [];
    }

    private function insert(int $userId, string $column, int $campaignId, string $no): void
    {
        if (!in_array($column, ['event_id', 'campaign_id'], true)) {
            throw new \InvalidArgumentException('Unknown certificate column: ' . $column);
        }

        Database::run(
            "INSERT INTO certificates (user_id, {$column}, certificate_no, issued_at)
             VALUES (?, ?, ?, NOW())",
            [$userId, $campaignId, $no]
        );
    }

    public function forUser(int $userId): array
    {
        return Database::all(
            'SELECT * FROM certificates WHERE user_id = ? ORDER BY issued_at DESC',
            [$userId]
        );
    }
}
