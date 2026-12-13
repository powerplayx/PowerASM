<?php

declare(strict_types=1);

/**
 * End-to-end smoke test for Area Smart Reservation.
 *
 *   php -S 127.0.0.1:8123 router.php      # in another terminal
 *   php tests/smoke.php http://127.0.0.1:8123
 *
 * The script exercises authentication, the four roles, the reservation
 * workflow, area management, user management and CSV export. Its fixtures are
 * removed again at the end, so it can be run repeatedly against a dev database.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Database;

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8123', '/');
$checks = 0;
$failures = [];

function check(string $label, bool $condition, string $detail = ''): void
{
    global $checks, $failures;
    $checks++;

    if ($condition) {
        echo "  PASS  {$label}\n";

        return;
    }

    $failures[] = $label . ($detail !== '' ? " — {$detail}" : '');
    echo "  FAIL  {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

function csrf_token(string $html): string
{
    if (preg_match('/name="_token"\s+value="([^"]+)"/', $html, $matches) === 1) {
        return $matches[1];
    }

    throw new RuntimeException('CSRF token not found in response');
}

function relative_location(string $location): string
{
    if ($location === '') {
        return '/';
    }

    $path = (string) (parse_url($location, PHP_URL_PATH) ?? '/');
    $query = parse_url($location, PHP_URL_QUERY);

    return $path . (is_string($query) && $query !== '' ? '?' . $query : '');
}

final class TestClient
{
    private string $jar;
    /** @var CurlHandle */
    private $curl;
    private string $base;

    public function __construct(string $base)
    {
        $this->base = $base;
        $this->jar = tempnam(sys_get_temp_dir(), 'asm_cookie_') ?: sys_get_temp_dir() . '/asm_cookie';
        touch($this->jar);

        $this->curl = curl_init();
    }

    /**
     * @return array{status: int, body: string, location: string}
     */
    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{status: int, body: string, location: string}
     */
    public function post(string $path, array $data): array
    {
        return $this->request('POST', $path, $data);
    }

    /**
     * @param array{status: int, body: string, location: string} $response
     * @return array{status: int, body: string, location: string}
     */
    public function follow(array $response): array
    {
        if ($response['status'] < 300 || $response['status'] >= 400 || $response['location'] === '') {
            return $response;
        }

        return $this->get(relative_location($response['location']));
    }

    /**
     * @param array<string, mixed>|null $data
     * @return array{status: int, body: string, location: string}
     */
    private function request(string $method, string $path, ?array $data = null): array
    {
        $status = 0;
        $location = '';

        curl_setopt($this->curl, CURLOPT_URL, $this->base . '/' . ltrim($path, '/'));
        curl_setopt($this->curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($this->curl, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($this->curl, CURLOPT_COOKIEJAR, $this->jar);
        curl_setopt($this->curl, CURLOPT_COOKIEFILE, $this->jar);
        curl_setopt($this->curl, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($this->curl, CURLOPT_TIMEOUT, 20);
        curl_setopt($this->curl, CURLOPT_HTTPHEADER, ['Accept: text/html, text/csv']);
        curl_setopt($this->curl, CURLOPT_HEADERFUNCTION, static function ($handle, string $header) use (&$status, &$location): int {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
                $status = (int) $matches[1];
                $location = '';
            } elseif (stripos($header, 'Location:') === 0) {
                $location = trim(substr($header, 9));
            }

            return strlen($header);
        });

        if ($method === 'POST') {
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($data ?? []));
        } else {
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, null);
        }

        $body = curl_exec($this->curl);

        if ($body === false) {
            throw new RuntimeException('Request failed: ' . curl_error($this->curl) . ' (' . $method . ' ' . $path . ')');
        }

        return ['status' => $status, 'body' => (string) $body, 'location' => $location];
    }

    public function __destruct()
    {
        if (is_file($this->jar)) {
            @unlink($this->jar);
        }
    }
}

/**
 * @return array{0: TestClient, 1: int}
 */
