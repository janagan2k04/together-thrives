<?php
namespace Controllers\Blood;

use Core\Controller;
use Models\Blood\BloodCampaign;
use Models\Blood\DonationRecord;
use Models\Certificate;

class CertificateController extends Controller
{
    public function show(string $id): void
    {
        $userId = (int) auth()['id'];
        $campId = (int) $id;

        $camp = (new BloodCampaign())->findDetail($campId, true);
        if (!$camp) {
            $this->abort(404, 'Blood donation camp not found.');
        }

        $records = (new DonationRecord())->forDonor($userId);
        $record  = null;
        foreach ($records as $r) {
            if ((int) $r['campaign_id'] === $campId) {
                $record = $r;
                break;
            }
        }

        if (!$record) {
            $this->abort(403, 'Certificates are issued once a donation has been recorded.');
        }

        $row = (new Certificate())->issue($userId, 'campaign_id', $campId, 'TT-BD');

        $this->view('blood.certificate', [
            'title'       => 'Certificate of Appreciation',
            'certificate' => [
                'id'        => $row['certificate_no'] ?? '',
                'donor'     => auth()['full_name'] ?? 'Donor',
                'camp'      => $camp['title'],
                'organiser' => $record['organiser'] ?? '',
                'date'      => format_date($record['donated_at']),
                'units'     => rtrim(rtrim(number_format((float) $record['units'], 2), '0'), '.')
                               . ((float) $record['units'] === 1.0 ? ' Unit' : ' Units'),
                'group'     => auth()['blood_group'] ?: '-',
                'issued'    => format_date($row['issued_at'] ?? date('Y-m-d')),
            ],
        ], 'blank');
    }
}
