<?php
namespace Controllers\Blood;

use Core\Controller;
use Core\Request;
use Core\Session;
use Models\Blood\BloodCampaign;
use Models\Blood\CriticalRequest;
use Models\Blood\ScreeningQuestion;
use Models\District;
use Models\Notification;
use Services\Nic;
use Services\ScreeningService;

class ScreeningController extends Controller
{
    private ScreeningService $screening;

    public function __construct()
    {
        $this->screening = new ScreeningService();
    }

    public function show(string $id): void
    {
        $camp = $this->camp($id);

        $this->render(
            'camp',
            $camp['title'],
            '/blood/' . $id . '/screening',
            '/blood/' . $id,
            (int) $camp['id']
        );
    }

    public function submit(string $id): void
    {
        $camp = $this->camp($id);

        $verdict = $this->handle(
            ['campaign_id' => (int) $camp['id']],
            (int) $camp['id']
        );

        $this->notifyOrganiser((int) $camp['organizer_id'], $camp['title'], (int) $camp['id']);

        if ($verdict['result'] === 'eligible') {
            (new \Services\MessagingService())->joinGroup('blood', (int) $camp['id'], (int) auth()['id']);
        }

        Session::flash('success', 'Screening complete - ' . lcfirst(
            \Models\Blood\ScreeningResponse::RESULTS[$verdict['result']]
        ) . '. ' . $verdict['reason']);
        $this->redirect('/blood/screening/submitted');
    }

    private function camp(string $id): array
    {
        $camp = (new BloodCampaign())->findDetail((int) $id);
        if (!$camp || !in_array($camp['status'], BloodCampaign::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Blood donation camp not found.');
        }
        return $camp;
    }

    public function showForRequest(string $id): void
    {
        $request = $this->publishedRequestOrFail($id);

        $this->render(
            'critical',
            'Critical Blood Request - ' . $request['blood_group'],
            '/blood/critical/' . $id . '/screening',
            '/blood/critical/' . $id
        );
    }

    public function submitForRequest(string $id): void
    {
        $request = $this->publishedRequestOrFail($id);

        $verdict = $this->handle(['critical_request_id' => (int) $request['id']]);

        $this->notifyRequester($request, $verdict['result']);

        Session::flash('success', 'Screening complete - ' . lcfirst(
            \Models\Blood\ScreeningResponse::RESULTS[$verdict['result']]
        ) . '. ' . $verdict['reason']);
        $this->redirect('/blood/screening/submitted');
    }

    private function publishedRequestOrFail(string $id): array
    {
        $request = (new CriticalRequest())->findDetail((int) $id);

        if (!$request || !in_array($request['status'], CriticalRequest::PUBLIC_STATUSES, true)) {
            $this->abort(404, 'Blood request not found.');
        }

        return $request;
    }

    public function submitted(): void
    {
        $this->view('blood.screening-done', ['title' => 'Screening Form Submitted']);
    }

    private function render(string $context, string $forWhat, string $action, string $back, ?int $campaignId = null): void
    {
        $this->view('blood.screening', [
            'title'     => 'Blood Donation Screening Form',
            'context'   => $context,
            'forWhat'   => $forWhat,
            'action'    => $action,
            'back'      => $back,
            'questions' => $this->screening->form($campaignId),
            'groups'    => BloodCampaign::GROUPS,
            'districts' => (new District())->listAll(),
        ]);
    }

    private function handle(array $link, ?int $campaignId = null): array
    {
        $questions = $this->screening->form($campaignId);

        $rules = [
            'full_name'     => 'required|max:120',
            'nic'           => 'required|nic_lk',
            'date_of_birth' => 'required|date',
            'gender'        => 'required|in:male,female,other',
            'phone'         => 'required|phone_lk',
            'address'       => 'required|max:255',
            'district_id'   => 'required|integer',
        ];

        foreach ($questions as $question) {
            $rules[ScreeningQuestion::fieldName($question)] = 'required|in:yes,no';
        }

        $data = $this->validate($rules);

        $problem = Nic::problem($data['nic']);
        if ($problem === null && Nic::birthYear($data['nic']) !== (int) substr($data['date_of_birth'], 0, 4)) {
            $problem = 'This NIC gives a birth year of ' . Nic::birthYear($data['nic'])
                     . ', which does not match the date of birth you entered.';
        }
        if ($problem !== null) {
            Session::flashInput(Request::all(), ['nic' => [$problem]]);
            Session::flash('error', 'Please correct the highlighted fields.');
            $this->back();
        }

        return $this->screening->record((int) auth()['id'], $link, $data, $campaignId);
    }

    private function notifyOrganiser(int $organizerId, string $title, int $campaignId): void
    {
        (new Notification())->create([
            'user_id'  => $organizerId,
            'title'    => 'New donor registration',
            'body'     => (auth()['full_name'] ?? 'A donor') . ' completed the screening form for ' . $title . '.',
            'category' => 'blood',
            'link'     => '/my/blood/' . $campaignId,
        ]);
    }

    private function notifyRequester(array $request, string $result): void
    {
        if ($result !== 'eligible') {
            return;
        }

        (new Notification())->create([
            'user_id'  => (int) $request['requester_id'],
            'title'    => 'A donor answered your request',
            'body'     => (auth()['full_name'] ?? 'A donor') . ' cleared screening for your '
                          . $request['blood_group'] . ' request at ' . $request['hospital'] . '.',
            'category' => 'blood',
            'link'     => '/blood/critical/' . $request['id'],
        ]);
    }
}
