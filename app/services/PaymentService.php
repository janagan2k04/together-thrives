<?php
namespace Services;

use Core\Database;
use Models\Donation\FundDonation;
use Models\Donation\Payment;
use Models\Notification;

final class PaymentService
{
    private const FEE_PERCENT = 2.5;

    private FundDonation $donations;
    private Payment $payments;

    public function __construct()
    {
        $this->donations = new FundDonation();
        $this->payments  = new Payment();
    }

    public static function feeOn(float $amount): float
    {
        return round($amount * self::FEE_PERCENT / 100, 2);
    }

    public function charge(array $request, int $donorId, float $amount, bool $anonymous): int
    {
        $fee = self::feeOn($amount);

        return Database::transaction(function () use ($request, $donorId, $amount, $fee, $anonymous) {
            $donationId = $this->donations->create([
                'request_id'   => (int) $request['id'],
                'donor_id'     => $donorId,
                'amount'       => $amount,
                'fee'          => $fee,
                'is_anonymous' => $anonymous ? 1 : 0,
                'status'       => 'paid',
            ]);

            $this->payments->create([
                'fund_donation_id' => $donationId,
                'gateway'          => 'payhere_sandbox',
                'transaction_ref'  => $this->reference(),
                'receipt_no'       => Payment::receiptNo($donationId),
                'amount'           => $amount,
                'status'           => 'success',
                'raw_response'     => json_encode([
                    'sandbox' => true,
                    'note'    => 'No card was collected and no money moved.',
                ], JSON_UNESCAPED_UNICODE),
            ]);

            Database::run(
                'UPDATE donation_requests
                    SET collected_amount = collected_amount + ?, updated_at = NOW()
                  WHERE id = ?',
                [$amount, (int) $request['id']]
            );

            return $donationId;
        });
    }

    public function notifyRequester(array $request, float $amount, bool $anonymous): void
    {
        $who = $anonymous ? 'An anonymous donor' : (auth()['full_name'] ?? 'A donor');

        (new Notification())->create([
            'user_id'  => (int) $request['requester_id'],
            'title'    => 'A donation arrived',
            'body'     => $who . ' gave ' . format_money($amount) . ' to ' . $request['title'] . '.',
            'category' => 'donation',
            'link'     => '/my/donations/' . $request['id'],
        ]);
    }

    public function chargePlatform(int $userId, float $amount): int
    {
        return Database::transaction(function () use ($userId, $amount) {
            $id = $this->payments->create([
                'fund_donation_id' => null,
                'purpose'          => 'platform',
                'user_id'          => $userId,
                'gateway'          => 'payhere_sandbox',
                'transaction_ref'  => $this->reference(),
                'amount'           => $amount,
                'status'           => 'success',
                'raw_response'     => json_encode([
                    'sandbox' => true,
                    'note'    => 'No card was collected and no money moved.',
                ], JSON_UNESCAPED_UNICODE),
            ]);

            Database::run(
                'UPDATE payments SET receipt_no = ? WHERE id = ?',
                [sprintf('TT-SUP-%s-%06d', date('Y'), $id), $id]
            );

            return $id;
        });
    }

    private function reference(): string
    {
        return 'PH-SBX-' . strtoupper(bin2hex(random_bytes(5)));
    }
}
