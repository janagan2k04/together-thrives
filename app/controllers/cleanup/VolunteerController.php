<?php
namespace Controllers\Cleanup;

use Core\Controller;
use Core\Request;
use Core\Session;
use Models\Cleanup\Attendance;
use Models\Cleanup\CleanupEvent;
use Models\Cleanup\EventRegistration;
use Models\Notification;
use Services\Nic;

class VolunteerController extends Controller
{
    private CleanupEvent $events;
    private EventRegistration $registrations;

    public function __construct()
    {
        $this->events        = new CleanupEvent();
        $this->registrations = new EventRegistration();
    }

    public function form(string $id): void
    {
        $event = $this->joinableOrFail($id);

        if ($this->registrations->alreadyJoined((int) auth()['id'], (int) $event['id'])) {
            Session::flash('info', 'You have already signed up for this campaign.');
            $this->redirect('/cleanup/' . $id);
        }

        $this->view('cleanup.join', [
            'title' => 'Join ' . $event['title'],
            'event' => $event,
        ]);
    }

    public function join(string $id): void
    {
        $event  = $this->joinableOrFail($id);
        $userId = (int) auth()['id'];

        if ($this->registrations->alreadyJoined($userId, (int) $event['id'])) {
            Session::flash('info', 'You have already signed up for this campaign.');
            $this->redirect('/cleanup/' . $id);
        }

        $limit = (int) $event['volunteer_limit'];
        if ($limit > 0 && $this->registrations->countFor((int) $event['id']) >= $limit) {
            Session::flash('error', 'This campaign is full - all ' . $limit . ' places are taken.');
            $this->redirect('/cleanup/' . $id);
        }

        $data = $this->validate([
            'full_name'               => 'required|max:120',
            'nic'                     => 'required|nic_lk',
            'phone'                   => 'required|phone_lk',
            'email'                   => 'required|email',
            'emergency_contact_name'  => 'required|max:120',
            'emergency_contact_phone' => 'required|phone_lk',
            'skills'                  => 'max:255',
        ]);

        if ($problem = Nic::problem($data['nic'])) {
            Session::flashInput(Request::all(), ['nic' => [$problem]]);
            Session::flash('error', 'Please correct the highlighted fields.');
            $this->back();
        }

        $skills = trim((string) ($data['skills'] ?? ''));

        $row = [
            'emergency_contact_name'  => $data['emergency_contact_name'],
            'emergency_contact_phone' => $data['emergency_contact_phone'],
            'skills'                  => $skills !== '' ? $skills : null,
            'attend_dates'            => $this->attendDatesOrBounce($event),
            'status'                  => 'pending',
        ];

        $existing = $this->registrations->forUserAndEvent($userId, (int) $event['id']);

        if ($existing) {
            $this->registrations->update((int) $existing['id'], $row + ['work_area_id' => null]);
        } else {
            $this->registrations->create($row + [
                'event_id' => (int) $event['id'],
                'user_id'  => $userId,
            ]);
        }

        $this->notifyOrganiser($event);

        Session::flash('success', 'You are signed up. The organiser confirms volunteers before '
            . 'the day, and you can see your place under My Activities.');
        $this->redirect('/cleanup/' . $id);
    }

    public function leave(string $id): void
    {
        $event  = $this->events->findDetail((int) $id);
        if (!$event || !in_array($event['status'], CleanupEvent::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Cleanup campaign not found.');
        }

        $registration = $this->registrations->forUserAndEvent((int) auth()['id'], (int) $event['id']);

        if (!$registration || $registration['status'] === 'cancelled') {
            Session::flash('info', 'You are not signed up for this campaign.');
            $this->redirect('/cleanup/' . $id);
        }

        $attendance = (new Attendance())->forRegistration((int) $registration['id']);
        if ($attendance && $attendance['checked_in_at'] !== null) {
            Session::flash('error', 'You have already been checked in at this campaign, so your '
                . 'place cannot be given up. Speak to the organiser.');
            $this->redirect('/cleanup/' . $id);
        }

        $this->registrations->update((int) $registration['id'], ['status' => 'cancelled']);
        (new \Services\MessagingService())->leaveGroup('cleanup', (int) $event['id'], (int) auth()['id']);

        $this->notifyOrganiserOfLeaving($event);

        Session::flash('success', 'You have left this campaign. Your place has been given back, '
            . 'and you can sign up again while there is still room.');

        $this->redirect(Request::post('from') === 'activities'
            ? '/my/activities'
            : '/cleanup/' . $id);
    }

    private function attendDatesOrBounce(array $event): ?string
    {
        if (!CleanupEvent::isMultiDay($event)) {
            return null;
        }

        $posted = Request::post('attend_dates');
        $posted = is_array($posted) ? array_map('strval', $posted) : [];
        $valid  = array_intersect(CleanupEvent::dates($event), $posted);

        if (!$valid) {
            Session::flashInput(Request::all(), [
                'attend_dates' => ['Choose at least one day you can come.'],
            ]);
            Session::flash('error', 'Please correct the highlighted fields.');
            $this->back();
        }

        return EventRegistration::packDates($valid);
    }

    private function notifyOrganiser(array $event): void
    {
        if (empty($event['organiser_user_id'])) {
            return;
        }

        (new Notification())->create([
            'user_id'  => (int) $event['organiser_user_id'],
            'title'    => 'New volunteer registration',
            'body'     => (auth()['full_name'] ?? 'A volunteer') . ' signed up for '
                          . $event['title'] . '. They are waiting for your approval.',
            'category' => 'volunteer',
            'link'     => '/org/cleanup/' . $event['id'] . '/volunteers',
        ]);
    }

    private function notifyOrganiserOfLeaving(array $event): void
    {
        if (empty($event['organiser_user_id'])) {
            return;
        }

        (new Notification())->create([
            'user_id'  => (int) $event['organiser_user_id'],
            'title'    => 'A volunteer withdrew',
            'body'     => (auth()['full_name'] ?? 'A volunteer') . ' left ' . $event['title']
                          . '. Their place is open again.',
            'category' => 'volunteer',
            'link'     => '/org/cleanup/' . $event['id'] . '/volunteers',
        ]);
    }

    private function joinableOrFail(string $id): array
    {
        $event = $this->events->findDetail((int) $id);
        if (!$event || !in_array($event['status'], CleanupEvent::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Cleanup campaign not found.');
        }

        if ($event['status'] === EVENT_COMPLETED) {
            Session::flash('error', 'That campaign has already finished.');
            $this->redirect('/cleanup/' . $id);
        }

        return $event;
    }
}
