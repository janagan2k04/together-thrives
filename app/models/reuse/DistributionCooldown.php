<?php
namespace Models\Reuse;

use Core\Database;
use Core\Model;

class DistributionCooldown extends Model
{
    protected string $table = 'distribution_cooldowns';
    protected array  $fillable = ['user_id', 'category_id', 'received_at', 'cooldown_until'];
    protected bool   $softDelete = false;

    public const WEEKS = 4;

    public function start(int $userId, int $categoryId): void
    {
        Database::run(
            'INSERT INTO distribution_cooldowns (user_id, category_id, received_at, cooldown_until)
             VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? WEEK))',
            [$userId, $categoryId, self::WEEKS]
        );
    }

    public function active(int $userId, int $categoryId): ?array
    {
        return Database::one(
            'SELECT * FROM distribution_cooldowns
              WHERE user_id = ? AND category_id = ? AND cooldown_until > NOW()
           ORDER BY cooldown_until DESC LIMIT 1',
            [$userId, $categoryId]
        );
    }
}
