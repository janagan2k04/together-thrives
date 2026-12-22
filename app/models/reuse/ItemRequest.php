<?php
namespace Models\Reuse;

use Core\Database;
use Core\Model;

class ItemRequest extends Model
{
    protected string $table = 'item_requests';
    protected array  $fillable = [
        'item_id', 'requester_id', 'reason', 'is_disaster_affected',
        'gs_verification_id', 'financial_statement_path', 'status',
    ];

    public const STATUSES = [
        'pending'   => 'Pending',
        'selected'  => 'Selected',
        'rejected'  => 'Not selected',
        'withdrawn' => 'Withdrawn',
    ];

    public function forRequester(int $itemId, int $requesterId): ?array
    {
        return Database::one(
            'SELECT * FROM item_requests
              WHERE item_id = ? AND requester_id = ? AND deleted_at IS NULL
              LIMIT 1',
            [$itemId, $requesterId]
        );
    }

    public function forItem(int $itemId): array
    {
        return Database::all(
            "SELECT r.*, u.full_name AS requester_name, u.email AS requester_email,
                    u.phone AS requester_phone, ct.name AS requester_city,
                    g.letter_path AS gs_letter
               FROM item_requests r
               JOIN users u              ON u.id = r.requester_id
          LEFT JOIN cities ct            ON ct.id = u.city_id
          LEFT JOIN gs_verifications g   ON g.id = r.gs_verification_id
              WHERE r.item_id = ? AND r.deleted_at IS NULL
           ORDER BY (r.is_disaster_affected = 1 AND g.id IS NOT NULL) DESC,
                    r.is_disaster_affected DESC,
                    r.created_at ASC",
            [$itemId]
        );
    }

    public function forRequesterList(int $requesterId): array
    {
        return Database::all(
            "SELECT r.*,
                    i.title, i.status AS item_status, i.donor_id,
                    i.deleted_at AS item_deleted_at,
                    u.full_name AS donor_name,
                    c.name  AS category,
                    ct.name AS city,
                    (SELECT im.id FROM item_images im
                      WHERE im.item_id = i.id
                   ORDER BY im.is_primary DESC, im.id ASC LIMIT 1) AS image_id,
                    f.id     AS feedback_id,
                    f.rating AS feedback_rating
               FROM item_requests r
               JOIN reuse_items i     ON i.id  = r.item_id
               JOIN users u           ON u.id  = i.donor_id
               JOIN item_categories c ON c.id  = i.category_id
               JOIN cities ct         ON ct.id = i.city_id
          LEFT JOIN reuse_feedback f   ON f.item_id      = i.id
                                      AND f.recipient_id = r.requester_id
                                      AND f.deleted_at IS NULL
              WHERE r.requester_id = ? AND r.deleted_at IS NULL
           ORDER BY r.created_at DESC",
            [$requesterId]
        );
    }

    public function pendingCountFor(int $requesterId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM item_requests
              WHERE requester_id = ? AND status = 'pending' AND deleted_at IS NULL",
            [$requesterId]
        );
    }
}
