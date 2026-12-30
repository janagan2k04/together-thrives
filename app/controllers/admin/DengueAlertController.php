<?php
namespace Controllers\Admin;

use Core\Controller;
use Core\Session;
use Services\DengueAlertService;

class DengueAlertController extends Controller
{
    private DengueAlertService $service;

    public function __construct()
    {
        $this->service = new DengueAlertService();
    }

    public function index(): void
    {
        $this->view('dengue.index', $this->service->forView(true) + [
            'title' => 'Dengue Alert',
        ]);
    }

    public function store(): void
    {
        $data = $this->validate(DengueAlertService::rules(true));

        try {
            $this->service->record(
                $data,
                (int) auth()['id'],
                DengueAlertService::normalizeFiles($_FILES['photos'] ?? null)
            );
        } catch (\RuntimeException $e) {
            $this->bounce(['photos' => [$e->getMessage()]], $data);
        }

        Session::flash('success', 'Alert published.');
        $this->redirect('/admin/dengue');
    }

    private function bounce(array $errors, array $data): never
    {
        Session::flashInput($data, $errors);
        Session::flash('error', 'Please correct the highlighted fields.');
        $this->redirect('/admin/dengue');
    }
}
