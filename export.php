<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Reservation;

$user = require_login();
require_permission('reservations.export');

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'area_id' => (int) ($_GET['area_id'] ?? 0),
    'date' => trim((string) ($_GET['date'] ?? '')),
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
    'mine' => !empty($_GET['mine']) ? 1 : 0,
];

$rows = Reservation::forExport($filters, (int) $user['id'], can('reservations.view_all'));

Audit::log('reservation.export', 'Exported ' . count($rows) . ' reservations to CSV', 'reservation');

$filename = 'reservations-' . date('Ymd-Hi') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
if ($output === false) {
    exit;
}

// UTF-8 BOM so spreadsheets detect the encoding.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Code',
    'Title',
    'Area',
    'Location',
    'Requester',
    'Department',
    'Attendees',
    'Starts at',
    'Ends at',
    'Duration (minutes)',
    'Status',
    'Created at',
    'Purpose',
    'Notes',
], ',', '"', '');

foreach ($rows as $row) {
    fputcsv($output, [
        $row['code'],
        $row['title'],
        $row['area_name'],
        $row['area_location'] ?? '',
        $row['requester_name'],
        $row['requester_department'] ?? '',
        $row['attendees'],
        $row['starts_at'],
        $row['ends_at'],
        reservation_minutes($row),
        Reservation::STATUSES[$row['status']] ?? $row['status'],
        $row['created_at'],
        $row['purpose'] ?? '',
        $row['notes'] ?? '',
    ], ',', '"', '');
}

fclose($output);
exit;
