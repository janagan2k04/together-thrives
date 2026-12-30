<?php
namespace Models\Blood;

use Core\Database;
use Core\Model;

class DonationRecord extends Model
{
    protected string $table = 'blood_donation_records';
    protected array  $fillable = ['donor_id', 'campaign_id', 'donated_at', 'units'];

    public const MONTHS_BETWEEN_DONATIONS = 4;

    public function forDonor(int $donorId): array
    {
        return Database::all(
            "SELECT d.id, d.donated_at, d.units, d.campaign_id,
                    c.title AS camp,
                    ct.name AS city,
                    u.full_name AS organiser
               FROM blood_donation_records d
          LEFT JOIN blood_campaigns c ON c.id = d.campaign_id
          LEFT JOIN cities ct         ON ct.id = c.city_id
          LEFT JOIN users u           ON u.id = c.organizer_id
              WHERE d.donor_id = ? AND d.deleted_at IS NULL
           ORDER BY d.donated_at DESC, d.id DESC",
            [$donorId]
        );
    }

    public function forCampaign(int $campaignId): array
    {
        return Database::all(
            'SELECT d.*, u.full_name, u.blood_group
               FROM blood_donation_records d
               JOIN users u ON u.id = d.donor_id
              WHERE d.campaign_id = ? AND d.deleted_at IS NULL
           ORDER BY d.donated_at DESC',
            [$campaignId]
        );
    }

    public function hasDonatedAt(int $donorId, int $campaignId): bool
    {
        return (bool) Database::value(
            'SELECT COUNT(*) FROM blood_donation_records
              WHERE donor_id = ? AND campaign_id = ? AND deleted_at IS NULL',
            [$donorId, $campaignId]
        );
    }

    public function countFor(int $donorId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM blood_donation_records
              WHERE donor_id = ? AND deleted_at IS NULL',
            [$donorId]
        );
    }

    public function campCountFor(int $donorId): int
    {
        return (int) Database::value(
            'SELECT COUNT(DISTINCT campaign_id) FROM blood_donation_records
              WHERE donor_id = ? AND campaign_id IS NOT NULL AND deleted_at IS NULL',
            [$donorId]
        );
    }

    public function unitsFor(int $donorId): float
    {
        return (float) Database::value(
            'SELECT COALESCE(SUM(units), 0) FROM blood_donation_records
              WHERE donor_id = ? AND deleted_at IS NULL',
            [$donorId]
        );
    }

    public function lastDonationDate(int $donorId): ?string
    {
        $date = Database::value(
            'SELECT MAX(donated_at) FROM blood_donation_records
              WHERE donor_id = ? AND deleted_at IS NULL',
            [$donorId]
        );

        return $date ?: null;
    }

    public function eligibleAgainOn(int $donorId): ?string
    {
        $last = $this->lastDonationDate($donorId);
        if (!$last) {
            return null;
        }

        return date('Y-m-d', strtotime($last . ' +' . self::MONTHS_BETWEEN_DONATIONS . ' months'));
    }
}
