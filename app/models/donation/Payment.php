<?php
namespace Models\Donation;

use Core\Database;
use Core\Model;

class Payment extends Model
{
    protected string $table = 'payments';
    protected array  $fillable = [
        'fund_donation_id', 'gateway', 'transaction_ref', 'receipt_no',
        'amount', 'status', 'raw_response',
        'purpose', 'user_id',
    ];
    protected bool $softDelete = false;

    public function platformReceipt(int $id, int $userId): ?array
    {
        return Database::one(
            "SELECT p.*, u.full_name, u.email
               FROM payments p JOIN users u ON u.id = p.user_id
              WHERE p.id = ? AND p.purpose = 'platform' AND p.user_id = ? AND p.status = 'success'
              LIMIT 1",
            [$id, $userId]
        ) ?: null;
    }

    public function platformFor(int $userId): array
    {
        return Database::all(
            "SELECT id, receipt_no, amount, created_at FROM payments
              WHERE purpose = 'platform' AND user_id = ? AND status = 'success'
           ORDER BY id DESC",
            [$userId]
        );
    }

    public function platformAll(): array
    {
        return Database::all(
            "SELECT p.id, p.user_id, p.amount, p.receipt_no, p.transaction_ref, p.created_at,
                    u.full_name, u.email, u.role
               FROM payments p JOIN users u ON u.id = p.user_id
              WHERE p.purpose = 'platform' AND p.status = 'success'
           ORDER BY p.id DESC"
        );
    }

    public function platformByDonor(): array
    {
        return Database::all(
            "SELECT u.id AS user_id, u.full_name, u.email, u.role,
                    COUNT(*) AS donations, SUM(p.amount) AS amount, MAX(p.created_at) AS last_at
               FROM payments p JOIN users u ON u.id = p.user_id
              WHERE p.purpose = 'platform' AND p.status = 'success'
           GROUP BY u.id, u.full_name, u.email, u.role
           ORDER BY amount DESC, u.full_name ASC"
        );
    }

    public function platformTotals(): array
    {
        $row = Database::one(
            "SELECT COALESCE(SUM(amount), 0) AS amount, COUNT(*) AS donations,
                    COUNT(DISTINCT user_id) AS donors
               FROM payments
              WHERE purpose = 'platform' AND status = 'success' AND user_id IS NOT NULL"
        );

        return [
            'amount'    => (float) ($row['amount'] ?? 0),
            'donations' => (int) ($row['donations'] ?? 0),
            'donors'    => (int) ($row['donors'] ?? 0),
        ];
    }

    public function forDonation(int $fundDonationId): ?array
    {
        return Database::one(
            'SELECT * FROM payments WHERE fund_donation_id = ? ORDER BY id DESC LIMIT 1',
            [$fundDonationId]
        );
    }

    public static function receiptNo(int $fundDonationId): string
    {
        return sprintf('TT-RCPT-%s-%06d', date('Y'), $fundDonationId);
    }
}