function login(string $base, string $username, string $password): array
{
    $client = new TestClient($base);
    $page = $client->get('/login.php');
    check("{$username}: login page loads", $page['status'] === 200 && str_contains($page['body'], 'Sign in to your workspace'), 'status ' . $page['status']);

    $response = $client->post('/login.php', [
        '_token' => csrf_token($page['body']),
        'login' => $username,
        'password' => $password,
        'next' => '',
    ]);

    check("{$username}: credentials accepted", $response['status'] === 302 && str_contains(relative_location($response['location']), 'dashboard.php'), 'status ' . $response['status'] . ' → ' . $response['location']);

    return [$client, $response['status']];
}

function create_reservation(TestClient $client, int $areaId, array $overrides): array
{
    $page = $client->get('/reservation-edit.php');
    if ($page['status'] !== 200) {
        return $page;
    }

    $data = array_merge([
        '_token' => csrf_token($page['body']),
        'area_id' => $areaId,
        'title' => 'SMOKE booking',
        'purpose' => 'Automated smoke test',
        'attendees' => 5,
        'date' => date('Y-m-d', strtotime('+1 day')),
        'start_time' => '09:00',
        'end_time' => '10:00',
        'notes' => 'Created by tests/smoke.php',
    ], $overrides);

    return $client->post('/reservation-edit.php', $data);
}

function reservation_id_from(array $response): int
{
    if (preg_match('/reservation-view\.php\?id=(\d+)/', $response['location'], $matches) === 1) {
        return (int) $matches[1];
    }

    return 0;
}

function post_action(TestClient $client, int $id, string $action, string $note = ''): array
{
    $view = $client->get('/reservation-view.php?id=' . $id);
    if ($view['status'] !== 200) {
        return $view;
    }

    return $client->post('/reservation-action.php', [
        '_token' => csrf_token($view['body']),
        'id' => $id,
        'action' => $action,
        'note' => $note,
    ]);
}

/* -------------------------------------------------------------------------
 | Clean-up any fixtures left behind by an interrupted earlier run
 * ---------------------------------------------------------------------- */

function clean_fixtures(): void
{
    $area = Database::value('SELECT id FROM areas WHERE code = ?', ['SMOKE']);
    if ($area !== null) {
        Database::delete('reservations', 'area_id = ?', [(int) $area]);
        Database::delete('areas', 'id = ?', [(int) $area]);
    }

    Database::delete('reservations', "title LIKE 'SMOKE %'");
    Database::delete('users', "username LIKE 'smoke%'");
    Database::delete('activity_log', "description LIKE '%SMOKE%'");
    Database::delete('login_attempts', "username LIKE 'smoke%'");
}

echo "\nArea Smart Reservation — smoke test\n";
echo "Base URL: {$base}\n\n";

clean_fixtures();

$adminRole = Database::fetch('SELECT id FROM roles WHERE slug = ?', ['administrator']);
$registerRole = Database::fetch('SELECT id FROM roles WHERE slug = ?', ['register']);
$managerRole = Database::fetch('SELECT id FROM roles WHERE slug = ?', ['manager']);

if ($adminRole === null || $registerRole === null || $managerRole === null) {
    fwrite(STDERR, "Roles are not seeded. Run: php scripts/install.php\n");
    exit(1);
}

/* -------------------------------------------------------------------------
 | Administrator
 * ---------------------------------------------------------------------- */

echo "Administrator\n";

[$admin] = login($base, 'admin', 'Admin@ASM2026');
$dashboard = $admin->get('/dashboard.php');
check('admin: dashboard renders', $dashboard['status'] === 200 && str_contains($dashboard['body'], 'Dashboard'));

// Create an always-open test area through the UI.
$areaForm = $admin->get('/area-edit.php');
check('admin: area form loads', $areaForm['status'] === 200 && str_contains($areaForm['body'], 'New area'));

$areaResponse = $admin->post('/area-edit.php', [
    '_token' => csrf_token($areaForm['body']),
    'name' => 'SMOKE Test Area',
    'code' => 'SMOKE',
    'location' => 'Test wing',
    'description' => 'Temporary area used by the smoke test.',
    'capacity' => 50,
    'opens_at' => '00:00',
    'closes_at' => '23:59',
    'color' => '#0ea5e9',
    'is_active' => '1',
]);
check('admin: area created', $areaResponse['status'] === 302, 'status ' . $areaResponse['status']);

