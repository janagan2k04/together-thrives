<?php
namespace Models\Donation;

use Core\Database;
use Core\Model;

class RequestedItem extends Model
{
    protected string $table = 'requested_items';
    protected array  $fillable = [
        'request_id', 'item_name', 'unit', 'qty_required', 'qty_reserved', 'qty_received',
    ];

    public const MAX_NAME = 120;

    public function forRequest(int $requestId): array
    {
        return Database::all(
            'SELECT id, request_id, item_name, unit, qty_required, qty_reserved, qty_received
               FROM requested_items
              WHERE request_id = ? AND deleted_at IS NULL
           ORDER BY id ASC',
            [$requestId]
        );
    }

    public function forRequests(array $requestIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $requestIds)));
        if (!$ids) {
            return [];
        }

        $rows = Database::all(
            'SELECT request_id, item_name, unit, qty_required, qty_reserved, qty_received
               FROM requested_items
              WHERE request_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
                AND deleted_at IS NULL
           ORDER BY id ASC',
            $ids
        );

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['request_id']][] = $row;
        }
        return $grouped;
    }

    public function categoriesFor(int $requestId): array
    {
        return array_column(
            Database::all(
                'SELECT DISTINCT item_name
                   FROM requested_items
                  WHERE request_id = ? AND deleted_at IS NULL
               ORDER BY item_name ASC',
                [$requestId]
            ),
            'item_name'
        );
    }

    public function replaceFor(int $requestId, array $lines): void
    {
        Database::run(
            'UPDATE requested_items SET deleted_at = NOW()
              WHERE request_id = ? AND deleted_at IS NULL',
            [$requestId]
        );

        foreach ($lines as $line) {
            Database::run(
                'INSERT INTO requested_items (request_id, item_name, unit, qty_required)
                 VALUES (?, ?, ?, ?)',
                [$requestId, $line['item_name'], $line['unit'], $line['qty_required']]
            );
        }
    }
}
