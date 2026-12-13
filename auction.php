<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Auction;
use App\Models\Floorplan;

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

$floorplan = Floorplan::current();
$shapes = $floorplan !== null ? Floorplan::shapes((int) $floorplan['id']) : [];
// Ready areas are unowned areas, plus whatever this round already has selected
// (so an area that gained an owner can still be removed).
$attachedShapeIds = array_map(
    static fn (array $area): int => (int) ($area['shape_id'] ?? 0),
    Auction::areas($id)
);
$shapes = array_values(array_filter(
    $shapes,
    static fn (array $shape): bool => (int) ($shape['customer_registration_id'] ?? 0) === 0
        || in_array((int) $shape['id'], $attachedShapeIds, true)
));
$entryError = null;
$entryAuctionNo = '';
$winnerError = null;
$winnerAuctionNo = '';

if (is_post()) {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    try {
        switch ($action) {
            case 'save_areas':
                if ((string) $auction['status'] !== 'open') {
                    throw new DomainException('Reopen this auction before changing its areas.');
                }
                if ($floorplan === null) {
                    throw new DomainException('No floor plan is available.');
                }

                $requested = array_values(array_filter(array_map('intval', (array) ($_POST['area_ids'] ?? []))));
                $allowed = array_map(static fn (array $shape): int => (int) $shape['id'], $shapes);
                Auction::syncAreas($id, array_values(array_intersect($requested, $allowed)), (int) $floorplan['id']);
                Audit::log('auction.areas', 'Updated ready areas for auction', 'auction', $id);
                flash('success', count($requested) . ' ready ' . (count($requested) === 1 ? 'area' : 'areas') . ' saved.');
                redirect('auction.php?id=' . $id . '#areas');

            case 'add_entry':
                if ((string) $auction['status'] !== 'open') {
                    throw new DomainException('This auction is closed. Reopen it before checking in customers.');
                }

                $entryAuctionNo = trim((string) ($_POST['auction_no'] ?? ''));
                $entry = Auction::addEntry($id, $entryAuctionNo, (int) $user['id']);
                Audit::log(
                    'auction.checkin',
                    'Checked Auction No. ' . $entryAuctionNo . ' into the lucky draw',
                    'auction',
                    $id
                );
                flash('success', 'Auction No. ' . $entryAuctionNo . ' added to the waiting list.');
                redirect('auction.php?id=' . $id . '#entries');

            case 'remove_entry':
                $entryId = (int) ($_POST['entry_id'] ?? 0);
                Auction::removeEntry($id, $entryId);
                Audit::log('auction.entry.remove', 'Removed an entry from the auction list', 'auction', $id);
                flash('success', 'Customer removed from the auction list.');
                redirect('auction.php?id=' . $id . '#entries');

            case 'set_winner':
                $winnerAuctionNo = trim((string) ($_POST['winner_auction_no'] ?? ''));
                $result = Auction::setWinner($id, $winnerAuctionNo, (int) $user['id']);
                Audit::log(
                    'auction.winner',
                    'Declared Auction No. ' . $winnerAuctionNo . ' the winner; '
                        . $result['areas'] . ' area(s) assigned to ' . $result['company'],
                    'auction',
                    $id
                );
                flash(
                    'success',
                    'Winner: Auction No. ' . $winnerAuctionNo . ' — ' . $result['company']
                        . ($result['areas'] > 0
                            ? '. ' . $result['areas'] . ' ' . ($result['areas'] === 1 ? 'area is' : 'areas are') . ' now owned by this customer.'
                            : '.')
                );
                redirect('auction.php?id=' . $id . '#winner');

            case 'set_status':
                $status = (string) ($_POST['status'] ?? '');
                Auction::setStatus($id, $status);
                Audit::log('auction.status', 'Changed auction status to ' . $status, 'auction', $id);
                flash('success', 'Auction is now ' . strtolower(Auction::STATUSES[$status]) . '.');
                redirect('auction.php?id=' . $id);

            case 'delete_auction':
                Auction::remove($id);
                Audit::log('auction.delete', 'Deleted auction round ' . (string) $auction['code'], 'auction', $id);
                flash('success', 'Auction round deleted.');
                redirect('auctions.php');
        }
    } catch (DomainException $e) {
        if ($action === 'add_entry') {
            $entryError = $e->getMessage();
        } elseif ($action === 'set_winner') {
            $winnerError = $e->getMessage();
        } else {
            flash('error', $e->getMessage());
            redirect('auction.php?id=' . $id);
        }
    } catch (Throwable $e) {
        if ($action === 'add_entry') {
            $entryError = $e->getMessage();
        } elseif ($action === 'set_winner') {
            $winnerError = 'The winner could not be saved.';
        } else {
            flash('error', 'The auction could not be updated.');
            redirect('auction.php?id=' . $id);
        }
    }

    $auction = Auction::find($id) ?? $auction;
}

$areas = Auction::areas($id);
$entries = Auction::entries($id);
$selectedShapeIds = array_map(static fn (array $area): int => (int) ($area['shape_id'] ?? 0), $areas);
$selectedShapeIds = array_values(array_filter($selectedShapeIds));

\App\View::render('auctions/show', [
    'title' => 'Auction',
    'active' => 'auctions',
    'user' => $user,
    'auction' => $auction,
    'areas' => $areas,
    'entries' => $entries,
    'floorplan' => $floorplan,
    'shapes' => $shapes,
    'selectedShapeIds' => $selectedShapeIds,
    'entryError' => $entryError,
    'entryAuctionNo' => $entryAuctionNo,
    'winnerError' => $winnerError,
    'winnerAuctionNo' => $winnerAuctionNo,
]);
