<?php

declare(strict_types=1);

/**
 * Area Smart Reservation — installer.
 *
 *   php scripts/install.php              create tables and seed defaults
 *   php scripts/install.php --demo       also add sample reservations
 *   php scripts/install.php --fresh --force
 *                                        DESTRUCTIVE: drop all ASM tables first
 *
 * The installer is idempotent: existing users keep their passwords and the
 * role/permission defaults are restored.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This installer can only be run from the command line.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Database;
use App\Models\Zipcode;
use App\Permissions;

$options = getopt('', ['fresh', 'force', 'demo', 'help']);

if (isset($options['help'])) {
    echo <<<TXT
    Area Smart Reservation installer

      php scripts/install.php                 Create tables and seed defaults
      php scripts/install.php --demo          Also seed sample reservations
      php scripts/install.php --fresh --force Recreate every ASM table (destructive)

    TXT;
    exit(0);
}

$fresh = isset($options['fresh']);
$force = isset($options['force']);
$demo = isset($options['demo']);

$config = (array) config('db');

echo "\n";
echo "  Area Smart Reservation — installer\n";
echo "  Database: {$config['name']} @ {$config['host']}:{$config['port']} (user: {$config['user']})\n";
echo "\n";

if ($fresh && !$force) {
    fwrite(STDERR, "  Refusing to drop tables without --force.\n\n");
    exit(1);
}

try {
    $pdo = Database::pdo();
} catch (Throwable $e) {
    fwrite(STDERR, '  Database connection failed: ' . $e->getMessage() . "\n\n");
    fwrite(STDERR, "  Make sure MariaDB is running and the database exists. For example:\n");
    fwrite(STDERR, "    mariadb -u {$config['user']} -p -e \"CREATE DATABASE IF NOT EXISTS `{$config['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\"\n\n");
    exit(1);
}

if ($fresh) {
    echo "  Dropping existing ASM tables (foreign key checks disabled)…\n";
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['contract_areas', 'contracts', 'auction_entries', 'auction_areas', 'auctions', 'activity_log', 'login_attempts', 'reservations', 'role_permissions', 'users', 'areas', 'roles', 'zipcodes'] as $table) {
        $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

/* -------------------------------------------------------------------------
 | Schema
 * ---------------------------------------------------------------------- */

$schemaFile = BASE_PATH . '/database/schema.sql';
$schema = file_get_contents($schemaFile);
if ($schema === false) {
    fwrite(STDERR, "  Cannot read database/schema.sql\n");
    exit(1);
}

// Strip full-line comments first so the leading comment block does not hide
// the first CREATE TABLE statement from the splitter.
$schema = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;
$statements = preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];
$applied = 0;

foreach ($statements as $statement) {
    $statement = trim($statement);
    if ($statement === '') {
        continue;
    }
    $pdo->exec($statement);
    $applied++;
}

echo "  Schema ready ({$applied} statements).\n";

// Lightweight migration for installations created before area dimensions were added.
$shapeColumns = array_map(
    static fn (array $column): string => (string) $column['Field'],
    Database::fetchAll('SHOW COLUMNS FROM floorplan_shapes')
);

