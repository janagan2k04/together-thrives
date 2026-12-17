<?php
namespace Models\Reuse;

use Core\Database;
use Core\Model;

class ItemCategory extends Model
{
    protected string $table = 'item_categories';
    protected array  $fillable = ['name'];
    protected bool   $softDelete = false;

    public function listAll(): array
    {
        return $this->all([], 'name ASC');
    }

    public function listWithCounts(): array
    {
        return Database::all(
            "SELECT c.id, c.name, COUNT(i.id) AS item_count
               FROM item_categories c
          LEFT JOIN reuse_items i
                 ON i.category_id = c.id
                AND i.deleted_at IS NULL
                AND i.status <> ?
           GROUP BY c.id, c.name
           ORDER BY c.name ASC",
            [ITEM_REMOVED]
        );
    }
}
