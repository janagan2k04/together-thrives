<?php
namespace Models\Donation;

use Core\Database;
use Core\Model;

/**
 * A relief request's published outcome - one row per request (FR-doc: "publish
 * campaign outcome reports", "update post-donation impact information", "view
 * donation impact information").
 *
 * In the frozen schema since week 1 with no writer until 2026-10. The
 * requester writes the summary and how many families were helped - the one
 * figure only they can know. What was received is not stored here: it is read
 * from `requested_items.qty_received` and `collected_amount` wherever the
 * outcome is shown, so it can never disagree with the request.
 *
 * No `updated_at` and no `deleted_at`, so neither the inherited update() nor
 * soft delete can be used. publish() upserts on the UNIQUE `request_id`.
 */
class DonationImpact extends Model
{
    protected string $table = 'donation_impacts';
    protected array  $fillable = ['request_id', 'families_helped', 'summary', 'published_at'];
    protected bool   $softDelete = false;

    public const MAX_SUMMARY = 2000;

    public function forRequest(int $requestId): ?array
    {
        return Database::one('SELECT * FROM donation_impacts WHERE request_id = ? LIMIT 1', [$requestId]) ?: null;
    }

    public function publish(int $requestId, ?int $families, string $summary): void
    {
        Database::run(
            "INSERT INTO donation_impacts (request_id, families_helped, summary, published_at)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE families_helped = VALUES(families_helped), summary = VALUES(summary)",
            [$requestId, $families, $summary]
        );
    }

    /** Everyone who gave to a request: a live pledge of goods, or a paid gift. */
    public function donorIds(int $requestId): array
    {
        return array_map('intval', array_column(Database::all(
            "SELECT DISTINCT r.donor_id AS id
               FROM item_reservations r
               JOIN requested_items i ON i.id = r.requested_item_id
              WHERE i.request_id = ? AND r.status <> 'cancelled' AND r.deleted_at IS NULL
             UNION
             SELECT DISTINCT f.donor_id FROM fund_donations f
              WHERE f.request_id = ? AND f.status = 'paid' AND f.donor_id IS NOT NULL AND f.deleted_at IS NULL",
            [$requestId, $requestId]
        ), 'id'));
    }
}
