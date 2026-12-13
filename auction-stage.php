<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Auction;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('auctions.php');
}

$auction = Auction::find($id);
if ($auction === null) {
    not_found('That auction round does not exist.');
}

$entries = Auction::entries($id);
$winner = null;
$waiting = [];
foreach ($entries as $entry) {
    $status = (string) $entry['status'];
    if ($status === 'winner') {
        $winner = $entry;
    } elseif ($status === 'waiting') {
        $waiting[] = $entry;
    }
}

\App\View::render('auctions/stage', [
    'title' => 'Auction stage',
    'auction' => $auction,
    'areas' => Auction::areas($id),
    'winner' => $winner,
    'waiting' => $waiting,
    'user' => $user,
], 'layout-stage');