$areaId = (int) (Database::value('SELECT id FROM areas WHERE code = ?', ['SMOKE']) ?? 0);
check('admin: area persisted', $areaId > 0);

// Create an approved booking (admins are auto-approved).
$created = create_reservation($admin, $areaId, [
    'title' => 'SMOKE Admin booking',
    'date' => date('Y-m-d', strtotime('+1 day')),
    'start_time' => '09:00',
    'end_time' => '10:00',
]);
$adminBookingId = reservation_id_from($created);
check('admin: booking created', $adminBookingId > 0, 'status ' . $created['status']);

$adminStatus = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$adminBookingId]);
check('admin: booking auto-approved', $adminStatus === 'approved', 'status ' . $adminStatus);

$adminView = $admin->get('/reservation-view.php?id=' . $adminBookingId);
check('admin: booking detail renders', $adminView['status'] === 200 && str_contains($adminView['body'], 'SMOKE Admin booking'));

// Overlap protection.
$overlap = create_reservation($admin, $areaId, [
    'title' => 'SMOKE Overlap',
    'date' => date('Y-m-d', strtotime('+1 day')),
    'start_time' => '09:30',
    'end_time' => '10:30',
]);
check(
    'admin: overlapping booking rejected',
    $overlap['status'] === 200 && str_contains($overlap['body'], 'already booked'),
    'status ' . $overlap['status']
);

// Check-in and complete an on-site booking.
$start = time() + 30 * 60;
$end = $start + 60 * 60;
$checkinCreated = false;
if (date('Y-m-d', $start) === date('Y-m-d', $end)) {
    $created = create_reservation($admin, $areaId, [
        'title' => 'SMOKE Check-in',
        'date' => date('Y-m-d', $start),
        'start_time' => date('H:i', $start),
        'end_time' => date('H:i', $end),
    ]);
    $checkinId = reservation_id_from($created);

    if ($checkinId > 0) {
        $checkinCreated = true;
        $response = post_action($admin, $checkinId, 'checkin');
        $status = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$checkinId]);
        check('admin: check-in works', $response['status'] === 302 && $status === 'checked_in', 'status ' . $status);

        $response = post_action($admin, $checkinId, 'complete');
        $status = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$checkinId]);
        check('admin: complete works', $response['status'] === 302 && $status === 'completed', 'status ' . $status);
    }
}
check('admin: check-in scenario executed', $checkinCreated, 'the current time crosses midnight');

// CSRF enforcement.
$badPost = $admin->post('/area-action.php', ['id' => $areaId, 'action' => 'toggle']);
check('admin: CSRF token is enforced', $badPost['status'] === 419, 'status ' . $badPost['status']);

// Core pages.
$usersPage = $admin->get('/users.php');
check('admin: users page renders', $usersPage['status'] === 200 && str_contains($usersPage['body'], '@admin'));

$rolesPage = $admin->get('/roles.php');
check('admin: roles matrix renders', $rolesPage['status'] === 200 && str_contains($rolesPage['body'], 'Permission matrix'));

$activityPage = $admin->get('/activity.php');
check('admin: activity log renders', $activityPage['status'] === 200 && str_contains($activityPage['body'], 'reservation.create'));

$month = date('Y-m', strtotime('+1 day'));
$calendarPage = $admin->get('/calendar.php?month=' . $month);
check('admin: calendar shows booking', $calendarPage['status'] === 200 && str_contains($calendarPage['body'], 'SMOKE Admin booking'));

$export = $admin->get('/export.php?q=SMOKE');
check(
    'admin: CSV export works',
    $export['status'] === 200 && str_contains($export['body'], 'SMOKE Admin booking') && str_contains($export['body'], 'Code,Title,Area'),
    'status ' . $export['status']
);

$floorplanPage = $admin->get('/floorplan.php');
check(
    'admin: floor plan editor renders',
    $floorplanPage['status'] === 200 && str_contains($floorplanPage['body'], 'Floor plan'),
    'status ' . $floorplanPage['status']
);

