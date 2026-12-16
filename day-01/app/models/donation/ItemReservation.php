<?php
namespace Models\Donation;

use Core\Database;
use Core\Model;

class ItemReservation extends Model
{
    protected string $table = 'item_reservations';
    protected array  $fillable = [
        'requested_item_id', 'donor_id', 'quantity', 'status', 'confirmed_by', 'confirmed_at',
    ];

    public const STATUSES = [
        'reserved'  => 'Reserved',
        'delivered' => 'Delivered',
        'confirmed' => 'Received',
        'cancelled' => 'Cancelled',
    ];

    public const TONES = [
        'reserved'  => 'amber',
        'delivered' => 'blue',
        'confirmed' => 'green',
        'cancelled' => 'red',
    ];

    public function reserve(int $requestedItemId, int $donorId, int $quantity): int
    {
        return Database::transaction(function () use ($requestedItemId, $donorId, $quantity) {
            $moved = Database::run(
                'UPDATE requested_items
                    SET qty_reserved = qty_reserved + ?
                  WHERE id = ? AND deleted_at IS NULL
                    AND qty_reserved + ? <= qty_required',
                [$quantity, $requestedItemId, $quantity]
            )->rowCount();

            if ($moved === 0) {
                return 0;
            }

            return $this->create([
                'requested_item_id' => $requestedItemId,
                'donor_id'          => $donorId,
                'quantity'          => $quantity,
                'status'            => 'reserved',
            ]);
        });
    }

    public function cancel(int $id, int $donorId): bool
    {
        return (bool) Database::transaction(function () use ($id, $donorId) {
            $moved = Database::run(
                "UPDATE item_reservations
                    SET status = 'cancelled', updated_at = NOW()
                  WHERE id = ? AND donor_id = ? AND status = 'reserved' AND deleted_at IS NULL",
                [$id, $donorId]
            )->rowCount();

            if ($moved === 0) {
                return false;
            }

            $row = Database::one(
                'SELECT requested_item_id, quantity FROM item_reservations WHERE id = ? LIMIT 1',
                [$id]
            );

            Database::run(
                'UPDATE requested_items
                    SET qty_reserved = GREATEST(0, CAST(qty_reserved AS SIGNED) - ?)
                  WHERE id = ?',
                [(int) $row['quantity'], (int) $row['requested_item_id']]
            );

            return true;
        });
    }

    public function forDonorAndRequest(int $donorId, int $requestId): array
    {
        return Database::all(
            "SELECT v.id, v.quantity, v.status, v.created_at, i.item_name, i.unit
               FROM item_reservations v
               JOIN requested_items i ON i.id = v.requested_item_id
              WHERE v.donor_id = ? AND i.request_id = ?
                AND v.deleted_at IS NULL AND v.status <> 'cancelled'
           ORDER BY v.created_at DESC",
            [$donorId, $requestId]
        );
    }

    public function confirm(int $id, int $requesterId): void
    {
        Database::transaction(function () use ($id, $requesterId) {
            $row = Database::one(
                'SELECT * FROM item_reservations WHERE id = ? AND deleted_at IS NULL LIMIT 1',
                [$id]
            );

            if (!$row || $row['status'] === 'confirmed') {
                return;
            }

            Database::run(
                'UPDATE requested_items SET qty_received = qty_received + ? WHERE id = ?',
                [(int) $row['quantity'], (int) $row['requested_item_id']]
            );

            $this->update($id, [
                'status'       => 'confirmed',
                'confirmed_by' => $requesterId,
                'confirmed_at' => date('Y-m-d H:i:s'),
            ]);
        });
    }

    public function findWithRequest(int $id): ?array
    {
        return Database::one(
            'SELECT v.*, i.request_id, i.item_name, i.unit, r.requester_id, r.title
               FROM item_reservations v
               JOIN requested_items i   ON i.id = v.requested_item_id
               JOIN donation_requests r ON r.id = i.request_id
              WHERE v.id = ? AND v.deleted_at IS NULL
              LIMIT 1',
            [$id]
        );
    }

    public function forRequest(int $requestId): array
    {
        return Database::all(
            "SELECT v.id, v.quantity, v.status, v.created_at,
                    i.item_name, i.unit,
                    u.id AS donor_id, u.full_name AS donor
               FROM item_reservations v
               JOIN requested_items i ON i.id = v.requested_item_id
               JOIN users u           ON u.id = v.donor_id
              WHERE i.request_id = ? AND v.deleted_at IS NULL AND v.status <> 'cancelled'
           ORDER BY v.created_at DESC",
            [$requestId]
        );
    }

    public function forDonor(int $donorId): array
    {
        return Database::all(
            "SELECT v.id, v.quantity, v.status, v.created_at,
                    i.item_name, i.unit,
                    r.id AS request_id, r.title, r.request_type, r.affected_area,
                    r.status AS request_status,
                    u.full_name AS requester
               FROM item_reservations v
               JOIN requested_items i   ON i.id = v.requested_item_id
               JOIN donation_requests r ON r.id = i.request_id
               JOIN users u             ON u.id = r.requester_id
              WHERE v.donor_id = ? AND v.deleted_at IS NULL AND v.status <> 'cancelled'
           ORDER BY v.created_at DESC",
            [$donorId]
        );
    }

    public function requestCountFor(int $donorId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM (
                 SELECT i.request_id
                   FROM item_reservations v
                   JOIN requested_items i ON i.id = v.requested_item_id
                  WHERE v.donor_id = ? AND v.deleted_at IS NULL AND v.status <> 'cancelled'
                 UNION
                 SELECT f.request_id
                   FROM fund_donations f
                  WHERE f.donor_id = ? AND f.deleted_at IS NULL AND f.status = 'paid'
             ) AS supported",
            [$donorId, $donorId]
        );
    }

    public function itemCountFor(int $donorId): int
    {
        return (int) Database::value(
            "SELECT COALESCE(SUM(quantity), 0) FROM item_reservations
              WHERE donor_id = ? AND deleted_at IS NULL AND status <> 'cancelled'",
            [$donorId]
        );
    }
}
