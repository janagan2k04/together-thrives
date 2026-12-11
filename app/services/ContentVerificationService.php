<?php
namespace Services;

use Core\Database;
use Models\Notification;

class ContentVerificationService
{
    public const TYPES = [
        'cleanup' => [
            'label'     => 'Cleanup Campaign',
            'table'     => 'cleanup_events',
            'owner'     => 'organization_id',
            'owner_join' => 'JOIN organizations o ON o.id = t.organization_id JOIN users u ON u.id = o.user_id',
            'title'     => 'title',
            'pending'   => EVENT_DRAFT,
            'published' => EVENT_PUBLISHED,
            'rejected'  => EVENT_CANCELLED,
            'reject_extra' => 'cancel_reason',
            'link'      => '/org/cleanup/',
            'icon'      => 'leaf',
            'announce'  => ['category' => 'volunteer', 'link' => '/cleanup/', 'what' => 'A cleanup campaign'],
        ],
        'donation' => [
            'label'     => 'Donation Request',
            'table'     => 'donation_requests',
            'owner'     => 'requester_id',
            'owner_join' => 'JOIN users u ON u.id = t.requester_id',
            'title'     => 'title',
            'pending'   => REQUEST_PENDING,
            'published' => REQUEST_OPEN,
            'rejected'  => MOD_REJECTED,
            'reject_extra' => 'reject_reason',
            'link'      => '/my/donations/',
            'icon'      => 'gift',
        ],
        'blood' => [
            'label'     => 'Blood Campaign',
            'table'     => 'blood_campaigns',
            'owner'     => 'organizer_id',
            'owner_join' => 'JOIN users u ON u.id = t.organizer_id',
            'title'     => 'title',
            'pending'   => MOD_PENDING,
            'published' => EVENT_PUBLISHED,
            'rejected'  => MOD_REJECTED,
            'reject_extra' => null,
            'link'      => '/my/blood/',
            'icon'      => 'droplet',
            'announce'  => ['category' => 'blood', 'link' => '/blood/', 'what' => 'A blood donation camp'],
        ],
        'critical' => [
            'label'     => 'Critical Blood Request',
            'table'     => 'critical_blood_requests',
            'owner'     => 'requester_id',
            'owner_join' => 'JOIN users u ON u.id = t.requester_id',
            'title'     => 'patient_name',
            'pending'   => MOD_PENDING,
            'published' => EVENT_PUBLISHED,
            'rejected'  => MOD_REJECTED,
            'reject_extra' => null,
            'link'      => '/blood/critical/',
            'icon'      => 'droplet',
            'announce'  => ['category' => 'blood', 'link' => '/blood/critical/', 'what' => 'An urgent blood request'],
        ],
        'reuse' => [
            'label'     => 'Reuse Listing',
            'table'     => 'reuse_items',
            'owner'     => 'donor_id',
            'owner_join' => 'JOIN users u ON u.id = t.donor_id',
            'title'     => 'title',
            'pending'   => ITEM_PENDING,
            'published' => ITEM_AVAILABLE,
            'rejected'  => ITEM_REJECTED,
            'reject_extra' => null,
            'link'      => '/reuse/',
            'icon'      => 'recycle',
        ],
        'disaster' => [
            'label'     => 'Disaster Report',
            'table'     => 'disaster_reports',
            'owner'     => 'reporter_id',
            'owner_join' => 'JOIN users u ON u.id = t.reporter_id',
            'title'     => 'title',
            'pending'   => MOD_PENDING,
            'published' => MOD_APPROVED,
            'rejected'  => MOD_REJECTED,
            'reject_extra' => 'reject_reason',
            'link'      => '/gn/disasters/',
            'icon'      => 'alert-triangle',
        ],
    ];

    private Notification $notifications;

    public function __construct()
    {
        $this->notifications = new Notification();
    }

