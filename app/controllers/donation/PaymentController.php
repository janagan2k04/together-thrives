<?php
namespace Controllers\Donation;

use Core\Controller;
use Core\Request;
use Core\Session;
use Models\Donation\DonationRequest;
use Models\Donation\FundDonation;
use Models\Donation\Payment;
use Services\PaymentService;

class PaymentController extends Controller
{
    private PaymentService $payments;

    public function __construct()
    {
        $this->payments = new PaymentService();
    }

    public function checkout(string $id): void
    {
        $request = $this->fundRequestOrFail($id);

        $amount = (int) Request::get('amount', 2500);
        if ($amount < 0) {
            $amount = 0;
        }

        $this->view('donation.checkout', [
            'title'   => 'Secure Payment',
            'request' => $request,
            'amount'  => $amount,
        ]);
    }

    public function pay(string $id): void
    {
        $request = $this->fundRequestOrFail($id);

        $data = $this->validate([
            'amount'    => 'required|integer|min_value:100',
            'full_name' => 'required|max:120',
            'email'     => 'required|email',
            'phone'     => 'required|phone_lk',
            'agree'     => 'accepted',
        ]);

        $donationId = $this->payments->charge(
            $request,
            (int) auth()['id'],
            (float) $data['amount'],
            (bool) Request::post('is_anonymous')
        );

        $this->payments->notifyRequester(
            $request,
            (float) $data['amount'],
            (bool) Request::post('is_anonymous')
        );

        Session::flash('success', 'Thank you - your donation has been recorded.');
        $this->redirect('/donations/receipt/' . $donationId);
    }

    public function receipt(string $id): void
    {
        $row = (new FundDonation())->receiptFor((int) $id, (int) auth()['id']);
        if (!$row) {
            $this->abort(404, 'Receipt not found.');
        }

        $this->view('donation.receipt', [
            'title'   => 'Payment Successful',
            'receipt' => [
                'receipt_no'      => $row['receipt_no'] ?: Payment::receiptNo((int) $row['id']),
                'transaction_ref' => $row['transaction_ref'] ?: '-',
                'paid_at'         => format_date($row['paid_at'] ?? $row['created_at']),
                'method'          => 'Sandbox gateway - no card was charged',
                'donor'           => trim(($row['donor_name'] ?? '') . ' - ' . ($row['donor_phone'] ?? ''), ' -'),
                'donor_email'     => $row['donor_email'] ?? '',
                'donor_first'     => explode(' ', trim((string) $row['donor_name']))[0] ?? '',
                'recipient'       => $row['requester'],
                'request'         => [
                    'id'            => (int) $row['request_id'],
                    'ref'           => 'DR-' . str_pad((string) $row['request_id'], 5, '0', STR_PAD_LEFT),
                    'title'         => $row['title'],
                    'affected_area' => $row['affected_area'],
                ],
                'amount' => (float) $row['amount'],
                'fee'    => (float) $row['fee'],
                'total'  => (float) $row['amount'] + (float) $row['fee'],
            ],
        ]);
    }

    private function fundRequestOrFail(string $id): array
    {
        $request = (new DonationRequest())->findDetail((int) $id);
        if (!$request || !in_array($request['status'], DonationRequest::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Donation request not found.');
        }

        if ($request['request_type'] !== 'funds') {
            $this->abort(404, 'This request does not take monetary donations.');
        }

        if ($request['status'] !== REQUEST_OPEN) {
            Session::flash('error', 'This request has closed and is no longer taking donations.');
            $this->redirect('/donations/' . $request['id']);
        }

        return $request;
    }
}
