<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed> $auction */
/** @var list<array<string, mixed>> $areas */
/** @var list<array<string, mixed>> $entries */
/** @var array<string, mixed>|null $floorplan */
/** @var list<array<string, mixed>> $shapes */
/** @var list<int> $selectedShapeIds */
/** @var string|null $entryError */
/** @var string $entryAuctionNo */
/** @var string|null $winnerError */
/** @var string $winnerAuctionNo */

$isOpen = (string) $auction['status'] === 'open';
$winnerEntry = null;
foreach ($entries as $entry) {
    if ((string) $entry['status'] === 'winner') {
        $winnerEntry = $entry;
        break;
    }
}
$headActions = '<a class="btn btn--ghost" href="' . e(url('auctions.php')) . '">'
    . icon('arrow-left', 17) . '<span>All auctions</span></a>'
    . '<a class="btn btn--secondary" href="' . e(url('auction-stage.php?id=' . (int) $auction['id'])) . '" target="_blank" rel="noopener">'
    . icon('maximize', 17) . '<span>Stage view</span></a>'
    . '<form method="post" action="' . e(url('auction.php?id=' . (int) $auction['id'])) . '" class="inline-form">'
    . csrf_field()
    . '<input type="hidden" name="action" value="set_status">'
    . '<input type="hidden" name="status" value="' . ($isOpen ? 'closed' : 'open') . '">'
    . '<button type="submit" class="btn btn--' . ($isOpen ? 'ghost' : 'primary') . '">'
    . icon($isOpen ? 'lock' : 'refresh', 17) . '<span>' . ($isOpen ? 'Close auction' : 'Reopen auction') . '</span></button>'
    . '</form>';

page_head(\App\Models\Auction::label($auction), (string) $auction['code'] . ' · lucky-draw round', $headActions);
?>
<?php if (!$isOpen): ?>
    <div class="alert alert--warning" role="alert">
        <span class="alert__icon"><?= icon('lock', 20) ?></span>
        <p>This auction is closed. Reopen it to change areas or check in more customers.</p>
    </div>
<?php endif; ?>

