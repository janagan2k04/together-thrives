<?php
namespace Controllers;

use Core\Controller;
use Core\Session;
use Models\DengueAlertImage;
use Services\DengueAlertService;

class DengueController extends Controller
{
    private DengueAlertService $service;

    public function __construct()
    {
        $this->service = new DengueAlertService();
    }

    public function index(): void
    {
        $this->view('dengue.index', $this->service->forView(false) + [
            'title' => 'Dengue Alert',
        ]);
    }

    public function store(): void
    {
        $data = $this->validate(DengueAlertService::rules());

        try {
            $this->service->record(
                $data,
                (int) auth()['id'],
                DengueAlertService::normalizeFiles($_FILES['photos'] ?? null)
            );
        } catch (\RuntimeException $e) {
            $this->bounce(['photos' => [$e->getMessage()]], $data);
        }

        Session::flash('success', 'Alert published. Everyone can see it on the dengue screen.');
        $this->redirect('/dengue');
    }

    public function image(string $id): void
    {
        $photo = (new DengueAlertImage())->find((int) $id);
        if (!$photo) {
            $this->abort(404);
        }

        (new \Controllers\FileController())->stream($photo['file_path']);
    }

    private function bounce(array $errors, array $data): never
    {
        Session::flashInput($data, $errors);
        Session::flash('error', 'Please correct the highlighted fields.');
        $this->redirect('/dengue');
    }
}
