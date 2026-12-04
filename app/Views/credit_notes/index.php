<?php

use App\Libraries\AzaIcons;

$search = (string) ($filters['search'] ?? '');
$status = (string) ($filters['status'] ?? '');
$startDate = (string) ($filters['start_date'] ?? '');
$endDate = (string) ($filters['end_date'] ?? '');
$customerId = (int) ($filters['customer_id'] ?? 0);
$pageUrl = static fn (int $number): string => site_url('credit_notes') . '?' . http_build_query(array_filter([
    ...$filters,
    'page' => $number,
]));
?>

<?= view('partial/header') ?>

<section class="aza-sales-shell aza-fullbleed" aria-labelledby="credit-notes-heading">
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a class="btn btn-primary btn-sm" href="<?= site_url('credit_notes/new') ?>">
                <?= esc(lang('CreditNotes.new_credit_note')) ?>
            </a>
            <h1 class="aza-sales-breadcrumb-curr" id="credit-notes-heading" style="margin: 0;"><?= esc(lang('CreditNotes.credit_notes')) ?></h1>
        </div>
        <div class="aza-sales-cp-right">
            <nav class="aza-sales-pager" aria-label="Credit note pages">
                <span><?= $totalNotes > 0 ? (($page - 1) * $perPage) + 1 : 0 ?>&ndash;<?= min($page * $perPage, $totalNotes) ?> / <?= $totalNotes ?></span>
                <div class="aza-bi-steppers">
                    <?php if ($page > 1): ?>
                        <a class="aza-bi-step-btn" href="<?= esc($pageUrl($page - 1), 'attr') ?>" aria-label="Previous page"><?= AzaIcons::ui('chevron-left', 15) ?></a>
                    <?php endif; ?>
                    <?php if ($page * $perPage < $totalNotes): ?>
                        <a class="aza-bi-step-btn" href="<?= esc($pageUrl($page + 1), 'attr') ?>" aria-label="Next page"><?= AzaIcons::ui('chevron-right', 15) ?></a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success" role="status"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
    <?php endif; ?>

    <div class="aza-sales-ribbon print_hide">
        <form method="get" action="<?= site_url('credit_notes') ?>" class="aza-sales-ribbon-tiles" style="flex-wrap: wrap; align-items: end;">
            <?php if ($customerId > 0): ?>
                <input type="hidden" name="customer_id" value="<?= $customerId ?>">
            <?php endif; ?>
            <div>
                <label for="credit-note-search"><?= esc(lang('Common.search')) ?></label>
                <input class="form-control input-sm" type="search" id="credit-note-search" name="search" value="<?= esc($search, 'attr') ?>" placeholder="Number, customer or invoice">
            </div>
            <div>
                <label for="credit-note-status">Status</label>
                <select class="form-control input-sm" id="credit-note-status" name="status">
                    <option value=""><?= esc(lang('Common.all')) ?></option>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= esc($value, 'attr') ?>"<?= $status === $value ? ' selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="credit-note-start">From</label>
                <input class="form-control input-sm" type="date" id="credit-note-start" name="start_date" value="<?= esc($startDate, 'attr') ?>">
            </div>
            <div>
                <label for="credit-note-end">To</label>
                <input class="form-control input-sm" type="date" id="credit-note-end" name="end_date" value="<?= esc($endDate, 'attr') ?>">
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Apply filters</button>
            <?php if ($search !== '' || $status !== '' || $startDate !== '' || $endDate !== '' || $customerId > 0): ?>
                <a class="btn btn-default btn-sm" href="<?= site_url('credit_notes') ?>">Clear filters</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($notes === []): ?>
        <div class="aza-sales-empty">
            <h2>No credit notes found</h2>
            <p>Adjust the filters or create a credit note.</p>
        </div>
    <?php else: ?>
        <div class="aza-sales-list-wrap" tabindex="0" role="region" aria-label="Credit note list">
            <table class="aza-sales-table">
                <thead>
                    <tr>
                        <th scope="col">Credit Note #</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Invoice #</th>
                        <th scope="col">Date</th>
                        <th scope="col" class="text-right">Total</th>
                        <th scope="col" class="text-right">Remaining</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <tr>
                            <td><a class="aza-sales-ref-link" href="<?= site_url('credit_notes/view/' . (int) $note->credit_note_id) ?>"><?= esc($note->credit_note_number) ?></a></td>
                            <td><?= esc($note->company_name ?: $note->customer_name) ?></td>
                            <td><?= esc($note->invoice_number ?: ($note->sale_id ? '#' . $note->sale_id : '—')) ?></td>
                            <td><?= esc($note->credit_date) ?></td>
                            <td class="text-right"><?= esc(to_currency($note->total)) ?></td>
                            <td class="text-right"><?= esc(to_currency($note->remaining_amount)) ?></td>
                            <td><?= esc($statuses[$note->status] ?? $note->status) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= view('partial/footer') ?>