$guest = new TestClient($base);
$guestImage = $guest->get('/floorplan-image.php');
check(
    'guest: floor plan image is protected',
    $guestImage['status'] === 302 && str_contains($guestImage['location'], 'login.php'),
    'status ' . $guestImage['status']
);
unset($guest);

/* -------------------------------------------------------------------------
 | Register
 * ---------------------------------------------------------------------- */

echo "\nRegister\n";

[$register] = login($base, 'register', 'Register@ASM2026');
$dashboard = $register->get('/dashboard.php');
check('register: dashboard renders', $dashboard['status'] === 200);

$registerFloorplan = $register->get('/floorplan.php');
check('register: can view the floor plan', $registerFloorplan['status'] === 200);

$registerFloorplanPost = $register->post('/floorplan.php', ['action' => '__permission_probe__']);
check('register: cannot edit the floor plan', $registerFloorplanPost['status'] === 403);

$created = create_reservation($register, $areaId, [
    'title' => 'SMOKE Register request',
    'date' => date('Y-m-d', strtotime('+1 day')),
    'start_time' => '11:00',
    'end_time' => '12:00',
]);
$requestId = reservation_id_from($created);
$requestStatus = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$requestId]);
check('register: request is pending', $requestId > 0 && $requestStatus === 'pending', 'status ' . $requestStatus);

$view = $register->get('/reservation-view.php?id=' . $requestId);
check('register: request detail renders', $view['status'] === 200 && str_contains($view['body'], 'Pending approval'));

$forbiddenUsers = $register->get('/users.php');
check('register: user directory denied', $forbiddenUsers['status'] === 403, 'status ' . $forbiddenUsers['status']);

$forbiddenRoles = $register->get('/roles.php');
check('register: roles page denied', $forbiddenRoles['status'] === 403);

$forbiddenActivity = $register->get('/activity.php');
check('register: activity log denied', $forbiddenActivity['status'] === 403);

$forbiddenExport = $register->get('/export.php');
check('register: CSV export denied', $forbiddenExport['status'] === 403);

$deniedApprove = post_action($register, $requestId, 'approve');
$statusAfter = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$requestId]);
check('register: cannot approve own request', $deniedApprove['status'] === 302 && $statusAfter === 'pending', 'status ' . $statusAfter);

$flash = $register->get('/reservations.php');
check('register: permission error shown', str_contains($flash['body'], 'do not have permission'));

$created = create_reservation($register, $areaId, [
    'title' => 'SMOKE Reject request',
    'date' => date('Y-m-d', strtotime('+1 day')),
    'start_time' => '13:00',
    'end_time' => '14:00',
]);
$rejectId = reservation_id_from($created);
check('register: second request created', $rejectId > 0);

/* -------------------------------------------------------------------------
 | Manager
 * ---------------------------------------------------------------------- */

echo "\nManager\n";

[$manager] = login($base, 'manager', 'Manager@ASM2026');
$dashboard = $manager->get('/dashboard.php');
check('manager: dashboard highlights approvals', $dashboard['status'] === 200 && str_contains($dashboard['body'], 'Needs approval'));

$usersPage = $manager->get('/users.php');
check('manager: can view user directory', $usersPage['status'] === 200 && str_contains($usersPage['body'], 'Users'));
check('manager: cannot create users', !str_contains($usersPage['body'], 'New user'));

$managerUserPost = $manager->post('/user-edit.php', ['id' => 0]);
check('manager: user management denied', $managerUserPost['status'] === 403);

$areaForm = $manager->get('/area-edit.php');
check('manager: can manage areas', $areaForm['status'] === 200);

$approve = post_action($manager, $requestId, 'approve', 'Approved by smoke test');
$status = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$requestId]);
check('manager: approves request', $approve['status'] === 302 && $status === 'approved', 'status ' . $status);

$view = $manager->get('/reservation-view.php?id=' . $requestId);
check('manager: approval visible', str_contains($view['body'], 'Approved'));

$rejectNoReason = post_action($manager, $rejectId, 'reject', '');
$status = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$rejectId]);
check('manager: rejection requires reason', $rejectNoReason['status'] === 302 && $status === 'pending', 'status ' . $status);

