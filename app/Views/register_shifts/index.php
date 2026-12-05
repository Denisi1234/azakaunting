<?php

use App\Libraries\AzaIcons;

/**
 * @var array       $locations
 * @var int         $location_id
 * @var object|null $shift
 * @var array       $movements
 * @var float       $expected_cash
 * @var array       $history
 * @var bool        $can_review_all
 * @var string|null $error
 * @var string|null $success
 */
?>
<?= view('partial/header') ?>

<div class="aza-pos-dash">
    <div class="aza-acc-cp">
        <div class="aza-acc-cp-left">
            <h1 class="aza-acc-cp-title"><?= esc(lang('Sales.shift_title')) ?></h1>
        </div>
        <div class="aza-acc-cp-right">
            <a class="aza-pos-cta-secondary" href="<?= site_url('sales_terminal/dashboard') ?>">
                <?= AzaIcons::ui('layout-grid', 15) ?>
                <span>Dashboard</span>
            </a>
            <?php if ($can_review_all): ?>
                <a class="aza-pos-cta-secondary" href="<?= site_url('sales/manage') ?>">
                    <?= AzaIcons::ui('list', 15) ?>
                    <span>Orders</span>
                </a>
            <?php endif; ?>
            <a class="aza-pos-cta-primary" href="<?= site_url('sales_terminal') ?>">
                <span>Sales Terminal</span>
            </a>
        </div>
    </div>

    <div class="aza-pos-dash-body">
        <?php if ($error !== null) : ?>
            <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== null) : ?>
            <div class="alert alert-success"><?= esc($success) ?></div>
        <?php endif; ?>

        <?php if ($shift === null) : ?>
            <div class="aza-pos-orders-card" style="max-width: 680px; margin: 0 auto 20px; padding: 20px 22px;">
                <h2 style="margin: 0 0 14px; font-size: 16px; font-weight: 700; color: var(--aza-ink);"><?= esc(lang('Sales.shift_start')) ?></h2>
                <?= form_open('register_shifts/open', ['class' => 'form-horizontal']) ?>
                    <div class="form-group">
                        <?= form_label(lang('Sales.stock_location'), 'location_id', ['class' => 'control-label col-sm-4']) ?>
                        <div class="col-sm-8"><?= form_dropdown('location_id', $locations, $location_id, ['id' => 'location_id', 'class' => 'form-control', 'required' => true]) ?></div>
                    </div>
                    <div class="form-group">
                        <?= form_label(lang('Sales.shift_opening_cash'), 'opening_cash', ['class' => 'control-label col-sm-4']) ?>
                        <div class="col-sm-8"><?= form_input(['name' => 'opening_cash', 'id' => 'opening_cash', 'class' => 'form-control', 'type' => 'number', 'min' => '0', 'step' => '0.01', 'required' => true]) ?></div>
                    </div>
                    <div class="form-group">
                        <?= form_label(lang('Sales.shift_note'), 'opening_note', ['class' => 'control-label col-sm-4']) ?>
                        <div class="col-sm-8"><?= form_input(['name' => 'opening_note', 'id' => 'opening_note', 'class' => 'form-control', 'maxlength' => 255]) ?></div>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="col-sm-offset-4 col-sm-8">
                            <button class="aza-pos-cta-primary" type="submit"><?= esc(lang('Sales.shift_start')) ?></button>
                        </div>
                    </div>
                <?= form_close() ?>
            </div>
        <?php else : ?>
            <div class="aza-pos-kpi-row">
                <div class="aza-pos-kpi-tile">
                    <div class="aza-pos-kpi-label"><?= esc(lang('Sales.shift_active')) ?></div>
                    <div class="aza-pos-kpi-val" style="font-size: 15px; display: flex; align-items: center; gap: 6px;">
                        <span class="aza-pos-shop-dot is-open"></span>
                        <span><?= esc($shift->location_name) ?></span>
                    </div>
                    <div class="small text-muted" style="margin-top: 4px;"><?= esc($shift->first_name . ' ' . $shift->last_name) ?> &middot; <?= esc($shift->opened_at) ?></div>
                </div>
                <div class="aza-pos-kpi-tile">
                    <div class="aza-pos-kpi-label"><?= esc(lang('Sales.shift_opening_cash')) ?></div>
                    <div class="aza-pos-kpi-val"><?= esc(to_currency($shift->opening_cash)) ?></div>
                </div>
                <div class="aza-pos-kpi-tile">
                    <div class="aza-pos-kpi-label"><?= esc(lang('Sales.shift_expected_cash')) ?></div>
                    <div class="aza-pos-kpi-val" style="color: var(--aza-accent);"><?= esc(to_currency($expected_cash)) ?></div>
                </div>
            </div>

            <div class="row" style="margin-bottom: 18px;">
                <div class="col-md-5" style="margin-bottom: 14px;">
                    <div class="aza-pos-orders-card" style="padding: 18px 20px; height: 100%;">
                        <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 700;"><?= esc(lang('Sales.shift_cash_movement')) ?></h3>
                        <?= form_open('register_shifts/movement') ?>
                            <div class="form-group">
                                <label class="small text-muted"><?= esc(lang('Sales.shift_movement')) ?></label>
                                <?= form_dropdown('movement_type', ['in' => lang('Sales.shift_cash_in'), 'out' => lang('Sales.shift_cash_out')], 'out', ['class' => 'form-control']) ?>
                            </div>
                            <div class="form-group">
                                <label class="small text-muted"><?= esc(lang('Sales.shift_amount')) ?></label>
                                <?= form_input(['name' => 'amount', 'class' => 'form-control', 'type' => 'number', 'min' => '0.01', 'step' => '0.01', 'placeholder' => lang('Sales.shift_amount'), 'required' => true]) ?>
                            </div>
                            <div class="form-group">
                                <label class="small text-muted"><?= esc(lang('Sales.shift_reason')) ?></label>
                                <?= form_input(['name' => 'reason', 'class' => 'form-control', 'maxlength' => 255, 'placeholder' => lang('Sales.shift_reason'), 'required' => true]) ?>
                            </div>
                            <button class="aza-pos-cta-secondary" type="submit"><?= esc(lang('Common.submit')) ?></button>
                        <?= form_close() ?>
                    </div>
                </div>

                <div class="col-md-7" style="margin-bottom: 14px;">
                    <div class="aza-pos-orders-card" style="padding: 18px 20px;">
                        <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 700;"><?= esc(lang('Sales.shift_close')) ?></h3>
                        <?= form_open('register_shifts/close') ?>
                            <div style="background: var(--aza-canvas); border: 1px solid var(--aza-border); border-radius: 6px; padding: 12px; margin-bottom: 14px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 6px;">
                                    <strong class="small" style="color: var(--aza-ink);">Quick Denomination Counter</strong>
                                    <span class="small text-muted">Variance preview: <strong id="shift_variance_preview">0.00</strong></span>
                                </div>
                                <div class="aza-pos-denom-grid">
                                    <?php foreach ([10000, 5000, 2000, 1000, 500] as $denom): ?>
                                        <div>
                                            <label class="small text-muted" style="margin-bottom: 2px;"><?= number_format($denom) ?></label>
                                            <input type="number" min="0" step="1" class="form-control input-sm denom-qty" data-denom="<?= $denom ?>" placeholder="0">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group">
                                    <?= form_label(lang('Sales.shift_counted_cash'), 'closing_cash', ['class' => 'small text-muted']) ?>
                                    <?= form_input(['name' => 'closing_cash', 'id' => 'closing_cash', 'class' => 'form-control', 'type' => 'number', 'min' => '0', 'step' => '0.01', 'required' => true]) ?>
                                </div>
                                <div class="col-sm-6 form-group">
                                    <?= form_label(lang('Sales.shift_note'), 'closing_note', ['class' => 'small text-muted']) ?>
                                    <?= form_input(['name' => 'closing_note', 'id' => 'closing_note', 'class' => 'form-control', 'maxlength' => 255]) ?>
                                </div>
                            </div>
                            <button class="aza-pos-cta-primary" type="submit"><?= esc(lang('Sales.shift_close')) ?></button>
                        <?= form_close() ?>
                        <script>
                        (function() {
                            const expectedCash = <?= json_encode((float) ($expected_cash ?? 0)) ?>;
                            const closingInput = document.getElementById('closing_cash');
                            const previewEl = document.getElementById('shift_variance_preview');
                            const updateVariance = function() {
                                const counted = parseFloat(closingInput.value || '0') || 0;
                                const diff = counted - expectedCash;
                                previewEl.textContent = (diff >= 0 ? '+' : '') + diff.toFixed(2);
                                previewEl.style.color = Math.abs(diff) < 0.01 ? '#15803d' : '#b91c1c';
                            };
                            document.querySelectorAll('.denom-qty').forEach(function(el) {
                                el.addEventListener('input', function() {
                                    let sum = 0;
                                    document.querySelectorAll('.denom-qty').forEach(function(item) {
                                        sum += (parseInt(item.value || '0', 10) || 0) * parseInt(item.dataset.denom, 10);
                                    });
                                    closingInput.value = sum.toFixed(2);
                                    updateVariance();
                                });
                            });
                            if (closingInput) {
                                closingInput.addEventListener('input', updateVariance);
                            }
                        })();
                        </script>
                    </div>
                </div>
            </div>

            <?php if ($movements !== []) : ?>
                <div class="aza-pos-orders-card" style="margin-bottom: 18px;">
                    <div style="padding: 12px 16px; border-bottom: 1px solid var(--aza-border);">
                        <strong style="font-size: 14px;"><?= esc(lang('Sales.shift_movement_history')) ?></strong>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover" style="margin-bottom: 0; font-size: 13px;">
                            <thead><tr><th><?= lang('Sales.shift_time') ?></th><th><?= lang('Sales.shift_movement') ?></th><th><?= lang('Sales.shift_amount') ?></th><th><?= lang('Sales.shift_reason') ?></th><th><?= lang('Sales.shift_employee') ?></th></tr></thead>
                            <tbody><?php foreach ($movements as $movement) : ?>
                                <tr><td><?= esc($movement->created_at) ?></td><td><span class="aza-badge aza-badge-neutral"><?= esc(lang($movement->movement_type === 'in' ? 'Sales.shift_cash_in' : 'Sales.shift_cash_out')) ?></span></td><td><strong><?= esc(to_currency($movement->amount)) ?></strong></td><td><?= esc($movement->reason) ?></td><td><?= esc($movement->first_name . ' ' . $movement->last_name) ?></td></tr>
                            <?php endforeach; ?></tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($history !== []) : ?>
            <div class="aza-pos-orders-card">
                <div style="padding: 12px 16px; border-bottom: 1px solid var(--aza-border);">
                    <strong style="font-size: 14px;"><?= esc(lang('Sales.shift_history')) ?></strong>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" style="margin-bottom: 0; font-size: 13px;">
                            <thead><tr><th><?= lang('Sales.shift_time') ?></th><?php if ($can_review_all) : ?><th><?= lang('Sales.shift_employee') ?></th><?php endif; ?><th><?= lang('Sales.stock_location') ?></th><th class="text-right"><?= lang('Sales.shift_opening_cash') ?></th><th class="text-right"><?= lang('Sales.shift_expected_cash') ?></th><th class="text-right"><?= lang('Sales.shift_counted_cash') ?></th><th class="text-right"><?= lang('Sales.shift_variance') ?></th><th>Review</th></tr></thead>
                        <tbody><?php foreach ($history as $pastShift) : ?>
                            <tr>
                                <td><?= esc($pastShift->opened_at) ?></td>
                                <?php if ($can_review_all) : ?><td><?= esc($pastShift->first_name . ' ' . $pastShift->last_name) ?></td><?php endif; ?>
                                <td><?= esc($pastShift->location_name) ?></td>
                                <td class="text-right"><?= esc(to_currency($pastShift->opening_cash)) ?></td>
                                <td class="text-right"><?= esc(to_currency($pastShift->expected_cash)) ?></td>
                                <td class="text-right"><?= esc(to_currency($pastShift->closing_cash)) ?></td>
                                <td class="text-right"><strong><?= esc(to_currency($pastShift->cash_variance)) ?></strong></td>
                                <td>
                                    <?php if ((float) $pastShift->cash_variance !== 0.0): ?>
                                        <?= $pastShift->variance_approval_status === 'approved' ? 'Approved' : 'Pending review' ?>
                                        <?php if (! empty($pastShift->closing_note)): ?>
                                            <div class="text-muted small"><?= esc($pastShift->closing_note) ?></div>
                                        <?php endif; ?>
                                        <?php if ($can_review_all && $pastShift->variance_approval_status === 'pending'
                                            && (int) $pastShift->employee_id !== $employee_id && (int) $pastShift->closed_by !== $employee_id): ?>
                                            <?= form_open('register_shifts/approve_variance') ?>
                                            <input type="hidden" name="register_shift_id" value="<?= (int) $pastShift->register_shift_id ?>">
                                            <button type="submit" class="btn btn-default btn-xs"><?= esc(lang('Sales.price_approval_approve')) ?></button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= view('partial/footer') ?>
