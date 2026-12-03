<?php

use App\Libraries\AzaIcons;

/**
 * @var array       $requests
 * @var array       $history
 * @var string|null $success
 * @var string|null $error
 */
?>
<?= view('partial/header') ?>

<div class="aza-sales-shell aza-fullbleed">
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales/orders') ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('arrow-left', 14) ?> Orders
            </a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <span class="aza-sales-breadcrumb-curr"><?= esc(lang('Sales.price_approvals')) ?></span>
            </div>
        </div>
        <div class="aza-sales-cp-right">
            <a href="<?= site_url('sales_terminal') ?>" class="btn btn-primary btn-sm">Sales Terminal</a>
        </div>
    </div>

    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?php if ($success !== null) : ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>
            <?php if ($error !== null) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>

            <div class="aza-doc-sheet" style="margin-bottom: 18px;">
                <div class="aza-doc-overline">Governance &amp; Margins</div>
                <h2 class="aza-doc-h1" style="margin-bottom: 14px;">Pending Price Override Requests</h2>

                <?php if ($requests === []) : ?>
                    <div class="aza-sales-empty" style="padding: 28px 16px;">
                        <p class="text-muted" style="margin: 0;"><?= esc(lang('Sales.price_approval_none')) ?></p>
                    </div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="aza-sales-table">
                            <thead><tr>
                                <th><?= esc(lang('Sales.price_approval_requested_at')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_requester')) ?></th>
                                <th><?= esc(lang('Sales.stock_location')) ?></th>
                                <th><?= esc(lang('Sales.item_name')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_change')) ?></th>
                                <th><?= esc(lang('Sales.price_change_reason')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_decision_reason')) ?></th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($requests as $request) : ?>
                                    <tr>
                                        <td class="text-muted"><?= esc($request->created_at) ?></td>
                                        <td><strong><?= esc($request->requester_first_name . ' ' . $request->requester_last_name) ?></strong></td>
                                        <td><?= esc($request->location_name) ?></td>
                                        <td><?= esc($request->item_name) ?></td>
                                        <td>
                                            <?= esc(to_currency($request->old_price)) ?> &rarr; <strong><?= esc(to_currency($request->requested_price)) ?></strong>
                                            <?php if ($request->old_total !== null && $request->requested_total !== null) : ?>
                                                <br><small class="text-muted"><?= esc(to_currency($request->old_total)) ?> &rarr; <?= esc(to_currency($request->requested_total)) ?></small>
                                            <?php endif; ?>
                                            <?php if ((float) $request->old_discount !== (float) $request->requested_discount || (int) $request->old_discount_type !== (int) $request->requested_discount_type) : ?>
                                                <br><small class="text-muted"><?= esc(lang('Sales.discount')) ?>:
                                                    <?= (int) $request->old_discount_type === PERCENT ? esc(to_decimals($request->old_discount) . '%') : esc(to_currency($request->old_discount)) ?>
                                                    &rarr;
                                                    <?= (int) $request->requested_discount_type === PERCENT ? esc(to_decimals($request->requested_discount) . '%') : esc(to_currency($request->requested_discount)) ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($request->reason) ?></td>
                                        <td>
                                            <?= form_open('sales/priceApproval/' . $request->approval_id, ['style' => 'display:flex;gap:6px;flex-wrap:wrap;align-items:center;']) ?>
                                                <?= form_input(['name' => 'decision_reason', 'class' => 'form-control input-sm', 'style' => 'min-width:140px;flex:1 1 140px;', 'maxlength' => 255, 'placeholder' => lang('Sales.price_approval_decision_reason'), 'required' => true]) ?>
                                                <button class="btn btn-primary btn-sm" name="decision" value="approved" type="submit"><?= esc(lang('Sales.price_approval_approve')) ?></button>
                                                <button class="btn btn-default btn-sm text-danger" name="decision" value="rejected" type="submit"><?= esc(lang('Sales.price_approval_reject')) ?></button>
                                            <?= form_close() ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($history !== []) : ?>
                <div class="aza-doc-sheet">
                    <div class="aza-doc-overline">Audit Log</div>
                    <h2 class="aza-doc-h1" style="font-size: 18px; margin-bottom: 12px;"><?= esc(lang('Sales.price_approval_history')) ?></h2>
                    <div class="table-responsive">
                        <table class="aza-sales-table">
                            <thead><tr>
                                <th><?= esc(lang('Sales.price_approval_requested_at')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_requester')) ?></th>
                                <th><?= esc(lang('Sales.stock_location')) ?></th>
                                <th><?= esc(lang('Sales.item_name')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_status')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_approved_by')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_decision_reason')) ?></th>
                                <th><?= esc(lang('Sales.price_approval_sale')) ?></th>
                            </tr></thead>
                            <tbody><?php foreach ($history as $decision) : ?>
                                <tr>
                                    <td class="text-muted"><?= esc($decision->created_at) ?></td>
                                    <td><?= esc($decision->requester_first_name . ' ' . $decision->requester_last_name) ?></td>
                                    <td><?= esc($decision->location_name) ?></td>
                                    <td><?= esc($decision->item_name) ?></td>
                                    <td><span class="label label-<?= $decision->status === 'approved' ? 'success' : 'danger' ?>"><?= esc(lang('Sales.price_approval_status_' . $decision->status)) ?></span></td>
                                    <td><?= esc(trim(($decision->approver_first_name ?? '') . ' ' . ($decision->approver_last_name ?? ''))) ?></td>
                                    <td class="text-muted"><?= esc($decision->decision_reason) ?></td>
                                    <td><?= $decision->sale_id === null ? '' : esc('POS ' . $decision->sale_id) ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