$reject = post_action($manager, $rejectId, 'reject', 'Area needed for maintenance');
$status = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$rejectId]);
check('manager: rejects request with reason', $reject['status'] === 302 && $status === 'rejected', 'status ' . $status);

$view = $manager->get('/reservation-view.php?id=' . $rejectId);
check('manager: rejection reason visible', str_contains($view['body'], 'Area needed for maintenance'));

$created = create_reservation($manager, $areaId, [
    'title' => 'SMOKE Manager booking',
    'date' => date('Y-m-d', strtotime('+2 days')),
    'start_time' => '15:00',
    'end_time' => '16:00',
]);
$managerBookingId = reservation_id_from($created);
$status = (string) Database::value('SELECT status FROM reservations WHERE id = ?', [$managerBookingId]);
check('manager: own booking auto-approved', $status === 'approved', 'status ' . $status);

/* -------------------------------------------------------------------------
 | Viewer
 * ---------------------------------------------------------------------- */

echo "\nViewer\n";

[$viewer] = login($base, 'viewer', 'Viewer@ASM2026');
$dashboard = $viewer->get('/dashboard.php');
check('viewer: dashboard renders', $dashboard['status'] === 200);

$viewerFloorplan = $viewer->get('/floorplan.php');
check('viewer: can view the floor plan', $viewerFloorplan['status'] === 200);

$viewerFloorplanPost = $viewer->post('/floorplan.php', ['action' => '__permission_probe__']);
check('viewer: cannot edit the floor plan', $viewerFloorplanPost['status'] === 403);

$viewerUsers = $viewer->get('/users.php');
check('viewer: user directory denied', $viewerUsers['status'] === 403);

$viewerCreate = $viewer->get('/reservation-edit.php');
check('viewer: booking creation denied', $viewerCreate['status'] === 403);

$viewerExport = $viewer->get('/export.php');
check('viewer: export denied', $viewerExport['status'] === 403);

$viewerDetail = $viewer->get('/reservation-view.php?id=' . $adminBookingId);
check('viewer: can read booking details', $viewerDetail['status'] === 200 && str_contains($viewerDetail['body'], 'SMOKE Admin booking'));

$viewerCalendar = $viewer->get('/calendar.php?month=' . $month);
check('viewer: calendar renders', $viewerCalendar['status'] === 200);

/* -------------------------------------------------------------------------
 | Administrator — user management & profile
 * ---------------------------------------------------------------------- */

echo "\nUser management\n";

$userForm = $admin->get('/user-edit.php');
check('admin: user form loads', $userForm['status'] === 200 && str_contains($userForm['body'], 'New user'));

$createUser = $admin->post('/user-edit.php', [
    '_token' => csrf_token($userForm['body']),
    'full_name' => 'SMOKE Test User',
    'username' => 'smokeuser',
    'email' => 'smokeuser@asm.local',
    'phone' => '+66 800 000 000',
    'department' => 'QA',
    'role_id' => (int) $registerRole['id'],
    'is_active' => '1',
    'password' => 'Smoke@1234',
    'password_confirmation' => 'Smoke@1234',
]);
check('admin: user created', $createUser['status'] === 302, 'status ' . $createUser['status']);

$smokeUser = Database::fetch('SELECT * FROM users WHERE username = ?', ['smokeuser']);
check('admin: user persisted with hashed password', $smokeUser !== null && password_verify('Smoke@1234', (string) $smokeUser['password_hash']));
check('admin: new user has Register role', $smokeUser !== null && (int) $smokeUser['role_id'] === (int) $registerRole['id']);

$editForm = $admin->get('/user-edit.php?id=' . (int) $smokeUser['id']);
check('admin: user edit form loads', $editForm['status'] === 200 && str_contains($editForm['body'], 'smokeuser'));

$editUser = $admin->post('/user-edit.php?id=' . (int) $smokeUser['id'], [
    '_token' => csrf_token($editForm['body']),
    'full_name' => 'SMOKE Test User',
    'username' => 'smokeuser',
    'email' => 'smokeuser@asm.local',
    'phone' => '',
    'department' => 'QA',
    'role_id' => (int) $managerRole['id'],
    'password' => '',
    'password_confirmation' => '',
]);
check('admin: user updated (deactivated, promoted)', $editUser['status'] === 302);

