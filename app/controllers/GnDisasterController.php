<?php
namespace Controllers;

use Core\Controller;
use Core\FileUploader;
use Core\Request;
use Core\Session;
use Models\City;
use Models\DisasterReport;
use Models\DisasterReportPhoto;
use Models\District;
use Services\Audit;
use Services\DengueAlertService;

class GnDisasterController extends Controller
{
    public const TYPES = [
        'flood'     => 'Flood',
        'landslide' => 'Landslide',
        'cyclone'   => 'Cyclone',
        'fire'      => 'Urban Fire',
        'accident'  => 'Accident',
        'other'     => 'Other',
    ];

    public const SEVERITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'];

    private DisasterReport $reports;

    public function __construct()
    {
        $this->reports = new DisasterReport();
    }

    public function index(): void
    {
        $filters = array_filter([
            'status'   => (string) Request::get('status', ''),
            'severity' => (string) Request::get('severity', ''),
        ], fn($v) => $v !== '');

        $mine = !role_is(ROLE_ADMIN);

        $this->view('gn.disasters.index', [
            'title'      => 'Disaster Reports',
            'mine'       => $mine,
            'reports'    => $mine
                ? $this->reports->forReporter((int) auth()['id'], $filters)
                : $this->reports->browseAll($filters),
            'types'      => self::TYPES,
            'severities' => self::SEVERITIES,
            'statuses'   => DisasterReport::STATUSES,
            'filters'    => $filters,
        ]);
    }

    public function create(): void
    {
        $this->view('gn.disasters.create', [
            'title'      => 'Report a Disaster',
            'types'      => self::TYPES,
            'severities' => self::SEVERITIES,
            'districts'  => (new District())->listAll(),
        ]);
    }

    public function store(): void
    {
        $districtIds = implode(',', array_column((new District())->listAll(), 'id'));

        $data = $this->validate([
            'disaster_type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'title'         => 'required|max:160',
            'occurred_at'   => 'required|date',
            'description'   => 'required|max:2000',
            'district_id'   => 'required|integer|in:' . $districtIds,
            'gn_division'   => 'required|max:120',
            'severity'      => 'required|in:' . implode(',', array_keys(self::SEVERITIES)),
            'contact_phone' => 'required|phone_lk',
        ]);

        if (strtotime($data['occurred_at']) > time()) {
            Session::flashInput($data, ['occurred_at' => ['The date and time cannot be in the future.']]);
            Session::flash('error', 'Please correct the highlighted fields.');
            $this->back();
        }

        $cityId = (new City())->forDistrict((int) $data['district_id']);
        if (!$cityId) {
            Session::flashInput($data, ['district_id' => ['That district is not available.']]);
            $this->back();
        }

        $files = DengueAlertService::normalizeFiles($_FILES['photos'] ?? null);
        $paths = [];
        try {
            if (count($files) > DisasterReportPhoto::MAX_PHOTOS) {
                throw new \RuntimeException('You can upload at most ' . DisasterReportPhoto::MAX_PHOTOS . ' photos.');
            }
            foreach ($files as $file) {
                $paths[] = FileUploader::store($file, 'disasters', ['jpg', 'png'], 5);
            }
        } catch (\RuntimeException $e) {
            foreach ($paths as $path) {
                FileUploader::delete($path);
            }
            Session::flashInput($data, ['photos' => [$e->getMessage()]]);
            Session::flash('error', 'Please correct the highlighted fields.');
            $this->back();
        }

        $landmark = trim((string) Request::post('landmark', ''));
        $location = $landmark !== ''
            ? $data['gn_division'] . ' - ' . $landmark
            : $data['gn_division'];

        $id = $this->reports->create([
            'reporter_id'   => (int) auth()['id'],
            'title'         => $data['title'],
            'disaster_type' => $data['disaster_type'],
            'description'   => $data['description'],
            'location'      => $location,
            'city_id'       => $cityId,
            'severity'      => $data['severity'],
            'status'        => MOD_PENDING,
        ]);

        $photos = new DisasterReportPhoto();
        foreach ($paths as $path) {
            $photos->create(['report_id' => (int) $id, 'file_path' => $path]);
        }

        Audit::record("Disaster report {$id} filed by user " . (int) auth()['id'], 'disaster_reports', (int) $id);

        Session::flash('success', 'Disaster report filed. An administrator verifies it before it is acted on.');
        $this->redirect('/gn/disasters/' . $id);
    }

    public function show(string $id): void
    {
        $report = $this->reports->findDetail((int) $id);
        if (!$report) {
            $this->abort(404, 'Disaster report not found.');
        }

        if ((int) $report['reporter_id'] !== (int) auth()['id'] && !role_is(ROLE_ADMIN)) {
            $this->abort(403, 'You can only open your own reports.');
        }

        $this->view('gn.disasters.show', [
            'title'      => $report['title'],
            'report'     => $report,
            'types'      => self::TYPES,
            'severities' => self::SEVERITIES,
            'statuses'   => DisasterReport::STATUSES,
            'photos'     => (new DisasterReportPhoto())->forReport((int) $report['id']),
        ]);
    }

    public function photo(string $id): void
    {
        $photo = (new DisasterReportPhoto())->withReporter((int) $id);
        if (!$photo) {
            $this->abort(404);
        }
        if ((int) $photo['reporter_id'] !== (int) auth()['id'] && !role_is(ROLE_ADMIN)) {
            $this->abort(403, 'You can only view photographs of your own reports.');
        }

        (new FileController())->stream($photo['file_path']);
    }
}
