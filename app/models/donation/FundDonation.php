<?php
namespace Models\Donation;

use Core\Database;
use Core\Model;

class FundDonation extends Model
{
    protected string $table = 'fund_donations';
    protected array  $fillable = [
        'request_id', 'donor_id', 'amount', 'fee', 'is_anonymous', 'status',
    ];

    public function wallFor(int $requestId, int $limit = 20): array
    {
        return Database::all(
            "SELECT f.id, f.amount, f.is_anonymous, f.created_at,
                    CASE WHEN f.is_anonymous = 1 THEN NULL ELSE u.full_name END AS donor
               FROM fund_donations f
          LEFT JOIN users u ON u.id = f.donor_id
              WHERE f.request_id = ? AND f.status = 'paid' AND f.deleted_at IS NULL
           ORDER BY f.created_at DESC
              LIMIT " . (int) $limit,
            [$requestId]
        );
    }

    public function forDonor(int $donorId): array
    {
        return Database::all(
            "SELECT f.id, f.amount, f.fee, f.status, f.created_at,
                    r.id AS request_id, r.title, r.request_type, r.affected_area,
                    r.target_amount, r.collected_amount, r.status AS request_status,
                    u.full_name AS requester
               FROM fund_donations f
               JOIN donation_requests r ON r.id = f.request_id
               JOIN users u             ON u.id = r.requester_id
              WHERE f.donor_id = ? AND f.status = 'paid' AND f.deleted_at IS NULL
           ORDER BY f.created_at DESC",
            [$donorId]
        );
    }

    public function totalFor(int $donorId): float
    {
        return (float) Database::value(
            "SELECT COALESCE(SUM(amount), 0) FROM fund_donations
              WHERE donor_id = ? AND status = 'paid' AND deleted_at IS NULL",
            [$donorId]
        );
    }

    public function countFor(int $requestId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM fund_donations
              WHERE request_id = ? AND status = 'paid' AND deleted_at IS NULL",
            [$requestId]
        );
    }

    public function receiptFor(int $id, int $donorId): ?array
    {
        return Database::one(
            "SELECT f.*, p.receipt_no, p.transaction_ref, p.gateway, p.created_at AS paid_at,
                    r.title, r.affected_area, r.request_type,
                    u.full_name AS requester,
                    d.full_name AS donor_name, d.email AS donor_email, d.phone AS donor_phone
               FROM fund_donations f
          LEFT JOIN payments p          ON p.fund_donation_id = f.id
               JOIN donation_requests r ON r.id = f.request_id
               JOIN users u             ON u.id = r.requester_id
          LEFT JOIN users d             ON d.id = f.donor_id
              WHERE f.id = ? AND f.donor_id = ? AND f.deleted_at IS NULL
              LIMIT 1",
            [$id, $donorId]
        );
    }
}
