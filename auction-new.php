<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Auction;
use App\Models\Floorplan;

$user = require_login();
require_permission('reservations.create');

$floorplan = Floorplan::current();
$shapes = $floorplan !== null ? Floorplan::shapes((int) $floorplan['id']) : [];
// Only unowned areas can be put up for auction.
$shapes = array_values(array_filter(
    $shapes,
    static fn (array $shape): bool => (int) ($shape['customer_registration_id'] ?? 0) === 0
));
$errors = [];
$form = [
    'name' => '',
    'notes' => '',
    'area_ids' => [],
];

if (is_post()) {
    csrf_verify();
    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['notes'] = trim((string) ($_POST['notes'] ?? ''));
    $form['area_ids'] = array_values(array_filter(array_map('intval', (array) ($_POST['area_ids'] ?? []))));

    if ($floorplan === null) {
        $errors['form'] = 'Upload and calibrate a floor plan before creating an auction.';
    }

    $allowed = array_map(static fn (array $shape): int => (int) $shape['id'], $shapes);
    $form['area_ids'] = array_values(array_intersect($form['area_ids'], $allowed));

    if ($errors === []) {
        try {
            $auctionId = Auction::create(
                (string) $form['name'],
                (string) $form['notes'],
                $form['area_ids'],
                (int) $floorplan['id'],
                (int) $user['id']
            );
            Audit::log('auction.create', 'Created auction round', 'auction', $auctionId);
            flash('success', 'Auction round created.');
            redirect('auction.php?id=' . $auctionId);
        } catch (Throwable $e) {
            $errors['form'] = $e->getMessage();
        }
    }
}

\App\View::render('auctions/create', [
    'title' => 'Create auction',
    'active' => 'auctions',
    'user' => $user,
    'floorplan' => $floorplan,
    'shapes' => $shapes,
    'form' => $form,
    'errors' => $errors,
]);
