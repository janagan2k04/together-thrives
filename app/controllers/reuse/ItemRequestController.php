<?php
namespace Controllers\Reuse;

use Controllers\FileController;
use Core\Controller;
use Core\Request;
use Core\Session;
use Models\Reuse\ItemImage;
use Models\Reuse\ItemRequest;
use Models\Reuse\ReuseItem;
use Services\ItemRequestService;

class ItemRequestController extends Controller
{
    private ReuseItem          $items;
    private ItemRequest        $requests;
    private ItemImage          $images;
    private ItemRequestService $service;

    public function __construct()
    {
        $this->items    = new ReuseItem();
        $this->requests = new ItemRequest();
        $this->images   = new ItemImage();
        $this->service  = new ItemRequestService();
    }

    public function store(string $itemId): void
    {
        $item = $this->items->findDetail((int) $itemId);
        if (!$item) {
            $this->abort(404, 'That listing is no longer available.');
        }

        $requesterId = (int) auth()['id'];

        if ($reason = $this->service->blockedReason($item, $requesterId)) {
            Session::flash('error', $reason);
            $this->redirect('/reuse/' . $item['id']);
        }

        $data = $this->validate([
            'reason'               => 'max:1000',
            'is_disaster_affected' => 'in:0,1',
        ]);

        $letter = Request::file('gs_letter');

        if (!empty($data['is_disaster_affected']) && !$letter) {
            $message = 'Attach your Grama Niladhari letter to ask for disaster-affected priority.';
            Session::flashInput($data, ['gs_letter' => [$message]]);
            Session::flash('error', $message);
            $this->redirect('/reuse/' . $item['id']);
        }

        try {
            $this->service->create($item, $requesterId, $data, $letter);
        } catch (\RuntimeException $e) {
            Session::flashInput($data, ['gs_letter' => [$e->getMessage()]]);
            Session::flash('error', $e->getMessage());
            $this->redirect('/reuse/' . $item['id']);
        }

        Session::flash('success', 'Request sent. The donor will be in touch.');
        $this->redirect('/reuse/' . $item['id']);
    }

    public function feedback(string $requestId): void
    {
        $request = $this->requests->find((int) $requestId);
        if (!$request) {
            $this->abort(404, 'Request not found.');
        }

        $item = $this->items->findAny((int) $request['item_id']);
        if (!$item) {
            $this->abort(404, 'Listing not found.');
        }

        $recipientId = (int) auth()['id'];

        if ($reason = $this->service->feedbackBlockedReason($item, $request, $recipientId)) {
            Session::flash('error', $reason);
            $this->redirect('/my/activities');
        }

        $data = $this->validate([
            'rating'  => 'required|in:1,2,3,4,5',
            'comment' => 'max:500',
        ]);

        $this->service->leaveFeedback(
            $item,
            $recipientId,
            (int) $data['rating'],
            $data['comment'] ?? null
        );

        Session::flash('success', 'Thank you - your review is now on the donor’s profile.');
        $this->redirect('/my/activities');
    }

    public function received(string $requestId): void
    {
        $request = $this->requests->find((int) $requestId);
        if (!$request) {
            $this->abort(404, 'Request not found.');
        }

        $item = $this->items->findAny((int) $request['item_id']);
        if (!$item) {
            $this->abort(404, 'Listing not found.');
        }

        $recipientId = (int) auth()['id'];

        if ($reason = $this->service->receiptBlockedReason($item, $request, $recipientId)) {
            Session::flash('error', $reason);
            $this->redirect('/my/activities');
        }

        $this->service->markReceived($item, $request);

        Session::flash('success', 'Thank you - the donation is marked as complete. '
            . 'You can leave the donor a review below.');
        $this->redirect('/my/activities');
    }

    public function index(string $itemId): void
    {
        $item = $this->ownedOrFail((int) $itemId);

        $this->view('reuse.requests', [
            'title'    => 'Requests for ' . $item['title'],
            'item'     => $item,
            'requests' => $this->requests->forItem((int) $item['id']),
            'cover'    => $this->images->primaryFor((int) $item['id']),
        ]);
    }

    public function select(string $requestId): void
    {
        [$item, $request] = $this->pendingPairOrFail((int) $requestId);
        $this->deciderOrFail($item);

        $this->service->select($item, $request);

        Session::flash('success', 'Recipient selected. The item is now reserved for them.');
        $this->redirect('/my/reuse/' . $item['id'] . '/requests');
    }

    public function reject(string $requestId): void
    {
        [$item, $request] = $this->pendingPairOrFail((int) $requestId);
        $this->deciderOrFail($item);

        $this->service->reject($item, $request);

        Session::flash('success', 'Request turned down.');
        $this->redirect('/my/reuse/' . $item['id'] . '/requests');
    }

    public function handover(string $requestId): void
    {
        [$item, $request] = $this->pairOrFail((int) $requestId);

        if ($request['status'] !== 'selected') {
            Session::flash('error', 'Select a recipient before marking the item as handed over.');
            $this->redirect('/my/reuse/' . $item['id'] . '/requests');
        }

        $this->service->markDonated($item, $request);

        Session::flash('success', 'Marked as donated. Thank you for giving it a second life.');
        $this->redirect('/my/reuse/' . $item['id'] . '/requests');
    }

    private function deciderOrFail(array $item): void
    {
        if ($item['status'] !== ITEM_AVAILABLE || $item['deleted_at'] !== null) {
            Session::flash('error', 'This listing is no longer open to requests.');
            $this->redirect('/my/reuse/' . $item['id'] . '/requests');
        }
    }

    private function ownedOrFail(int $itemId): array
    {
        $item = $this->items->findAny($itemId);
        if (!$item) {
            $this->abort(404, 'Listing not found.');
        }
        if ((int) $item['donor_id'] !== (int) auth()['id']) {
            $this->abort(403, 'You can only manage requests for your own listings.');
        }
        return $item;
    }

    private function pairOrFail(int $requestId): array
    {
        $request = $this->requests->find($requestId);
        if (!$request) {
            $this->abort(404, 'Request not found.');
        }
        return [$this->ownedOrFail((int) $request['item_id']), $request];
    }

    private function pendingPairOrFail(int $requestId): array
    {
        [$item, $request] = $this->pairOrFail($requestId);

        if ($request['status'] !== 'pending') {
            Session::flash('error', 'That request has already been answered.');
            $this->redirect('/my/reuse/' . $item['id'] . '/requests');
        }
        return [$item, $request];
    }

    public function letter(string $requestId): void
    {
        $request = $this->requests->find((int) $requestId);
        if (!$request || empty($request['gs_verification_id'])) {
            $this->abort(404);
        }

        $item = $this->items->findAny((int) $request['item_id']);
        $mayRead = (int) $request['requester_id'] === (int) auth()['id']
            || ($item && (int) $item['donor_id'] === (int) auth()['id']);

        if (!$mayRead) {
            $this->abort(403, 'You do not have permission to view this letter.');
        }

        $letter = (new \Models\Reuse\GsVerification())->find((int) $request['gs_verification_id']);
        if (!$letter) {
            $this->abort(404);
        }

        (new FileController())->stream($letter['letter_path']);
    }
}
