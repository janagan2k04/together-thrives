<?php
namespace Services;

use Core\Database;
use Core\FileUploader;
use Models\Notification;
use Models\Reuse\DistributionCooldown;
use Models\Reuse\GsVerification;
use Models\Reuse\ItemRequest;
use Models\Reuse\ReuseFeedback;
use Models\Reuse\ReuseItem;

class ItemRequestService
{
    private ReuseItem            $items;
    private ItemRequest          $requests;
    private GsVerification       $gsLetters;
    private DistributionCooldown $cooldowns;
    private Notification         $notifications;
    private ReuseFeedback        $feedback;

    public function __construct()
    {
        $this->items         = new ReuseItem();
        $this->requests      = new ItemRequest();
        $this->gsLetters     = new GsVerification();
        $this->cooldowns     = new DistributionCooldown();
        $this->notifications = new Notification();
        $this->feedback      = new ReuseFeedback();
    }

    public function blockedReason(array $item, int $requesterId): ?string
    {
        if ((int) $item['donor_id'] === $requesterId) {
            return 'This is your own listing.';
        }
        if ($item['status'] !== ITEM_AVAILABLE) {
            return 'This item is no longer open to requests.';
        }
        if ($this->requests->forRequester((int) $item['id'], $requesterId)) {
            return 'You have already requested this item.';
        }
        if ($this->cooldowns->active($requesterId, (int) $item['category_id'])) {
            return 'You recently received an item in this category. '
                 . 'Please wait until your cooldown ends so others get a turn.';
        }
        return null;
    }

    public function create(array $item, int $requesterId, array $data, ?array $gsLetter): int
    {
        $disasterAffected = !empty($data['is_disaster_affected']);

        $letterPath = ($disasterAffected && $gsLetter)
            ? FileUploader::store($gsLetter, 'gs-letters', ['pdf', 'jpg', 'png'], 5)
            : null;

        try {
            return Database::transaction(function () use ($item, $requesterId, $data, $disasterAffected, $letterPath) {
                $gsId = null;
                if ($letterPath !== null) {
                    $gsId = $this->gsLetters->create([
                        'user_id'     => $requesterId,
                        'letter_path' => $letterPath,
                        'status'      => MOD_PENDING,
                    ]);
                }

                $requestId = $this->requests->create([
                    'item_id'              => (int) $item['id'],
                    'requester_id'         => $requesterId,
                    'reason'               => ($data['reason'] ?? '') ?: null,
                    'is_disaster_affected' => $disasterAffected ? 1 : 0,
                    'gs_verification_id'   => $gsId,
                    'status'               => 'pending',
                ]);

                $this->notifications->create([
                    'user_id'  => (int) $item['donor_id'],
                    'title'    => 'New request for your item',
                    'body'     => 'Someone has asked for “' . $item['title'] . '”.',
                    'category' => 'donation',
                    'link'     => '/my/reuse/' . $item['id'] . '/requests',
                ]);

                Audit::record("Request {$requestId} raised by user {$requesterId} for item {$item['id']}");
                return $requestId;
            });
        } catch (\Throwable $e) {
            FileUploader::delete($letterPath);
            throw $e;
        }
    }

    public function select(array $item, array $request): void
    {
        Database::transaction(function () use ($item, $request) {
            $this->setStatus((int) $request['id'], 'selected');

            foreach ($this->requests->forItem((int) $item['id']) as $other) {
                if ((int) $other['id'] !== (int) $request['id'] && $other['status'] === 'pending') {
                    $this->setStatus((int) $other['id'], 'rejected');
                    $this->notify(
                        (int) $other['requester_id'],
                        'Item given to someone else',
                        '“' . $item['title'] . '” has gone to another requester.',
                        '/reuse/' . $item['id']
                    );
                }
            }

            $this->items->update((int) $item['id'], ['status' => ITEM_RESERVED]);

            $this->notify(
                (int) $request['requester_id'],
                'Your request was accepted',
                'The donor has selected you for “' . $item['title'] . '”. Arrange pickup with the donor.',
                '/reuse/' . $item['id']
            );
        });

        Audit::record("Request {$request['id']} selected for item {$item['id']}");
    }

