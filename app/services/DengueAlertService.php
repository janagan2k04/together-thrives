<?php
namespace Services;

use Core\Database;
use Core\FileUploader;
use Models\DengueAlertImage;
use Models\DengueRiskDistrict;
use Models\District;

final class DengueAlertService
{
    private DengueRiskDistrict $alerts;
    private DengueAlertImage   $photos;

    public function __construct()
    {
        $this->alerts = new DengueRiskDistrict();
        $this->photos = new DengueAlertImage();
    }

    public static function rules(bool $admin = false): array
    {
        return [
            'district_id' => 'required|integer',
            'risk_level'  => 'required|in:' . implode(',', array_keys(DengueRiskDistrict::LEVELS)),
            'address'     => 'max:' . DengueRiskDistrict::MAX_ADDRESS,
            'description' => 'max:' . DengueRiskDistrict::MAX_DESCRIPTION,
            'case_count'  => 'integer|min_value:0',
            'reported_on' => 'required|date',
        ] + ($admin ? ['recommendation' => 'max:' . DengueRiskDistrict::MAX_DESCRIPTION] : []);
    }

    public function forView(bool $isAdmin): array
    {
        $userId = is_logged_in() ? (int) auth()['id'] : 0;
        $mine   = $userId ? DengueRiskDistrict::districtOf($userId) : null;
        $counts = $this->alerts->stats($mine, $userId);

        $stats = [[(string) $counts['active'], 'Active alerts', 'red']];
        if ($counts['near'] !== null) {
            $stats[] = [(string) $counts['near'], 'Alerts near you', 'ink'];
        }
        if ($userId) {
            $stats[] = [(string) $counts['mine'], 'Alerts you raised', 'green'];
        }
        $stats[] = [(string) $counts['districts'], 'Districts covered', 'ink'];
        $stats[] = [(string) $counts['cases'], 'Cases this month', 'ink'];

        $alerts = $this->alerts->browse();

        return [
            'alerts'     => $alerts,
            'photos'     => $this->photos->forAlerts(array_column($alerts, 'id')),
            'districts'  => (new District())->listAll(),
            'reported'   => $this->alerts->latestPerDistrict(),
            'prevention' => DengueRiskDistrict::PREVENTION,
            'levels'     => DengueRiskDistrict::LEVELS,
            'tones'      => DengueRiskDistrict::TONES,
            'stats'      => $stats,
            'myDistrict' => $mine,
            'isAdmin'    => $isAdmin,
        ];
    }

    public function record(array $data, int $userId, array $photos = []): void
    {
        $on    = $data['reported_on'] > date('Y-m-d') ? date('Y-m-d') : $data['reported_on'];
        $paths = $this->storePhotos($photos);

        try {
            $id = $this->alerts->create([
                'district_id' => (int) $data['district_id'],
                'risk_level'  => $data['risk_level'],
                'address'     => trim((string) ($data['address'] ?? '')) ?: null,
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'recommendation' => trim((string) ($data['recommendation'] ?? '')) ?: null,
                'case_count'  => ($data['case_count'] ?? '') !== '' ? (int) $data['case_count'] : null,
                'reported_on' => $on,
                'added_by'    => $userId,
            ]);
        } catch (\Throwable $e) {
            $this->discard($paths);
            throw $e;
        }

        foreach ($paths as $path) {
            $this->photos->create(['alert_id' => (int) $id, 'file_path' => $path]);
        }

        $this->notifyArea((int) $data['district_id'], (string) $data['risk_level'], $userId);
    }

    private function notifyArea(int $districtId, string $level, int $authorId): void
    {
        $district = (new District())->find($districtId);
        if (!$district) {
            return;
        }

        $title = mb_substr('Dengue alert in ' . $district['name'], 0, 160);
        $body  = mb_substr(
            (DengueRiskDistrict::LEVELS[$level] ?? 'A') . ' dengue alert was published for '
            . $district['name'] . ', the district you work in.',
            0,
            500
        );

        Database::run(
            "INSERT INTO notifications (user_id, title, body, category, link)
             SELECT u.id, ?, ?, 'system', '/dengue'
               FROM users u
              WHERE u.status = ? AND u.deleted_at IS NULL AND u.id <> ?
                AND (
                      (u.role = ? AND EXISTS (
                          SELECT 1 FROM organizations o
                            JOIN cities c ON c.id = COALESCE(o.city_id, u.city_id)
                           WHERE o.user_id = u.id AND o.deleted_at IS NULL AND c.district_id = ?))
                   OR (u.role = ? AND EXISTS (
                          SELECT 1 FROM grama_niladharis g
                           WHERE g.user_id = u.id AND g.deleted_at IS NULL AND g.district_id = ?))
                    )",
            [$title, $body, STATUS_ACTIVE, $authorId, ROLE_ORGANIZATION, $districtId, ROLE_GN, $districtId]
        );
    }

    public static function normalizeFiles(?array $field): array
    {
        if (!$field || !isset($field['name'])) {
            return [];
        }

        if (!is_array($field['name'])) {
            return $field['error'] === UPLOAD_ERR_NO_FILE ? [] : [$field];
        }

        $files = [];
        foreach (array_keys($field['name']) as $i) {
            if ($field['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name'     => $field['name'][$i],
                'type'     => $field['type'][$i],
                'tmp_name' => $field['tmp_name'][$i],
                'error'    => $field['error'][$i],
                'size'     => $field['size'][$i],
            ];
        }
        return $files;
    }

    private function storePhotos(array $photos): array
    {
        if (count($photos) > DengueAlertImage::MAX_PHOTOS) {
            throw new \RuntimeException(
                'You can upload at most ' . DengueAlertImage::MAX_PHOTOS . ' photos.'
            );
        }

        $paths = [];
        try {
            foreach ($photos as $photo) {
                $paths[] = FileUploader::store($photo, 'dengue', ['jpg', 'png'], 5);
            }
        } catch (\Throwable $e) {
            $this->discard($paths);
            throw $e;
        }
        return $paths;
    }

    private function discard(array $paths): void
    {
        foreach ($paths as $path) {
            FileUploader::delete($path);
        }
    }
}