<div class="auction-detail-grid">
    <div class="auction-detail-main">
        <section class="card" id="areas">
            <header class="card__head auction-areas-head">
                <div>
                    <h2>Ready areas</h2>
                    <p class="auction-areas-round"><?= e(\App\Models\Auction::label($auction)) ?></p>
                    <p>Areas available to win in this auction round. You can select more than one.</p>
                </div>
                <span class="badge badge--teal"><?= count($areas) ?> selected</span>
            </header>
            <div class="card__body">
                <?php if ($areas === []): ?>
                    <p class="auction-empty-note">No areas selected yet. Choose the areas ready for this round below.</p>
                <?php else: ?>
                    <div class="auction-area-chips">
                        <?php foreach ($areas as $area): ?>
                            <div class="auction-area-chip">
                                <strong><?= e((string) $area['label']) ?></strong>
                                <small>
                                    <?= $area['area_m2'] !== null ? e(number_format((float) $area['area_m2'], 1)) . ' m²' : 'Size not set' ?>
                                    <?= trim((string) ($area['owner_name'] ?? '')) !== '' ? ' · ' . e((string) $area['owner_name']) : '' ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($isOpen && $floorplan !== null && $shapes !== []): ?>
                    <details class="auction-area-editor">
                        <summary>Change ready areas</summary>
                        <form method="post" action="<?= e(url('auction.php?id=' . (int) $auction['id'])) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="save_areas">
                            <div class="auction-area-tools">
                                <button type="button" class="btn btn--ghost btn--xs" data-select-all-areas>Select all</button>
                                <button type="button" class="btn btn--ghost btn--xs" data-clear-areas>Clear</button>
                                <span class="field__hint"><strong data-area-selected-count><?= count($selectedShapeIds) ?></strong> selected</span>
                            </div>
                            <div class="auction-area-picker auction-area-picker--compact">
                                <?php foreach ($shapes as $shape): ?>
                                    <?php
                                    $width = $shape['width_m'] !== null ? (float) $shape['width_m'] : null;
                                    $height = $shape['height_m'] !== null ? (float) $shape['height_m'] : null;
                                    $size = $width !== null && $height !== null && $width > 0 && $height > 0
                                        ? number_format($width * $height, 1) . ' m²'
                                        : 'Size not set';
                                    $owner = trim((string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: ''));
                                    ?>
                                    <label class="auction-area-option">
                                        <input type="checkbox" name="area_ids[]" value="<?= (int) $shape['id'] ?>"
                                               data-area-checkbox <?= in_array((int) $shape['id'], $selectedShapeIds, true) ? 'checked' : '' ?>>
                                        <span class="auction-area-option__body">
                                            <strong><?= e((string) $shape['label']) ?></strong>
                                            <small><?= e($size) ?><?= $owner !== '' ? ' · ' . e($owner) : ' · Vacant' ?></small>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <button type="submit" class="btn btn--secondary btn--sm"><?= icon('check', 16) ?><span>Save ready areas</span></button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
        </section>

        <section class="card" id="checkin">
            <header class="card__head">
                <div>
                    <h2>Check in customer</h2>
                    <p>Enter the Auction No. the customer raised to add them to the lucky-draw list.</p>
                </div>
            </header>
            <div class="card__body">
                <?php if ($entryError !== null): ?>
                    <div class="alert alert--error" role="alert">
                        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
                        <p><?= e($entryError) ?></p>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('auction.php?id=' . (int) $auction['id'])) ?>" class="auction-checkin-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_entry">
                    <div class="field">
                        <label for="auction-no">Auction No.</label>
                        <input id="auction-no" name="auction_no" type="text" maxlength="64" required
                               value="<?= e($entryAuctionNo) ?>" placeholder="e.g. 229" <?= $isOpen ? '' : 'disabled' ?>>
                        <p class="field__hint">The number must already exist in Customer records.</p>
                    </div>
                    <button type="submit" class="btn btn--primary" <?= $isOpen ? '' : 'disabled' ?>>
                        <?= icon('plus', 17) ?><span>Add to auction list</span>
                    </button>
                </form>
            </div>
        </section>

        <section class="card" id="winner">
            <header class="card__head">
                <div>
                    <h2>Declare winner</h2>
                    <p>Enter the winning Auction No. The customer must already be on the list — their ready areas change owner to this customer.</p>
                </div>
            </header>
            <div class="card__body">
                <?php if ($winnerError !== null): ?>
                    <div class="alert alert--error" role="alert">
                        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
                        <p><?= e($winnerError) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($areas === []): ?>
                    <div class="alert alert--warning" role="alert">
                        <span class="alert__icon"><?= icon('alert-triangle', 20) ?></span>
                        <p>This round has no ready areas, so declaring a winner cannot change any owner. Add the areas in <a href="#areas">Ready areas</a> above, save them, then declare the winner.</p>
                    </div>
                <?php endif; ?>

                <?php if ($winnerEntry !== null): ?>
                    <div class="auction-winner-banner">
                        <span class="auction-winner-banner__badge"><?= icon('check', 14) ?> Winner</span>
                        <div>
                            <strong><?= e((string) $winnerEntry['company_name']) ?></strong>
                            <small>
                                Auction No. <?= e((string) $winnerEntry['auction_no']) ?>
                                <?php if (($winnerEntry['drawn_at'] ?? null) !== null): ?>
                                    · drawn <?= e(fmt_date((string) $winnerEntry['drawn_at'], 'd M Y H:i')) ?>
                                <?php endif; ?>
                                · <?= count($areas) ?> <?= count($areas) === 1 ? 'area' : 'areas' ?> assigned
                            </small>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="field__hint">No winner declared yet. Declaring one assigns the ready areas to that customer.</p>
                <?php endif; ?>

                <form method="post" action="<?= e(url('auction.php?id=' . (int) $auction['id'])) ?>" class="auction-checkin-form"
                      data-confirm="Declare this Auction No. as the winner? The ready areas will change owner to the winning customer.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="set_winner">
                    <div class="field">
                        <label for="winner-auction-no">Winner Auction No.</label>
                        <input id="winner-auction-no" name="winner_auction_no" type="text" maxlength="64" required
                               value="<?= e($winnerAuctionNo) ?>" placeholder="e.g. 229"
                               <?= $areas === [] ? 'disabled' : '' ?>>
                        <p class="field__hint">Numbers not on the lucky-draw list are rejected. The current owner is replaced on every ready area.</p>
                    </div>
                    <button type="submit" class="btn btn--primary" <?= $areas === [] ? 'disabled' : '' ?>>
                        <?= icon('check', 17) ?><span>Set winner…</span>
                    </button>
                </form>
            </div>
        </section>

        <section class="card" id="entries">
            <header class="card__head">
                <div>
                    <h2>Lucky-draw list</h2>
                    <p>Customers waiting on stage. <?= count($entries) ?> checked in.</p>
                </div>
            </header>

            <?php if ($entries === []): ?>
                <div class="card__body">
                    <?php
                    empty_state(
                        'Waiting for the first customer',
                        'Check in a customer by Auction No. to add them to the stage list.',
                        'users',
                        ''
                    );
                    ?>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table auction-entry-table">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Auction No.</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Reg. No.</th>
                                <th scope="col">Checked in</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="actions-col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entries as $index => $entry): ?>
                                <?php $entryStatus = (string) $entry['status']; ?>
                                <tr<?= $entryStatus === 'winner' ? ' class="is-winner"' : '' ?>>
                                    <td data-label="#"><?= $index + 1 ?></td>
                                    <td data-label="Auction No."><strong><?= e((string) $entry['auction_no']) ?></strong></td>
                                    <td data-label="Customer" class="cell-primary"><?= e((string) $entry['company_name']) ?></td>
                                    <td data-label="Reg. No."><span class="mono"><?= e((string) $entry['reg_no']) ?></span></td>
                                    <td data-label="Checked in">
                                        <?= e(fmt_date((string) $entry['entered_at'], 'd M Y')) ?>
                                        <span class="table-sub"><?= e(fmt_time((string) $entry['entered_at'])) ?></span>
                                    </td>
                                    <td data-label="Status">
                                        <?php if ($entryStatus === 'winner'): ?>
                                            <span class="badge badge--teal">Winner</span>
                                            <?php if (($entry['drawn_at'] ?? null) !== null): ?>
                                                <span class="table-sub"><?= e(fmt_date((string) $entry['drawn_at'], 'd M Y H:i')) ?></span>
                                            <?php endif; ?>
                                        <?php elseif ($entryStatus === 'void'): ?>
                                            <span class="badge badge--muted">Void</span>
                                        <?php else: ?>
                                            <span class="badge badge--warning">Waiting for draw</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Actions" class="actions-col">
                                        <form method="post" action="<?= e(url('auction.php?id=' . (int) $auction['id'])) ?>"
                                              data-confirm="Remove <?= e((string) $entry['auction_no']) ?> from this auction list?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_entry">
                                            <input type="hidden" name="entry_id" value="<?= (int) $entry['id'] ?>">
                                            <button type="submit" class="icon-btn" title="Remove from list">
                                                <?= icon('trash', 17) ?><span class="sr-only">Remove</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="auction-detail-side">
        <section class="card">
            <header class="card__head"><div><h2>Round status</h2><p><?= e((string) $auction['code']) ?></p></div></header>
            <div class="card__body auction-facts">
                <div><span>Status</span><strong><span class="badge badge--<?= $isOpen ? 'teal' : 'muted' ?>"><?= $isOpen ? 'Open' : 'Closed' ?></span></strong></div>
                <div><span>Ready areas</span><strong><?= count($areas) ?></strong></div>
                <div><span>On list</span><strong><?= count($entries) ?></strong></div>
                <div><span>Winner</span><strong><?= $winnerEntry !== null ? e((string) $winnerEntry['auction_no']) : '—' ?></strong></div>
                <div><span>Created by</span><strong><?= e((string) $auction['created_by_name']) ?></strong></div>
                <div><span>Created</span><strong><?= e(fmt_date((string) $auction['created_at'], 'd M Y H:i')) ?></strong></div>
            </div>
        </section>

        <?php if (trim((string) ($auction['notes'] ?? '')) !== ''): ?>
            <section class="card">
                <header class="card__head"><div><h2>Notes</h2></div></header>
                <div class="card__body"><p class="auction-notes"><?= nl2br(e((string) $auction['notes'])) ?></p></div>
            </section>
        <?php endif; ?>

        <section class="card">
            <div class="card__body">
                <a class="btn btn--primary btn--block" href="<?= e(url('auction-stage.php?id=' . (int) $auction['id'])) ?>" target="_blank" rel="noopener">
                    <?= icon('maximize', 17) ?><span>Open stage view</span>
                </a>
                <p class="field__hint center">Show the waiting list on the stage screen. The page refreshes automatically.</p>
            </div>
        </section>

        <section class="card">
            <div class="card__body">
                <form method="post" action="<?= e(url('auction.php?id=' . (int) $auction['id'])) ?>"
                      data-confirm="Delete this auction round and its waiting list? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_auction">
                    <button type="submit" class="btn btn--ghost btn--danger-text btn--block">
                        <?= icon('trash', 17) ?><span>Delete auction</span>
                    </button>
                </form>
            </div>
        </section>
    </aside>
</div>

<script src="<?= e(asset('js/auctions.js')) ?>" defer></script>
