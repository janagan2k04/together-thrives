<?php
namespace Controllers\Reuse;

use Core\Controller;
use Core\Session;
use Models\Conversation;
use Models\Message;
use Models\Reuse\ItemRequest;
use Models\Reuse\ReuseItem;
use Services\MessagingService;

class ItemMessageController extends Controller
{
    private ReuseItem        $items;
    private ItemRequest      $requests;
    private Conversation     $conversations;
    private Message          $messages;
    private MessagingService $messaging;

    public function __construct()
    {
        $this->items         = new ReuseItem();
        $this->requests      = new ItemRequest();
        $this->conversations = new Conversation();
        $this->messages      = new Message();
        $this->messaging     = new MessagingService();
    }

    public function show(string $requestId): void
    {
        [$item, $request, $otherId] = $this->partyOrFail((int) $requestId);

        $conversationId = $this->messaging->openDirect(
            'reuse',
            (int) $request['id'],
            (int) auth()['id'],
            $otherId,
            $item['title']
        );

        $this->conversations->markRead($conversationId, (int) auth()['id']);

        $this->view('reuse.messages', [
            'title'    => 'Messages about ' . $item['title'],
            'item'     => $item,
            'request'  => $request,
            'other'    => $this->conversations->otherMember($conversationId, (int) auth()['id']),
            'messages' => $this->messages->forConversation($conversationId),
            'meId'     => (int) auth()['id'],
        ]);
    }

    public function send(string $requestId): void
    {
        [$item, $request, $otherId] = $this->partyOrFail((int) $requestId);

        $data = $this->validate(['body' => 'required|max:2000']);

        $conversationId = $this->messaging->openDirect(
            'reuse',
            (int) $request['id'],
            (int) auth()['id'],
            $otherId,
            $item['title']
        );

        $this->messaging->send(
            ['id' => $conversationId],
            (int) auth()['id'],
            trim($data['body']),
            '/reuse/requests/' . (int) $requestId . '/messages'
        );

        $this->redirect('/reuse/requests/' . (int) $requestId . '/messages');
    }

    private function partyOrFail(int $requestId): array
    {
        $request = $this->requests->find($requestId);
        if (!$request) {
            $this->abort(404, 'Request not found.');
        }

        $item = $this->items->findAny((int) $request['item_id']);
        if (!$item) {
            $this->abort(404, 'Listing not found.');
        }

        $me        = (int) auth()['id'];
        $donorId   = (int) $item['donor_id'];
        $requester = (int) $request['requester_id'];

        if ($me === $donorId) {
            return [$item, $request, $requester];
        }
        if ($me === $requester) {
            return [$item, $request, $donorId];
        }

        $this->abort(403, 'This conversation is between the donor and the requester.');
    }
}
