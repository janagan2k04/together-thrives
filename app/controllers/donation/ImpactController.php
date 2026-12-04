<?php
namespace Controllers\Donation;

use Core\Controller;
use Core\Database;
use Core\Session;
use Models\Donation\DonationImpact;
use Models\Donation\DonationRequest;
use Models\Notification;
use Services\Audit;

/**
 * The requester publishes what their appeal achieved (FULL-SYSTEM-PLAN Phase 2).
 *
 * Publishing the first outcome closes the request as `fulfilled`: it stays
 * public so donors can read the outcome, but it takes no new pledges or
 * payments. Every donor is told once. Publishing again edits the text without
 * re-notifying anyone.
 */
class ImpactController extends Controller
{
    public function publish(string $id): void
    {
        $requests = new DonationRequest();
        $request  = $requests->findDetail((int) $id, true);
        if (!$request) {
            $this->abort(404, 'Donation request not found.');
        }
        if ((int) $request['requester_id'] !== (int) auth()['id'] && !role_is(ROLE_ADMIN)) {
            $this->abort(403, 'You can only manage your own donation requests.');
        }
        if (!in_array($request['status'], [REQUEST_OPEN, REQUEST_FULFILLED], true)) {
            Session::flash('error', 'Only an approved request can publish an outcome.');
            $this->redirect('/my/donations/' . $request['id']);
        }

        $data = $this->validate([
            'summary'         => 'required|max:' . DonationImpact::MAX_SUMMARY,
            'families_helped' => 'integer|min_value:0',
        ]);

        $impacts  = new DonationImpact();
        $first    = $impacts->forRequest((int) $request['id']) === null;
        $families = ($data['families_helped'] ?? '') !== '' ? (int) $data['families_helped'] : null;

        Database::transaction(function () use ($impacts, $requests, $request, $data, $families, $first) {
            $impacts->publish((int) $request['id'], $families, trim($data['summary']));

            if ($first) {
                $requests->update((int) $request['id'], ['status' => REQUEST_FULFILLED]);

                $notifications = new Notification();
                foreach ($impacts->donorIds((int) $request['id']) as $donorId) {
                    $notifications->create([
                        'user_id'  => $donorId,
                        'title'    => 'See what your donation achieved',
                        'body'     => mb_substr('“' . $request['title'] . '” has published its outcome.', 0, 500),
                        'category' => 'donation',
                        'link'     => '/donations/' . $request['id'],
                    ]);
                }
            }
        });

        Audit::record("Outcome published for donation request {$request['id']}", 'donation_impacts', (int) $request['id']);
        Session::flash('success', $first
            ? 'Outcome published. The request is closed and every donor has been told.'
            : 'Outcome updated.');
        $this->redirect('/my/donations/' . $request['id']);
    }
}