$smokeUser = Database::fetch('SELECT * FROM users WHERE username = ?', ['smokeuser']);
check('admin: role change persisted', $smokeUser !== null && (int) $smokeUser['role_id'] === (int) $managerRole['id']);
check('admin: deactivation persisted', $smokeUser !== null && (int) $smokeUser['is_active'] === 0);

$disabledLogin = new TestClient($base);
$page = $disabledLogin->get('/login.php');
$attempt = $disabledLogin->post('/login.php', [
    '_token' => csrf_token($page['body']),
    'login' => 'smokeuser',
    'password' => 'Smoke@1234',
    'next' => '',
]);
check(
    'disabled account cannot sign in',
    $attempt['status'] === 200 && str_contains($attempt['body'], 'disabled'),
    'status ' . $attempt['status']
);
unset($disabledLogin);

$searchUsers = $admin->get('/users.php?q=smokeuser');
check('admin: user search works', $searchUsers['status'] === 200 && str_contains($searchUsers['body'], 'SMOKE Test User'));

// Self-protection: an administrator cannot deactivate themselves.
$selfForm = $admin->get('/user-edit.php?id=' . (int) $adminRole['id']);
$adminRow = Database::fetch('SELECT * FROM users WHERE username = ?', ['admin']);
$selfEdit = $admin->post('/user-edit.php?id=' . (int) $adminRow['id'], [
    '_token' => csrf_token($selfForm['body']),
    'full_name' => (string) $adminRow['full_name'],
    'username' => 'admin',
    'email' => (string) $adminRow['email'],
    'phone' => (string) ($adminRow['phone'] ?? ''),
    'department' => (string) ($adminRow['department'] ?? ''),
    'role_id' => (int) $adminRow['role_id'],
    'password' => '',
    'password_confirmation' => '',
]);
$adminRowAfter = Database::fetch('SELECT is_active FROM users WHERE id = ?', [(int) $adminRow['id']]);
check('admin: cannot deactivate self', $selfEdit['status'] === 302 && (int) $adminRowAfter['is_active'] === 1);

// Profile validation.
$profilePage = $admin->get('/profile.php');
check('admin: profile renders', $profilePage['status'] === 200 && str_contains($profilePage['body'], 'Change password'));

$badProfile = $admin->post('/profile.php', [
    '_token' => csrf_token($profilePage['body']),
    'action' => 'profile',
    'full_name' => (string) $adminRow['full_name'],
    'email' => 'not-an-email',
    'phone' => '',
    'department' => '',
]);
check('admin: profile validates email', $badProfile['status'] === 200 && str_contains($badProfile['body'], 'valid email'));

$badPassword = $admin->post('/profile.php', [
    '_token' => csrf_token($profilePage['body']),
    'action' => 'password',
    'current_password' => 'wrong-password',
    'password' => 'NewPass@1234',
    'password_confirmation' => 'NewPass@1234',
]);
check('admin: password change verifies current password', $badPassword['status'] === 200 && str_contains($badPassword['body'], 'current password is incorrect'));

/* -------------------------------------------------------------------------
 | Logout
 * ---------------------------------------------------------------------- */

$dashboard = $admin->get('/dashboard.php');
$logout = $admin->post('/logout.php', ['_token' => csrf_token($dashboard['body'])]);
check('admin: logout redirects', $logout['status'] === 302, 'status ' . $logout['status']);

$afterLogout = $admin->get('/dashboard.php');
check(
    'admin: dashboard protected after logout',
    $afterLogout['status'] === 302 && str_contains($afterLogout['location'], 'login.php'),
    'status ' . $afterLogout['status']
);

/* -------------------------------------------------------------------------
 | Clean up fixtures
 * ---------------------------------------------------------------------- */

clean_fixtures();

echo "\n" . str_repeat('─', 52) . "\n";
printf("  %d checks, %d failure(s)\n", $checks, count($failures));

if ($failures !== []) {
    echo "\n  Failures:\n";
    foreach ($failures as $failure) {
        echo "   • {$failure}\n";
    }
    echo "\n";
    exit(1);
}

echo "  All checks passed.\n\n";
exit(0);