if (!in_array('width_m', $shapeColumns, true)) {
    $pdo->exec('ALTER TABLE floorplan_shapes
                ADD COLUMN width_m DECIMAL(8,2) NULL AFTER points,
                ADD COLUMN height_m DECIMAL(8,2) NULL AFTER width_m');
    echo "  Added width/height properties to floor plan areas.\n";
}

// Users keep their own contract field positions (their default layout).
$userColumns = array_map(
    static fn (array $column): string => (string) $column['Field'],
    Database::fetchAll('SHOW COLUMNS FROM users')
);
if (!in_array('contract_layout_json', $userColumns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN contract_layout_json LONGTEXT NULL AFTER password_hash');
    echo "  Added the per-user contract layout column.\n";
}
if (!in_array('print_offset_x_mm', $userColumns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN print_offset_x_mm DECIMAL(6,2) NOT NULL DEFAULT 0 AFTER contract_layout_json');
}
if (!in_array('print_offset_y_mm', $userColumns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN print_offset_y_mm DECIMAL(6,2) NOT NULL DEFAULT 0 AFTER print_offset_x_mm');
}
if (!in_array('print_offset_x_mm', $userColumns, true)) {
    echo "  Added the per-user print offset columns.\n";
}

// Contracts gained an area-type based price calculation.
$contractColumns = array_map(
    static fn (array $column): string => (string) $column['Field'],
    Database::fetchAll('SHOW COLUMNS FROM contracts')
);
$contractAdditions = [
    'date_style' => "ADD COLUMN date_style VARCHAR(10) NOT NULL DEFAULT 'thai' AFTER contract_date",
    'date_custom' => 'ADD COLUMN date_custom VARCHAR(120) NULL AFTER date_style',
    'area_type_code' => 'ADD COLUMN area_type_code VARCHAR(8) NULL AFTER area_size',
    'total_sqm' => 'ADD COLUMN total_sqm DECIMAL(10,2) NULL AFTER area_type_code',
    'price_per_sqm' => 'ADD COLUMN price_per_sqm DECIMAL(12,2) NULL AFTER total_sqm',
    'pricing_json' => 'ADD COLUMN pricing_json LONGTEXT NULL AFTER total_amount',
];
$addedContractColumns = 0;
foreach ($contractAdditions as $column => $statement) {
    if (!in_array($column, $contractColumns, true)) {
        $pdo->exec('ALTER TABLE contracts ' . $statement);
        $addedContractColumns++;
    }
}
if ($addedContractColumns > 0) {
    echo "  Added {$addedContractColumns} contract pricing column(s).\n";
}

$zipFile = BASE_PATH . '/storage/tb_zipcode-1.json';
if (is_file($zipFile)) {
    try {
        $zipResult = Zipcode::importFromJson($zipFile);
        echo '  Zipcodes ready (' . $zipResult['valid'] . ' records; '
            . $zipResult['inserted'] . ' inserted, '
            . $zipResult['updated'] . " updated).\n";
    } catch (Throwable $e) {
        echo '  Warning: could not import zipcodes: ' . $e->getMessage() . "\n";
    }
} else {
    echo "  Warning: storage/tb_zipcode-1.json is missing; address search will be empty.\n";
}

$storage = BASE_PATH . '/storage/floorplans';
if (!is_dir($storage) && !mkdir($storage, 0775, true) && !is_dir($storage)) {
    echo "  Warning: could not create storage/floorplans. Create it manually and make it writable.\n";
} else {
    echo "  Floor plan storage ready (storage/floorplans).\n";
}

/* -------------------------------------------------------------------------
 | Roles & permissions
 * ---------------------------------------------------------------------- */

$roleSeed = [
    [
        'slug' => 'administrator',
        'name' => 'Administrator',
        'priority' => 40,
        'description' => 'Full control of reservations, areas, users, roles and settings.',
    ],
    [
        'slug' => 'manager',
        'name' => 'Manager',
        'priority' => 30,
        'description' => 'Approves requests, manages areas and oversees the full schedule.',
    ],
    [
        'slug' => 'contract',
        'name' => 'Contract',
        'priority' => 25,
        'description' => 'Creates contracts and can cancel contracts.',
    ],
    [
        'slug' => 'register',
        'name' => 'Register',
        'priority' => 20,
        'description' => 'Books areas, checks guests in and manages own reservations.',
    ],
    [
        'slug' => 'viewer',
        'name' => 'Viewer',
        'priority' => 10,
        'description' => 'Read-only access to the dashboard, schedule and areas.',
    ],
];

foreach ($roleSeed as $role) {
    $existing = Database::fetch('SELECT id FROM roles WHERE slug = ?', [$role['slug']]);
    if ($existing === null) {
        Database::insert('roles', $role + ['created_at' => now(), 'updated_at' => now()]);
    } else {
        Database::update(
            'roles',
            ['name' => $role['name'], 'priority' => $role['priority'], 'description' => $role['description'], 'updated_at' => now()],
            'slug = ?',
            [$role['slug']]
        );
    }
}

$roleIds = [];
foreach (Database::fetchAll('SELECT id, slug FROM roles') as $row) {
    $roleIds[(string) $row['slug']] = (int) $row['id'];
}

$rolePermissions = [
    'administrator' => Permissions::all(),
    'manager' => [
        'dashboard.view',
        'reservations.view_all',
        'reservations.create',
        'reservations.edit_own',
        'reservations.edit_any',
        'reservations.approve',
        'reservations.checkin',
        'reservations.cancel_own',
        'reservations.cancel_any',
        'reservations.export',
        'contracts.cancel',
        'areas.view',
        'areas.manage',
        'users.view',
        'roles.view',
        'activity.view',
    ],
    'contract' => [
        'dashboard.view',
        'reservations.create',
        'contracts.cancel',
    ],
    'register' => [
        'dashboard.view',
        'reservations.view_all',
        'reservations.create',
        'reservations.edit_own',
        'reservations.checkin',
        'reservations.cancel_own',
        'areas.view',
    ],
    'viewer' => [
        'dashboard.view',
        'reservations.view_all',
        'areas.view',
    ],
];

$knownPermissions = Permissions::all();

foreach ($rolePermissions as $slug => $permissions) {
    $roleId = $roleIds[$slug] ?? null;
    if ($roleId === null) {
        fwrite(STDERR, "  Missing role: {$slug}\n");
        exit(1);
    }

    foreach ($permissions as $permission) {
        if (!in_array($permission, $knownPermissions, true)) {
            fwrite(STDERR, "  Unknown permission \"{$permission}\" for role {$slug}\n");
            exit(1);
        }
    }

    Database::delete('role_permissions', 'role_id = ?', [$roleId]);
    foreach (array_unique($permissions) as $permission) {
        Database::insert('role_permissions', ['role_id' => $roleId, 'permission' => $permission]);
    }
}

echo "  Roles and permissions seeded.\n";

/* -------------------------------------------------------------------------
 | Initial accounts
 * ---------------------------------------------------------------------- */

$seedUsers = [
    ['administrator', 'System Administrator', 'admin', 'admin@asm.local', 'Admin@ASM2026', 'IT'],
    ['manager', 'Reservation Manager', 'manager', 'manager@asm.local', 'Manager@ASM2026', 'Operations'],
    ['register', 'Front Desk Register', 'register', 'register@asm.local', 'Register@ASM2026', 'Front Desk'],
    ['viewer', 'Read-only Viewer', 'viewer', 'viewer@asm.local', 'Viewer@ASM2026', 'Management'],
];

$createdUsers = [];
$existingUsers = [];

foreach ($seedUsers as [$roleSlug, $fullName, $username, $email, $password, $department]) {
    $roleId = $roleIds[$roleSlug];

    if (Database::value('SELECT id FROM users WHERE username = ? OR email = ?', [$username, $email]) !== null) {
        $existingUsers[] = $username;
        continue;
    }

    Database::insert('users', [
        'role_id' => $roleId,
        'full_name' => $fullName,
        'username' => $username,
        'email' => $email,
        'department' => $department,
        'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $createdUsers[] = ['username' => $username, 'password' => $password, 'role' => $roleSlug];
}

echo "  Accounts: " . count($createdUsers) . " created, " . count($existingUsers) . " already present.\n";

/* -------------------------------------------------------------------------
 | Sample areas
 * ---------------------------------------------------------------------- */

$areaCount = (int) Database::value('SELECT COUNT(*) FROM areas');
if ($areaCount === 0) {
    $areas = [
        ['MAIN', 'Main Hall', 'Building A · Ground floor', 'The largest flexible space, suitable for town halls, exhibitions and ceremonies.', 120, '08:00', '20:00', '#0d9488'],
        ['MR-A', 'Meeting Room A', 'Building A · 2nd floor', 'Video-conference ready room with a 12-seat boardroom table.', 12, '08:30', '18:00', '#2563eb'],
        ['MR-B', 'Meeting Room B', 'Building A · 2nd floor', 'Compact meeting room for interviews, reviews and small workshops.', 8, '08:30', '18:00', '#7c3aed'],
        ['TRN', 'Training Room', 'Building B · 1st floor', 'Classroom layout with projector, whiteboard and laptops on request.', 40, '09:00', '17:00', '#d97706'],
        ['OUT', 'Outdoor Court', 'Building C · Rooftop', 'Open-air court for sports, team activities and informal gatherings.', 60, '07:00', '21:00', '#059669'],
    ];

    foreach ($areas as [$code, $name, $location, $description, $capacity, $opens, $closes, $color]) {
        Database::insert('areas', [
            'code' => $code,
            'name' => $name,
            'location' => $location,
            'description' => $description,
            'capacity' => $capacity,
            'opens_at' => $opens . ':00',
            'closes_at' => $closes . ':00',
            'color' => $color,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    echo "  Sample areas created (5).\n";
} else {
    echo "  Areas already configured ({$areaCount}); leaving them untouched.\n";
}

/* -------------------------------------------------------------------------
 | Area types (contract price formulas)
 * ---------------------------------------------------------------------- */

// Codes, descriptions, percentages and prices come from the Motor Expo SRS
// tb_area_type table: full price %, half price %, free %, price per m2.
$areaTypeSeed = [
    ['1.1', '1.1 หมวดเน้นพาณิชย์ (บูธ H,M,V)', 70, 25, 5, 18900],
    ['2.1', '2.1 หมวดพันทาง (ตั้งแต่ 3,000 คันขึ้นไป)', 60, 35, 5, 23000],
    ['2.2', '2.2 หมวดพันทาง (1,000 - 2,999 คัน)', 55, 40, 5, 23000],
    ['3.1', '3.1 หมวดเน้นแสดง 1 (500-999 คัน) และรถมอเตอร์ไซค์ (G)', 50, 25, 25, 23000],
    ['3.2', '3.2 หมวดเน้นแสดง 2 (100 - 499 คัน)  และรถมือสอง (C)', 40, 25, 35, 23000],
    ['3.3', '3.3 หมวดเน้นแสดง 3 (1-99 คัน)', 30, 25, 45, 23000],
    ['3.4', '3.4 หมวดเน้นแสดง 4 (น้อยกว่า 50 คัน)', 20, 25, 55, 22000],
    ['1.2', '1.2 หมวดเน้นพาณิชย์-Lobby (บูธ S,U,X,Y)', 70, 25, 5, 21500],
    ['SP', 'SPONSOR', 100, 0, 0, 6000],
];

$createdTypes = 0;
foreach ($areaTypeSeed as $index => [$typeCode, $typeDescription, $typeFull, $typeHalf, $typeFree, $typePrice]) {
    if (Database::value('SELECT id FROM area_types WHERE code = ?', [$typeCode]) !== null) {
        continue;
    }
    Database::insert('area_types', [
        'code' => $typeCode,
        'description' => $typeDescription,
        'full_percent' => $typeFull,
        'half_percent' => $typeHalf,
        'free_percent' => $typeFree,
        'price_per_sqm' => $typePrice,
        'sort_order' => $index + 1,
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $createdTypes++;
}
echo "  Area types: {$createdTypes} created, " . (count($areaTypeSeed) - $createdTypes) . " already present.\n";

/* -------------------------------------------------------------------------
 | Optional demo reservations
 * ---------------------------------------------------------------------- */

$reservationCount = (int) Database::value('SELECT COUNT(*) FROM reservations');

if ($demo && $reservationCount === 0) {
    $admin = Database::fetch('SELECT id FROM users WHERE username = ?', ['admin']);
    $manager = Database::fetch('SELECT id FROM users WHERE username = ?', ['manager']);
    $register = Database::fetch('SELECT id FROM users WHERE username = ?', ['register']);
    $areaRows = Database::fetchAll('SELECT id, code FROM areas');
    $areaByCode = [];
    foreach ($areaRows as $row) {
        $areaByCode[(string) $row['code']] = (int) $row['id'];
    }

    $demoRows = [
        ['MAIN', 'Annual kick-off meeting', 'Company-wide kick-off with live stream.', 90, '10:00', '12:00', 0, 'approved', 'manager', 'register'],
        ['MR-A', 'Sprint review', 'Sprint 14 demonstration and retrospective.', 10, '14:00', '15:30', 0, 'pending', 'register', null],
        ['TRN', 'Safety training', 'Mandatory annual safety refresher.', 32, '09:00', '11:00', 1, 'approved', 'manager', 'register'],
        ['MR-B', 'Vendor interview', 'Shortlisting interview for the network upgrade.', 5, '13:00', '14:00', 1, 'pending', 'register', null],
        ['MAIN', 'Town hall', 'Quarterly town hall for all staff.', 100, '16:00', '18:00', 2, 'approved', 'manager', 'register'],
        ['OUT', 'Sports day', 'Inter-department sports afternoon.', 55, '15:00', '18:00', -1, 'completed', 'manager', 'register'],
    ];

    foreach ($demoRows as [$areaCode, $title, $purpose, $attendees, $start, $end, $dayOffset, $status, $owner, $approver]) {
        if (!isset($areaByCode[$areaCode])) {
            continue;
        }
        $date = date('Y-m-d', strtotime(($dayOffset >= 0 ? '+' : '') . $dayOffset . ' days'));
        $startsAt = $date . ' ' . $start . ':00';
        $endsAt = $date . ' ' . $end . ':00';
        $ownerId = (int) (Database::value('SELECT id FROM users WHERE username = ?', [$owner]) ?? $register['id']);

        $row = [
            'code' => sprintf('DEMO-%s-%s', date('ymd'), strtoupper(bin2hex(random_bytes(2)))),
            'area_id' => $areaByCode[$areaCode],
            'user_id' => $ownerId,
            'title' => $title,
            'purpose' => $purpose,
            'attendees' => $attendees,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($status === 'approved' || $status === 'completed') {
            $row['approved_by'] = (int) $manager['id'];
            $row['approved_at'] = $startsAt;
        }
        if ($status === 'completed') {
            $row['checked_in_by'] = (int) $manager['id'];
            $row['checked_in_at'] = $startsAt;
            $row['completed_at'] = $endsAt;
        }

        Database::insert('reservations', $row);
    }

    echo "  Demo reservations created.\n";
}

/* -------------------------------------------------------------------------
 | Summary
 * ---------------------------------------------------------------------- */

echo "\n  Done. Sign in with:\n";
echo "  ┌────────────┬──────────────────┬───────────────┐\n";
echo "  │ Username   │ Password         │ Role          │\n";
echo "  ├────────────┼──────────────────┼───────────────┤\n";
foreach ($seedUsers as [$roleSlug, , $username, , $password]) {
    $status = in_array($username, $existingUsers, true) ? ' (existing)' : '';
    printf("  │ %-10s │ %-16s │ %-13s │%s\n", $username, $password, ucfirst($roleSlug), $status);
}
echo "  └────────────┴──────────────────┴───────────────┘\n\n";
echo "  Start the development server:\n";
echo "    php -S 127.0.0.1:8090 router.php\n\n";
echo "  Change the seeded passwords after the first sign-in.\n\n";
