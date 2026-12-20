<?php
namespace Models\Reuse;

use Core\Database;
use Core\Model;

class GsVerification extends Model
{
    protected string $table = 'gs_verifications';
    protected array  $fillable = [
        'user_id', 'letter_path', 'gn_division', 'status', 'valid_until', 'reviewed_by',
    ];

    public function latestFor(int $userId): ?array
    {
        return Database::one(
            'SELECT * FROM gs_verifications
              WHERE user_id = ? AND deleted_at IS NULL
           ORDER BY created_at DESC LIMIT 1',
            [$userId]
        );
    }
}
