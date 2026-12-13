<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Auction;

$user = require_login();
require_permission('reservations.create');

$auctions = Auction::all();

\App\View::render('auctions/index', [
    'title' => 'Auctions',
    'active' => 'auctions',
    'user' => $user,
    'auctions' => $auctions,
]);