    public function reject(array $item, array $request): void
    {
        Database::transaction(function () use ($item, $request) {
            $this->setStatus((int) $request['id'], 'rejected');
            $this->notify(
                (int) $request['requester_id'],
                'Request not selected',
                'The donor could not accept your request for “' . $item['title'] . '”.',
                '/reuse/' . $item['id']
            );
        });
    }

    public function markDonated(array $item, array $request): void
    {
        $this->complete($item, $request);

        $this->notify(
            (int) $request['requester_id'],
            'Donation completed',
            'The donor marked “' . $item['title'] . '” as handed over. '
            . 'A ' . DistributionCooldown::WEEKS . '-week cooldown now applies to this category.',
            '/reuse/' . $item['id']
        );

        Audit::record("Item {$item['id']} handed over to user {$request['requester_id']}");
    }

    public function markReceived(array $item, array $request): void
    {
        $this->complete($item, $request);

        $this->notify(
            (int) $item['donor_id'],
            'Your donation was received',
            'The recipient confirmed they collected “' . $item['title'] . '”.',
            '/my/reuse/' . $item['id'] . '/requests'
        );

        Audit::record("Item {$item['id']} confirmed received by user {$request['requester_id']}");
    }

    private function complete(array $item, array $request): void
    {
        Database::transaction(function () use ($item, $request) {
            $this->items->update((int) $item['id'], ['status' => ITEM_DONATED]);
            $this->cooldowns->start((int) $request['requester_id'], (int) $item['category_id']);
        });
    }

    public function receiptBlockedReason(array $item, array $request, int $recipientId): ?string
    {
        if ((int) $request['requester_id'] !== $recipientId) {
            return 'You can only confirm a donation you were selected for.';
        }
        if ($request['status'] !== 'selected') {
            return 'This request was not the one the donor selected.';
        }
        if ($item['status'] === ITEM_DONATED) {
            return 'This donation is already marked as complete.';
        }
        if ($item['status'] !== ITEM_RESERVED) {
            return 'This listing is not being held for you.';
        }
        return null;
    }

    public function feedbackBlockedReason(array $item, array $request, int $recipientId): ?string
    {
        if ((int) $request['requester_id'] !== $recipientId) {
            return 'You can only review a donation you received.';
        }
        if ($request['status'] !== 'selected') {
            return 'This request was not the one the donor selected.';
        }
        if ($item['status'] !== ITEM_DONATED) {
            return 'You can review this donation once the donor marks it as handed over.';
        }
        if ($this->feedback->existsFor((int) $item['id'], $recipientId)) {
            return 'You have already reviewed this donation.';
        }
        return null;
    }

    public function leaveFeedback(array $item, int $recipientId, int $rating, ?string $comment): void
    {
        Database::transaction(function () use ($item, $recipientId, $rating, $comment) {
            $this->feedback->create([
                'item_id'      => (int) $item['id'],
                'recipient_id' => $recipientId,
                'rating'       => $rating,
                'comment'      => $comment ?: null,
            ]);

            $this->notify(
                (int) $item['donor_id'],
                'You received a review',
                'A recipient rated your donation of “' . $item['title'] . '” '
                . $rating . ' out of 5.',
                '/reuse/donor/' . $item['donor_id']
            );
        });

        Audit::record("Feedback {$rating}/5 left by user {$recipientId} on item {$item['id']}");
    }

    private function setStatus(int $requestId, string $status): void
    {
        $this->requests->update($requestId, ['status' => $status]);
    }

    private function notify(int $userId, string $title, string $body, string $link, string $category = 'donation'): void
    {
        $this->notifications->create([
            'user_id'  => $userId,
            'title'    => $title,
            'body'     => $body,
            'category' => $category,
            'link'     => $link,
        ]);
    }
}