    public function queue(array $filters = []): array
    {
        $wantStatus = $filters['status'] ?? '';
        $wantRole   = $filters['role']   ?? '';
        $wantType   = $filters['type']   ?? '';

        $selects = [];
        $params  = [];

        foreach (self::TYPES as $key => $t) {
            if ($wantType !== '' && $wantType !== $key) {
                continue;
            }

            $states = [
                'pending'   => $t['pending'],
                'published' => $t['published'],
                'rejected'  => $t['rejected'],
            ];
            if ($wantStatus !== '') {
                if (!isset($states[$wantStatus])) {
                    continue;
                }
                $states = [$wantStatus => $states[$wantStatus]];
            }

            $extra = '';
            if ($key === 'cleanup' && isset($states['rejected'])) {
                $extra = count($states) === 1
                    ? " AND t.cancel_reason IS NOT NULL"
                    : " AND (t.status <> '" . EVENT_CANCELLED . "' OR t.cancel_reason IS NOT NULL)";
            }

            $ph = implode(',', array_fill(0, count($states), '?'));
            $selects[] =
                "SELECT '{$key}' AS type,
                        t.id AS row_id,
                        t.{$t['title']} AS title,
                        t.status AS raw_status,
                        t.created_at,
                        u.id AS author_id, u.full_name AS author, u.email AS author_email,
                        u.role AS author_role
                   FROM {$t['table']} t
                   {$t['owner_join']}
                  WHERE t.deleted_at IS NULL AND t.status IN ({$ph}){$extra}";
            foreach ($states as $value) {
                $params[] = $value;
            }
        }

        if (!$selects) {
            return [];
        }

        $sql = '(' . implode(") UNION ALL (", $selects) . ')';
        if ($wantRole !== '') {
            $sql = "SELECT * FROM ({$sql}) q WHERE q.author_role = ?";
            $params[] = $wantRole;
        }
        $sql .= ' ORDER BY created_at DESC';

        return array_map(function (array $r): array {
            $t = self::TYPES[$r['type']];
            $r['label']  = $t['label'];
            $r['icon']   = $t['icon'];
            $r['link']   = $t['link'] . $r['row_id'];
            $r['state']  = $this->stateOf($r['type'], $r['raw_status']);
            return $r;
        }, Database::all($sql, $params));
    }

    private const DETAIL = [
        'cleanup'  => [
            'select' => 'c.name AS district, o.org_name AS org_name',
            'join'   => 'LEFT JOIN cities c ON c.id = t.city_id',
        ],
        'donation' => [
            'select' => 'c.name AS district',
            'join'   => 'LEFT JOIN cities c ON c.id = t.city_id',
        ],
        'blood'    => [
            'select' => 'c.name AS district',
            'join'   => 'LEFT JOIN cities c ON c.id = t.city_id',
        ],
        'critical' => [
            'select' => 'c.name AS district',
            'join'   => 'LEFT JOIN cities c ON c.id = t.city_id',
        ],
        'reuse'    => [
            'select' => 'c.name AS district, ic.name AS category_name',
            'join'   => 'LEFT JOIN cities c ON c.id = t.city_id
                         LEFT JOIN item_categories ic ON ic.id = t.category_id',
        ],
        'disaster' => [
            'select' => 'c.name AS district',
            'join'   => 'LEFT JOIN cities c ON c.id = t.city_id',
        ],
    ];

    public function detail(string $type, int $id): ?array
    {
        $t = self::TYPES[$type] ?? null;
        if (!$t) {
            return null;
        }

        $extra  = self::DETAIL[$type] ?? ['select' => '', 'join' => ''];
        $select = $extra['select'] !== '' ? $extra['select'] . ',' : '';

        $row = Database::one(
            "SELECT t.*, {$select}
                    u.id AS author_id, u.full_name AS author, u.email AS author_email,
                    u.phone AS author_phone, u.role AS author_role
               FROM {$t['table']} t
               {$t['owner_join']}
               {$extra['join']}
              WHERE t.id = ? AND t.deleted_at IS NULL
              LIMIT 1",
            [$id]
        );

        if (!$row) {
            return null;
        }

        $row['type']  = $type;
        $row['label'] = $t['label'];
        $row['icon']  = $t['icon'];
        $row['link']  = $t['link'] . $id;
        $row['state'] = $this->stateOf($type, $row['status']);
        $row['title'] = $row[$t['title']];

        $row['photos'] = match ($type) {
            'reuse' => array_map(static fn(array $ph): array => $ph + ['url' => '/reuse/image/' . $ph['id']],
                Database::all(
                    "SELECT id, is_primary FROM item_images WHERE item_id = ? ORDER BY is_primary DESC, id ASC",
                    [$id]
                )),
            'disaster' => array_map(static fn(array $ph): array => $ph + ['url' => '/gn/disasters/photo/' . $ph['id']],
                Database::all(
                    "SELECT id FROM disaster_report_photos WHERE report_id = ? ORDER BY id ASC",
                    [$id]
                )),
            default => [],
        };

        $row['items'] = $type === 'donation'
            ? Database::all(
                "SELECT item_name, unit, qty_required FROM requested_items
                  WHERE request_id = ? AND deleted_at IS NULL ORDER BY id ASC",
                [$id]
            )
            : [];

        return $row;
    }

    public function pendingCount(): int
    {
        $total = 0;
        foreach (self::TYPES as $t) {
            $total += (int) Database::value(
                "SELECT COUNT(*) FROM {$t['table']} WHERE status = ? AND deleted_at IS NULL",
                [$t['pending']]
            );
        }
        return $total;
    }

