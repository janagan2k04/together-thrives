<?php
namespace Models\Reuse;

use Core\Database;
use Core\Model;

class ItemImage extends Model
{
    protected string $table = 'item_images';
    protected array  $fillable = ['item_id', 'file_path', 'is_primary'];
    protected bool   $softDelete = false;

    public function forItem(int $itemId): array
    {
        return Database::all(
            'SELECT * FROM item_images WHERE item_id = ? ORDER BY is_primary DESC, id ASC',
            [$itemId]
        );
    }

    public function primaryFor(int $itemId): ?array
    {
        return Database::one(
            'SELECT * FROM item_images WHERE item_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1',
            [$itemId]
        );
    }

    public function makePrimary(int $imageId, int $itemId): bool
    {
        Database::run('UPDATE item_images SET is_primary = 0 WHERE item_id = ?', [$itemId]);
        return Database::run(
            'UPDATE item_images SET is_primary = 1 WHERE id = ? AND item_id = ?',
            [$imageId, $itemId]
        )->rowCount() > 0;
    }

    public function withItem(int $imageId): ?array
    {
        return Database::one(
            'SELECT im.*, i.donor_id, i.status, i.deleted_at
               FROM item_images im
               JOIN reuse_items i ON i.id = im.item_id
              WHERE im.id = ? LIMIT 1',
            [$imageId]
        );
    }
}
