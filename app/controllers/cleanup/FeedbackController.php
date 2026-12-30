<?php
namespace Controllers\Cleanup;

use Core\Controller;
use Core\Request;
use Core\Session;
use Models\Cleanup\CleanupEvent;
use Models\Cleanup\EventFeedback;
use Models\Cleanup\EventRegistration;

class FeedbackController extends Controller
{
    private CleanupEvent $events;
    private EventFeedback $feedback;
    private EventRegistration $registrations;

    public function __construct()
    {
        $this->events        = new CleanupEvent();
        $this->feedback      = new EventFeedback();
        $this->registrations = new EventRegistration();
    }

    public function form(string $id): void
    {
        $event = $this->attendedOrFail($id);

        $this->view('cleanup.feedback', [
            'title'    => 'Volunteer Feedback',
            'event'    => $event,
            'existing' => $this->feedback->forUserAndEvent((int) auth()['id'], (int) $event['id']),
        ]);
    }

    public function store(string $id): void
    {
        $event  = $this->attendedOrFail($id);
        $userId = (int) auth()['id'];

        $data = $this->validate([
            'rating'        => 'required|integer|min_value:1',
            'safety_rating' => 'integer|min_value:1',
            'comment'       => 'max:500',
        ]);

        $row = [
            'rating'        => (int) $data['rating'],
            'safety_rating' => $data['safety_rating'] !== '' ? (int) $data['safety_rating'] : null,
            'comment'       => $data['comment'] !== '' ? $data['comment'] : null,
            'is_anonymous'  => Request::post('is_anonymous') ? 1 : 0,
        ];

        $existing = $this->feedback->forUserAndEvent($userId, (int) $event['id']);
        if ($existing) {
            $this->feedback->updateRating((int) $existing['id'], $row);
            Session::flash('success', 'Your feedback has been updated.');
        } else {
            $this->feedback->create($row + [
                'event_id' => (int) $event['id'],
                'user_id'  => $userId,
            ]);
            Session::flash('success', 'Thank you - your feedback has been sent to the organiser.');
        }

        $this->redirect('/my/activities');
    }

    private function attendedOrFail(string $id): array
    {
        $event = $this->events->findDetail((int) $id);
        if (!$event || !in_array($event['status'], CleanupEvent::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Cleanup campaign not found.');
        }

        $registration = $this->registrations->forUserAndEvent((int) auth()['id'], (int) $event['id']);
        if (!$registration) {
            $this->abort(404, 'Cleanup campaign not found.');
        }

        return $event;
    }
}