    public function approve(string $type, int $id, int $adminId): bool
    {
        $t   = self::TYPES[$type] ?? null;
        $row = $t ? $this->pendingRow($type, $id) : null;
        if (!$row) {
            return false;
        }

        Database::transaction(function () use ($t, $type, $id, $row, $adminId) {
            $clear = $t['reject_extra'] ? [$t['reject_extra'] => null] : [];
            $this->setStatus($t, $id, $t['published'], $adminId, $clear);

            $this->notifications->create([
                'user_id'  => (int) $row['author_id'],
                'title'    => $t['label'] . ' approved',
                'body'     => '“' . $row['title'] . '” has been verified and is now visible on the platform.',
                'category' => Notification::CATEGORY_VERIFICATION,
                'link'     => $t['link'] . $id,
            ]);
        });

        if (!empty($t['announce'])) {
            $this->announce($t, $id, (int) $row['author_id'], (string) $row['title']);
        }

        Audit::record("Admin {$adminId} approved {$type} {$id}", $t['table'], $id);
        return true;
    }

    public function reject(string $type, int $id, int $adminId, string $reason = ''): bool
    {
        $t   = self::TYPES[$type] ?? null;
        $row = $t ? $this->pendingRow($type, $id) : null;
        if (!$row) {
            return false;
        }

        Database::transaction(function () use ($t, $type, $id, $row, $adminId, $reason) {
            $extra = $t['reject_extra']
                ? [$t['reject_extra'] => mb_substr($reason ?: 'Rejected by an administrator', 0, 255)]
                : [];
            $this->setStatus($t, $id, $t['rejected'], $adminId, $extra);

            $body = '“' . $row['title'] . '” was not approved, so it is not visible on the platform.';
            if ($reason !== '') {
                $body .= ' Reason: ' . $reason;
            }

            $this->notifications->create([
                'user_id'  => (int) $row['author_id'],
                'title'    => $t['label'] . ' not approved',
                'body'     => mb_substr($body, 0, 500),
                'category' => Notification::CATEGORY_VERIFICATION,
                'link'     => $t['link'] . $id,
            ]);
        });

        Audit::record("Admin {$adminId} rejected {$type} {$id}" . ($reason !== '' ? ": {$reason}" : ''), $t['table'], $id);
        return true;
    }

    private function pendingRow(string $type, int $id): ?array
    {
        $t = self::TYPES[$type];

        return Database::one(
            "SELECT t.id, t.{$t['title']} AS title, u.id AS author_id, u.full_name AS author
               FROM {$t['table']} t
               {$t['owner_join']}
              WHERE t.id = ? AND t.status = ? AND t.deleted_at IS NULL
              LIMIT 1",
            [$id, $t['pending']]
        );
    }

    private const STAMPS_REVIEWER = ['blood_campaigns', 'donation_requests', 'disaster_reports'];

    private function setStatus(array $t, int $id, string $status, int $adminId, array $extra = []): void
    {
        $now     = date('Y-m-d H:i:s');
        $columns = ['status' => $status, 'updated_at' => $now] + $extra;

        if (in_array($t['table'], self::STAMPS_REVIEWER, true)) {
            $columns['reviewed_by'] = $adminId;
            $columns['reviewed_at'] = $now;
        }

        $sets   = implode(', ', array_map(static fn($c) => "{$c} = ?", array_keys($columns)));
        $params = array_values($columns);
        $params[] = $id;

        Database::run("UPDATE {$t['table']} SET {$sets} WHERE id = ?", $params);
    }

    private function announce(array $t, int $id, int $authorId, string $title): void
    {
        $a = $t['announce'];

        Database::run(
            "INSERT INTO notifications (user_id, title, body, category, link)
             SELECT u.id, ?, ?, ?, ?
               FROM users u
              WHERE u.role = ? AND u.status = ? AND u.deleted_at IS NULL AND u.id <> ?
                AND u.city_id = (SELECT p.city_id FROM {$t['table']} p WHERE p.id = ?)",
            [
                mb_substr($a['what'] . ' near you', 0, 160),
                mb_substr('“' . $title . '” is now open in your district.', 0, 500),
                $a['category'],
                $a['link'] . $id,
                ROLE_COMMUNITY,
                STATUS_ACTIVE,
                $authorId,
                $id,
            ]
        );
    }

    private function stateOf(string $type, string $raw): string
    {
        $t = self::TYPES[$type];

        return match ($raw) {
            $t['pending']   => 'pending',
            $t['published'] => 'published',
            $t['rejected']  => 'rejected',
            default         => $raw,
        };
    }
}
