<?php
namespace Controllers\Blood;

use Core\Controller;
use Core\Session;
use Models\Blood\BloodCampaign;
use Models\Blood\CriticalRequest;
use Models\Blood\ScreeningResponse;
use Models\City;

class CriticalRequestController extends Controller
{
    private CriticalRequest $requests;

    public function __construct()
    {
        $this->requests = new CriticalRequest();
    }

    public function create(): void
    {
        $bank = role_is(ROLE_BLOOD_BANK, ROLE_ORGANIZATION);

        $this->view('blood.critical-form', [
            'title'      => 'Post a Critical Blood Request',
            'groups'     => BloodCampaign::GROUPS,
            'priorities' => CriticalRequest::PRIORITIES,
            'cities'     => (new City())->listWithDistrict(),
            'backUrl'    => $bank ? '/my/blood' : '/blood',
            'backLabel'  => $bank ? 'Back to Blood Campaigns' : 'Back to Blood Donation',
        ]);
    }

    public function store(): void
    {
        $data = $this->validate([
            'patient_name'  => 'required|max:120',
            'contact_phone' => 'required|phone_lk',
            'hospital'      => 'required|max:160',
            'address'       => 'required|max:255',
            'ward'          => 'max:60',
            'city_id'       => 'required|integer',
            'blood_group'   => 'required|in:' . implode(',', BloodCampaign::GROUPS),
            'units_needed'  => 'required|integer|min_value:1',
            'priority'      => 'required|in:' . implode(',', array_keys(CriticalRequest::PRIORITIES)),
            'needed_by'     => 'required|date|after_today',
            'notes'         => 'required|max:1000',
        ]);

        $data['needed_by']    = $this->asDeadline($data['needed_by']);
        $data['ward']         = ($data['ward'] ?? '') ?: null;
        $data['requester_id'] = (int) auth()['id'];
        $data['status']       = MOD_PENDING;

        $id = (int) $this->requests->create($data);
        \Services\Audit::record("Critical blood request {$id} created by user " . (int) auth()['id'], 'critical_blood_requests', $id);

        Session::flash('success',
            'Request submitted. An administrator verifies it before donors are notified.');

        $this->redirect(role_is(ROLE_BLOOD_BANK, ROLE_ORGANIZATION) ? '/my/blood' : '/blood?tab=critical');
    }

    public function show(string $id): void
    {
        $request = $this->requests->findDetail((int) $id);
        if (!$request) {
            $this->abort(404, 'Blood request not found.');
        }

        $mine = is_logged_in() && (int) $request['requester_id'] === (int) auth()['id'];
        if (!in_array($request['status'], CriticalRequest::PUBLIC_STATUSES, true) && !$mine) {
            $this->abort(404, 'Blood request not found.');
        }

        $this->view('blood.critical-show', [
            'title'    => 'Critical Blood Request - ' . $request['group'],
            'request'  => $request,
            'statuses' => CriticalRequest::STATUSES,
            'tones'    => CriticalRequest::TONES,
            'mine'     => $mine,
            'responders' => $mine
                ? (new ScreeningResponse())->respondersFor((int) $request['id'])
                : [],
        ]);
    }

    public function respond(string $id): void
    {
        $request = $this->requests->findDetail((int) $id);
        if (!$request || !in_array($request['status'], CriticalRequest::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Blood request not found.');
        }

        $this->redirect('/blood/critical/' . $id . '/screening');
    }

    private function asDeadline(string $value): string
    {
        $ts = strtotime($value);
        if ($ts === false) {
            return date('Y-m-d H:i:s');
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))
            ? date('Y-m-d 23:59:59', $ts)
            : date('Y-m-d H:i:s', $ts);
    }
}
