<?php

declare(strict_types=1);

namespace App\Models;

use App\Audit;
use App\Auth;
use App\Database;
use DomainException;
use PDOException;
use RuntimeException;

/**
 * Reservation domain: availability checks, approval workflow and reporting.
 *
 * Status flow:
 *   pending ──approve──▶ approved ──check in──▶ checked_in ──complete──▶ completed
 *      │                    │                       │
 *      ├────reject──▶ rejected                      │
 *      └────────────cancel──────────────────────────┘
 */
final class Reservation
{
    public const STATUSES = [
        'pending' => 'Pending approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'checked_in' => 'Checked in',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /** Statuses that occupy an area's time slot. */
    public const BLOCKING_STATUSES = ['pending', 'approved', 'checked_in'];

    private const BASE_SELECT = "SELECT r.*,
            a.name AS area_name, a.code AS area_code, a.color AS area_color, a.location AS area_location,
            u.full_name AS requester_name, u.username AS requester_username, u.email AS requester_email,
            u.department AS requester_department,
            ap.full_name AS approver_name,
            cb.full_name AS cancelled_by_name,
            ci.full_name AS checked_in_by_name
        FROM reservations r
        INNER JOIN areas a ON a.id = r.area_id
        INNER JOIN users u ON u.id = r.user_id
        LEFT JOIN users ap ON ap.id = r.approved_by
        LEFT JOIN users cb ON cb.id = r.cancelled_by
        LEFT JOIN users ci ON ci.id = r.checked_in_by";

    private function __construct()
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(self::BASE_SELECT . ' WHERE r.id = ? LIMIT 1', [$id]);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public static function paginate(
        array $filters,
        int $page,
        int $perPage,
        ?int $viewerId,
        bool $viewAll
    ): array {
        [$where, $params] = self::filterConditions($filters, $viewerId, $viewAll);
        $clause = ' WHERE ' . implode(' AND ', $where);

        $total = (int) Database::value(
            'SELECT COUNT(*) FROM reservations r INNER JOIN users u ON u.id = r.user_id' . $clause,
            $params
        );

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            self::BASE_SELECT . $clause
            . ' ORDER BY r.starts_at DESC, r.id DESC'
            . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public static function forExport(array $filters, ?int $viewerId, bool $viewAll): array
    {
        [$where, $params] = self::filterConditions($filters, $viewerId, $viewAll);

        return Database::fetchAll(
            self::BASE_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY r.starts_at DESC, r.id DESC LIMIT 5000',
            $params
        );
    }

    /**
     * Create a reservation. Managers and administrators create pre-approved
     * bookings; everyone else creates a pending request.
     *
     * @param array{area_id: int, title: string, purpose?: ?string, attendees: int, starts_at: string, ends_at: string, notes?: ?string} $data
     * @param array<string, mixed> $actor
     */
    public static function create(array $data, array $actor): int
    {
        $area = Area::find((int) $data['area_id']);
        if ($area === null) {
            throw new DomainException('The selected area does not exist.');
        }
        if ((int) $area['is_active'] !== 1) {
            throw new DomainException('The selected area is not available for booking.');
        }

        self::assertSchedule($area, (string) $data['starts_at'], (string) $data['ends_at'], (int) $data['attendees']);

        $autoApprove = Auth::can('reservations.approve');

        $id = Database::transaction(function () use ($data, $area, $actor, $autoApprove): int {
            Database::run('SELECT id FROM areas WHERE id = ? FOR UPDATE', [(int) $area['id']]);
            self::assertNoOverlap((int) $area['id'], (string) $data['starts_at'], (string) $data['ends_at'], null);

            $row = [
                'area_id' => (int) $area['id'],
                'user_id' => (int) $actor['id'],
                'title' => trim((string) $data['title']),
                'purpose' => self::nullable($data['purpose'] ?? null),
                'attendees' => (int) $data['attendees'],
                'starts_at' => (string) $data['starts_at'],
                'ends_at' => (string) $data['ends_at'],
                'status' => $autoApprove ? 'approved' : 'pending',
                'notes' => self::nullable($data['notes'] ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($autoApprove) {
                $row['approved_by'] = (int) $actor['id'];
                $row['approved_at'] = now();
            }

            for ($attempt = 0; $attempt < 5; $attempt++) {
                try {
                    return Database::insert('reservations', $row + ['code' => self::generateCode()]);
                } catch (PDOException $e) {
                    if ((string) $e->getCode() !== '23000') {
                        throw $e;
                    }
                }
            }

            throw new RuntimeException('Could not allocate a unique reservation code.');
        });

        $created = self::find($id);
        if ($created !== null) {
            Audit::log(
                'reservation.create',
                sprintf(
                    'Created %s for %s in %s (%s – %s)',
                    $created['code'],
                    $created['title'],
                    $created['area_name'],
                    fmt_datetime($created['starts_at'], 'd M Y H:i'),
                    fmt_time($created['ends_at'])
                ),
                'reservation',
                $id
            );
        }

        return $id;
    }

    /**
     * @param array{area_id: int, title: string, purpose?: ?string, attendees: int, starts_at: string, ends_at: string, notes?: ?string} $data
     * @param array<string, mixed> $actor
     * @return array{reservation: array<string, mixed>, reopened: bool}
     */
    public static function update(int $id, array $data, array $actor): array
    {
        $area = Area::find((int) $data['area_id']);
        if ($area === null) {
            throw new DomainException('The selected area does not exist.');
        }
        if ((int) $area['is_active'] !== 1) {
            throw new DomainException('The selected area is not available for booking.');
        }

        self::assertSchedule($area, (string) $data['starts_at'], (string) $data['ends_at'], (int) $data['attendees']);

        $reopened = false;

        Database::transaction(function () use ($id, $data, $area, &$reopened): void {
            $current = Database::fetch('SELECT * FROM reservations WHERE id = ? FOR UPDATE', [$id]);
            if ($current === null) {
                throw new DomainException('Reservation not found.');
            }
            if (!in_array((string) $current['status'], ['pending', 'approved'], true)) {
                throw new DomainException('Only pending or approved reservations can be edited.');
            }

            Database::run('SELECT id FROM areas WHERE id = ? FOR UPDATE', [(int) $area['id']]);
            self::assertNoOverlap((int) $area['id'], (string) $data['starts_at'], (string) $data['ends_at'], $id);

            $changes = [
                'area_id' => (int) $area['id'],
                'title' => trim((string) $data['title']),
                'purpose' => self::nullable($data['purpose'] ?? null),
                'attendees' => (int) $data['attendees'],
                'starts_at' => (string) $data['starts_at'],
                'ends_at' => (string) $data['ends_at'],
                'notes' => self::nullable($data['notes'] ?? null),
                'updated_at' => now(),
            ];

            // An approved booking edited by a non-approver must be reviewed again.
            if ((string) $current['status'] === 'approved' && !Auth::can('reservations.approve')) {
                $changes['status'] = 'pending';
                $changes['approved_by'] = null;
                $changes['approved_at'] = null;
                $changes['decision_note'] = null;
                $reopened = true;
            }

            Database::update('reservations', $changes, 'id = ?', [$id]);
        });

        $updated = self::find($id);
        if ($updated === null) {
            throw new RuntimeException('Reservation could not be reloaded after saving.');
        }

        Audit::log(
            'reservation.update',
            sprintf(
                'Updated %s (%s, %s – %s)%s',
                $updated['code'],
                $updated['area_name'],
                fmt_datetime($updated['starts_at'], 'd M Y H:i'),
                fmt_time($updated['ends_at']),
                $reopened ? ' — sent back for approval' : ''
            ),
            'reservation',
            $id
        );

        return ['reservation' => $updated, 'reopened' => $reopened];
    }

    /**
     * Apply a workflow action to a reservation.
     *
     * @param array<string, mixed> $actor
     * @return array{status: string, message: string}
     */
    public static function transition(int $id, string $action, array $actor, string $note = ''): array
    {
        if (!in_array($action, ['approve', 'reject', 'checkin', 'complete', 'cancel'], true)) {
            throw new DomainException('Unknown action.');
        }

        $message = '';
        $newStatus = '';

        $result = Database::transaction(function () use ($id, $action, $actor, $note, &$message, &$newStatus): array {
            $res = Database::fetch(
                'SELECT r.*, a.name AS area_name
                 FROM reservations r
                 INNER JOIN areas a ON a.id = r.area_id
                 WHERE r.id = ?
                 FOR UPDATE',
                [$id]
            );

            if ($res === null) {
                throw new DomainException('Reservation not found.');
            }

            $from = (string) $res['status'];
            $note = trim($note);
            $changes = ['updated_at' => now()];

            switch ($action) {
                case 'approve':
                    self::guardPermission('reservations.approve');
                    if ($from !== 'pending') {
                        throw new DomainException('Only pending requests can be approved.');
                    }
                    $changes += [
                        'status' => 'approved',
                        'approved_by' => (int) $actor['id'],
                        'approved_at' => now(),
                        'decision_note' => $note !== '' ? $note : null,
                    ];
                    $message = 'Reservation approved.';
                    $newStatus = 'approved';
                    break;

                case 'reject':
                    self::guardPermission('reservations.approve');
                    if ($from !== 'pending') {
                        throw new DomainException('Only pending requests can be rejected.');
                    }
                    if (mb_strlen($note) < 3) {
                        throw new DomainException('Add a short reason when rejecting a request.');
                    }
                    $changes += [
                        'status' => 'rejected',
                        'approved_by' => (int) $actor['id'],
                        'approved_at' => now(),
                        'decision_note' => $note,
                    ];
                    $message = 'Reservation rejected.';
                    $newStatus = 'rejected';
                    break;

                case 'checkin':
                    self::guardPermission('reservations.checkin');
                    if ($from !== 'approved') {
                        throw new DomainException('Only approved reservations can be checked in.');
                    }
                    $earlyWindow = max(0, (int) config('reservation.checkin_early_minutes', 60)) * 60;
                    $startTs = (int) strtotime((string) $res['starts_at']);
                    $endTs = (int) strtotime((string) $res['ends_at']);
                    if (time() < $startTs - $earlyWindow) {
                        throw new DomainException(sprintf(
                            'Check-in opens %d minutes before the start time.',
                            max(1, (int) config('reservation.checkin_early_minutes', 60))
                        ));
                    }
                    if (time() > $endTs) {
                        throw new DomainException('This reservation has already ended.');
                    }
                    $changes += [
                        'status' => 'checked_in',
                        'checked_in_by' => (int) $actor['id'],
                        'checked_in_at' => now(),
                    ];
                    $message = 'Guest checked in.';
                    $newStatus = 'checked_in';
                    break;

                case 'complete':
                    self::guardPermission('reservations.checkin');
                    if ($from !== 'checked_in') {
                        throw new DomainException('Only a checked-in reservation can be completed.');
                    }
                    $changes += [
                        'status' => 'completed',
                        'completed_at' => now(),
                    ];
                    $message = 'Reservation marked as completed.';
                    $newStatus = 'completed';
                    break;

                case 'cancel':
                    $isOwner = (int) $res['user_id'] === (int) $actor['id'];
                    $mayCancel = Auth::can('reservations.cancel_any')
                        || ($isOwner && Auth::can('reservations.cancel_own'));
                    if (!$mayCancel) {
                        throw new DomainException('You are not allowed to cancel this reservation.');
                    }
                    if (!in_array($from, ['pending', 'approved', 'checked_in'], true)) {
                        throw new DomainException('This reservation can no longer be cancelled.');
                    }
                    $changes += [
                        'status' => 'cancelled',
                        'cancelled_by' => (int) $actor['id'],
                        'cancelled_at' => now(),
                        'cancel_note' => $note !== '' ? $note : null,
                    ];
                    $message = 'Reservation cancelled.';
                    $newStatus = 'cancelled';
                    break;
            }

            Database::update('reservations', $changes, 'id = ?', [$id]);

            return $res;
        });

        Audit::log(
            'reservation.' . $action,
            sprintf(
                '%s %s (%s, %s – %s)',
                ucfirst($action),
                $result['code'],
                $result['area_name'],
                fmt_datetime($result['starts_at'], 'd M Y H:i'),
                fmt_time($result['ends_at'])
            ),
            'reservation',
            $id
        );

        return ['status' => $newStatus, 'message' => $message];
    }

    /**
     * Permanently delete a reservation (administrators only at the call site).
     *
     * @param array<string, mixed> $actor
     */
    public static function delete(int $id, array $actor): void
    {
        $res = self::find($id);
        if ($res === null) {
            throw new DomainException('Reservation not found.');
        }

        Database::delete('reservations', 'id = ?', [$id]);

        Audit::log(
            'reservation.delete',
            sprintf(
                'Deleted %s (%s, %s – %s)',
                $res['code'],
                $res['area_name'],
                fmt_datetime($res['starts_at'], 'd M Y H:i'),
                fmt_time($res['ends_at'])
            ),
            'reservation',
            $id
        );
    }

    /**
     * Finish reservations whose end time has passed.
     */
    public static function autoComplete(): void
    {
        try {
            Database::run(
                "UPDATE reservations
                 SET status = 'completed',
                     completed_at = COALESCE(completed_at, ends_at),
                     updated_at = NOW()
                 WHERE status IN ('approved', 'checked_in') AND ends_at < NOW()"
            );
        } catch (\Throwable $e) {
            error_log('[ASM] auto-complete failed: ' . $e->getMessage());
        }
    }

    /**
     * @return array{today: int, pending: int, upcoming: int, week: int}
     */
    public static function stats(?int $viewerId, bool $viewAll): array
    {
        $scope = $viewAll ? '' : ' AND user_id = ?';
        $params = $viewAll ? [] : [(int) $viewerId];

        $today = (int) Database::value(
            "SELECT COUNT(*) FROM reservations
             WHERE DATE(starts_at) = CURDATE()
               AND status IN ('pending','approved','checked_in','completed')" . $scope,
            $params
        );

        $pending = (int) Database::value(
            "SELECT COUNT(*) FROM reservations WHERE status = 'pending'" . $scope,
            $params
        );

        $upcoming = (int) Database::value(
            "SELECT COUNT(*) FROM reservations
             WHERE status IN ('approved','checked_in')
               AND starts_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)" . $scope,
            $params
        );

        $week = (int) Database::value(
            "SELECT COUNT(*) FROM reservations
             WHERE starts_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
               AND starts_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
               AND status NOT IN ('cancelled','rejected')" . $scope,
            $params
        );

        return ['today' => $today, 'pending' => $pending, 'upcoming' => $upcoming, 'week' => $week];
    }

    /**
     * Reservation counts per status (plus "all") for the current scope.
     *
     * @return array<string, int>
     */
    public static function statusCounts(?int $viewerId, bool $viewAll): array
    {
        $scope = $viewAll ? '' : ' WHERE user_id = ?';
        $params = $viewAll ? [] : [(int) $viewerId];

        $rows = Database::fetchAll(
            'SELECT status, COUNT(*) AS c FROM reservations' . $scope . ' GROUP BY status',
            $params
        );

        $counts = ['all' => 0];
        foreach (array_keys(self::STATUSES) as $status) {
            $counts[$status] = 0;
        }

        foreach ($rows as $row) {
            $status = (string) $row['status'];
            if (isset($counts[$status])) {
                $counts[$status] = (int) $row['c'];
                $counts['all'] += (int) $row['c'];
            }
        }

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function forDay(string $date, ?int $viewerId, bool $viewAll): array
    {
        $scope = $viewAll ? '' : ' AND r.user_id = ?';
        $params = [$date];
        if (!$viewAll) {
            $params[] = (int) $viewerId;
        }

        return Database::fetchAll(
            self::BASE_SELECT
            . " WHERE DATE(r.starts_at) = ?
                AND r.status IN ('pending','approved','checked_in','completed')" . $scope
            . ' ORDER BY r.starts_at ASC LIMIT 100',
            $params
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function pendingApprovals(int $limit = 6): array
    {
        return Database::fetchAll(
            self::BASE_SELECT . " WHERE r.status = 'pending' ORDER BY r.starts_at ASC LIMIT " . (int) $limit
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function upcomingForUser(int $userId, int $limit = 6): array
    {
        return Database::fetchAll(
            self::BASE_SELECT
            . " WHERE r.user_id = ?
                AND r.status IN ('pending','approved','checked_in')
                AND r.ends_at >= NOW()
              ORDER BY r.starts_at ASC LIMIT " . (int) $limit,
            [$userId]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function forCalendar(
        string $from,
        string $to,
        ?int $areaId,
        ?int $viewerId,
        bool $viewAll
    ): array {
        $where = [
            'r.starts_at >= ?',
            'r.starts_at < ?',
            "r.status IN ('pending','approved','checked_in','completed')",
        ];
        $params = [$from, $to];

        if ($areaId !== null && $areaId > 0) {
            $where[] = 'r.area_id = ?';
            $params[] = $areaId;
        }

        if (!$viewAll) {
            $where[] = 'r.user_id = ?';
            $params[] = (int) $viewerId;
        }

        return Database::fetchAll(
            self::BASE_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY r.starts_at ASC',
            $params
        );
    }

    /**
     * Reservations per day over the last N days (cancelled/rejected excluded).
     *
     * @return list<array{date: string, count: int}>
     */
    public static function dailyCounts(int $days, ?int $viewerId, bool $viewAll): array
    {
        $days = max(1, $days);
        $start = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $end = date('Y-m-d 00:00:00', strtotime('+1 day'));

        $scope = $viewAll ? '' : ' AND user_id = ?';
        $params = [$start, $end];
        if (!$viewAll) {
            $params[] = (int) $viewerId;
        }

        $rows = Database::fetchAll(
            "SELECT DATE(starts_at) AS d, COUNT(*) AS c
             FROM reservations
             WHERE starts_at >= ? AND starts_at < ?
               AND status NOT IN ('cancelled','rejected')" . $scope
            . ' GROUP BY DATE(starts_at)',
            $params
        );

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['d']] = (int) $row['c'];
        }

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $series[] = ['date' => $date, 'count' => $counts[$date] ?? 0];
        }

        return $series;
    }

    /* ---------------------------------------------------------------------
     | Authorization helpers
     * ------------------------------------------------------------------ */

    public static function canView(?array $res): bool
    {
        if ($res === null || !Auth::check()) {
            return false;
        }

        return Auth::can('reservations.view_all') || (int) $res['user_id'] === (int) Auth::id();
    }

    public static function canEdit(?array $res): bool
    {
        if ($res === null || !Auth::check()) {
            return false;
        }
        if (!in_array((string) $res['status'], ['pending', 'approved'], true)) {
            return false;
        }
        if ((int) strtotime((string) $res['starts_at']) <= time()) {
            return false;
        }
        if (Auth::can('reservations.edit_any')) {
            return true;
        }

        return Auth::can('reservations.edit_own') && (int) $res['user_id'] === (int) Auth::id();
    }

    public static function canCancel(?array $res): bool
    {
        if ($res === null || !Auth::check()) {
            return false;
        }
        if (!in_array((string) $res['status'], ['pending', 'approved', 'checked_in'], true)) {
            return false;
        }
        if (Auth::can('reservations.cancel_any')) {
            return true;
        }

        return Auth::can('reservations.cancel_own') && (int) $res['user_id'] === (int) Auth::id();
    }

    public static function canCheckIn(?array $res): bool
    {
        return $res !== null
            && (string) $res['status'] === 'approved'
            && Auth::can('reservations.checkin');
    }

    public static function canComplete(?array $res): bool
    {
        return $res !== null
            && (string) $res['status'] === 'checked_in'
            && Auth::can('reservations.checkin');
    }

    public static function canDelete(?array $res): bool
    {
        return $res !== null && Auth::can('reservations.delete');
    }

    /* ---------------------------------------------------------------------
     | Validation
     * ------------------------------------------------------------------ */

    /**
     * @param array<string, mixed> $area
     */
    public static function assertSchedule(
        array $area,
        string $startsAt,
        string $endsAt,
        int $attendees,
        bool $allowPastStart = false
    ): void {
        $start = strtotime($startsAt);
        $end = strtotime($endsAt);

        if ($start === false || $end === false) {
            throw new DomainException('Enter a valid date and time range.');
        }
        if ($end <= $start) {
            throw new DomainException('The end time must be after the start time.');
        }

        $duration = (int) round(($end - $start) / 60);
        $minMinutes = max(1, (int) config('reservation.min_minutes', 15));
        if ($duration < $minMinutes) {
            throw new DomainException(sprintf('Reservations must last at least %d minutes.', $minMinutes));
        }

        $maxHours = max(1, (int) config('reservation.max_hours', 12));
        if ($duration > $maxHours * 60) {
            throw new DomainException(sprintf('Reservations cannot be longer than %d hours.', $maxHours));
        }

        if (!$allowPastStart && $start < time() - 300) {
            throw new DomainException('The start time cannot be in the past.');
        }

        $advanceDays = max(1, (int) config('reservation.advance_days', 365));
        if ($start > time() + $advanceDays * 86400) {
            throw new DomainException(sprintf('Reservations can only be made up to %d days in advance.', $advanceDays));
        }

        if (date('Y-m-d', $start) !== date('Y-m-d', $end)) {
            throw new DomainException('A reservation must start and end on the same day.');
        }

        $opens = substr((string) $area['opens_at'], 0, 5);
        $closes = substr((string) $area['closes_at'], 0, 5);
        $startTime = date('H:i', $start);
        $endTime = date('H:i', $end);

        if ($startTime < $opens || $endTime > $closes) {
            throw new DomainException(sprintf(
                '%s can only be booked between %s and %s.',
                (string) $area['name'],
                $opens,
                $closes
            ));
        }

        if ($attendees < 1) {
            throw new DomainException('The number of attendees must be at least 1.');
        }
        if ($attendees > (int) $area['capacity']) {
            throw new DomainException(sprintf(
                '%s holds a maximum of %d attendees.',
                (string) $area['name'],
                (int) $area['capacity']
            ));
        }
    }

    /* ---------------------------------------------------------------------
     | Internals
     * ------------------------------------------------------------------ */

    /**
     * @param array<string, mixed> $filters
     * @return array{0: list<string>, 1: list<mixed>}
     */
    private static function filterConditions(array $filters, ?int $viewerId, bool $viewAll): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!$viewAll) {
            $where[] = 'r.user_id = ?';
            $params[] = (int) $viewerId;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status !== '' && $status !== 'all' && array_key_exists($status, self::STATUSES)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $areaId = (int) ($filters['area_id'] ?? 0);
        if ($areaId > 0) {
            $where[] = 'r.area_id = ?';
            $params[] = $areaId;
        }

        $date = trim((string) ($filters['date'] ?? ''));
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where[] = 'DATE(r.starts_at) = ?';
            $params[] = $date;
        }

        $from = trim((string) ($filters['from'] ?? ''));
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $where[] = 'r.starts_at >= ?';
            $params[] = $from . ' 00:00:00';
        }

        $to = trim((string) ($filters['to'] ?? ''));
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $where[] = 'r.starts_at <= ?';
            $params[] = $to . ' 23:59:59';
        }

        if (!empty($filters['mine']) && $viewerId !== null) {
            $where[] = 'r.user_id = ?';
            $params[] = (int) $viewerId;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $where[] = '(r.title LIKE ? OR r.code LIKE ? OR u.full_name LIKE ? OR a.name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        return [$where, $params];
    }

    private static function assertNoOverlap(int $areaId, string $startsAt, string $endsAt, ?int $excludeId): void
    {
        $sql = "SELECT code, starts_at, ends_at
                FROM reservations
                WHERE area_id = ?
                  AND status IN ('pending','approved','checked_in')
                  AND starts_at < ?
                  AND ends_at > ?";
        $params = [$areaId, $endsAt, $startsAt];

        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }

        $sql .= ' ORDER BY starts_at ASC LIMIT 1';
        $conflict = Database::fetch($sql, $params);

        if ($conflict !== null) {
            throw new DomainException(sprintf(
                'That time slot is already booked (%s, %s – %s). Choose another time or area.',
                (string) $conflict['code'],
                fmt_datetime((string) $conflict['starts_at'], 'd M Y H:i'),
                fmt_time((string) $conflict['ends_at'])
            ));
        }
    }

    /**
     * @param array<string, mixed> $actor
     */
    private static function guardPermission(string $permission): void
    {
        if (!Auth::can($permission)) {
            throw new DomainException('You do not have permission to perform this action.');
        }
    }

    private static function generateCode(): string
    {
        $prefix = (string) config('reservation.code_prefix', 'RSV');

        return sprintf('%s-%s-%s', $prefix, date('ymd'), strtoupper(bin2hex(random_bytes(2))));
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
