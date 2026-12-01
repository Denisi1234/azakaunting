<?php if ($active_tab === 'general_ledger'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/generalLedger', ['method' => 'get', 'class' => 'form-inline']) ?>
            <div class="form-group form-group-sm">
                <label>Account:&nbsp;</label>
                <select name="account_id" class="form-control input-sm">
                    <option value="0">All Ledger Accounts</option>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= (int) $acc['account_id'] ?>" <?= (int) $selected_account_id === (int) $acc['account_id'] ? 'selected' : '' ?>>
                            <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (! empty($cost_centres)): ?>
                <div class="form-group form-group-sm">
                    <label>&nbsp;Cost Centre:&nbsp;</label>
                    <select name="cost_centre_id" class="form-control input-sm">
                        <option value="0">All Cost Centres</option>
                        <?php foreach ($cost_centres as $cc): ?>
                            <option value="<?= (int) $cc['cost_centre_id'] ?>" <?= (int) $filter_cost_centre_id === (int) $cc['cost_centre_id'] ? 'selected' : '' ?>>
                                <?= esc($cc['code'] . ' - ' . $cc['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="form-group form-group-sm">
                <label>&nbsp;From:&nbsp;</label>
                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="form-group form-group-sm">
                <label>&nbsp;To:&nbsp;</label>
                <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Filter Ledger</button>
        <?= form_close() ?>
    </div>

    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-3">
            <div class="alert alert-info" style="margin-bottom: 0;">
                <h4><?= to_currency($gl['opening_balance']) ?></h4>
                <small>Opening Balance</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="alert alert-default" style="margin-bottom: 0; border: 1px solid #ddd;">
                <h4><?= to_currency($gl['period_debit']) ?></h4>
                <small>Period Total Debits</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="alert alert-default" style="margin-bottom: 0; border: 1px solid #ddd;">
                <h4><?= to_currency($gl['period_credit']) ?></h4>
                <small>Period Total Credits</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="alert alert-success" style="margin-bottom: 0;">
                <h4><?= to_currency($gl['closing_balance']) ?></h4>
                <small>Closing Running Balance</small>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>General Ledger Detail<?= ! empty($gl['account']) ? ' &mdash; ' . esc($gl['account']['account_code'] . ' ' . $gl['account']['account_name']) : ' (All Accounts)' ?></strong>
        </div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Entry #</th>
                        <th>Source / Module</th>
                        <th>Account</th>
                        <th>Cost Centre</th>
                        <th>Description / Memo</th>
                        <th class="text-right">Debit</th>
                        <th class="text-right">Credit</th>
                        <th class="text-right">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($gl['entries'])): ?>
                        <tr><td colspan="9" class="text-center text-muted">No posted ledger lines match the selected criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($gl['entries'] as $row): ?>
                            <tr>
                                <td><?= esc($row['entry_date']) ?></td>
                                <td><strong><?= esc($row['entry_number']) ?></strong></td>
                                <td>
                                    <span class="label label-default"><?= esc($row['entry_type'] ?? 'manual') ?></span>
                                    <?php if (! empty($row['source_type'])): ?>
                                        <small class="text-muted"><?= esc($row['source_type'] . '#' . ($row['source_id'] ?? '')) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($row['account_code'] . ' - ' . $row['account_name']) ?></td>
                                <td><?= esc($row['cost_centre_code'] ?? '-') ?></td>
                                <td><?= esc($row['description']) ?><?= ! empty($row['memo']) ? ' &middot; <em class="text-muted">' . esc($row['memo']) . '</em>' : '' ?></td>
                                <td class="text-right"><?= to_currency($row['base_debit']) ?></td>
                                <td class="text-right"><?= to_currency($row['base_credit']) ?></td>
                                <td class="text-right"><strong><?= to_currency($row['running_balance']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'periods'): ?>
    <div class="row">
        <div class="col-md-5">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Create / Update Accounting Period</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/savePeriod') ?>
                        <?= csrf_field() ?>
                        <div class="row" style="margin-bottom: 8px;">
                            <div class="col-sm-4">
                                <label>Period Code</label>
                                <input name="period_code" class="form-control input-sm" required placeholder="2026-11" value="<?= esc(date('Y-m')) ?>">
                            </div>
                            <div class="col-sm-8">
                                <label>Period Name</label>
                                <input name="name" class="form-control input-sm" required placeholder="e.g. FY2026 - November">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <label>Fiscal Year</label>
                                <input type="number" name="fiscal_year" class="form-control input-sm" value="<?= esc(date('Y')) ?>" required>
                            </div>
                            <div class="col-sm-4">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc(date('Y-m-01')) ?>" required>
                            </div>
                            <div class="col-sm-4">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control input-sm" value="<?= esc(date('Y-m-t')) ?>" required>
                            </div>
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox" name="is_year_end" value="1"> Year-End Closing Period</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Save Accounting Period</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Accounting Periods & Period Closing</strong></div>
                <div class="panel-body">
                    <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th>Year</th>
                                <th>Range</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($periods)): ?>
                                <tr><td colspan="5" class="text-center text-muted">No fiscal periods configured yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($periods as $p): ?>
                                    <tr>
                                        <td>
                                            <strong><?= esc($p['name'] ?? ($p['period_name'] ?? '')) ?></strong>
                                            <?= ! empty($p['is_year_end']) ? '<span class="label label-info">Year-End</span>' : '' ?>
                                        </td>
                                        <td><?= esc($p['fiscal_year']) ?></td>
                                        <td><?= esc($p['start_date']) ?> to <?= esc($p['end_date']) ?></td>
                                        <td>
                                            <span class="label label-<?= $p['status'] === 'open' ? 'success' : 'danger' ?>">
                                                <?= esc(strtoupper($p['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($p['status'] === 'open'): ?>
                                                <?= form_open('accounting/closePeriod', ['class' => 'form-inline']) ?>
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="period_id" value="<?= (int) $p['period_id'] ?>">
                                                    <label class="small" style="margin-right:6px;">
                                                        <input type="checkbox" name="close_to_retained_earnings" value="1" <?= ! empty($p['is_year_end']) ? 'checked' : '' ?>> Post RE Close
                                                    </label>
                                                    <button type="submit" class="btn btn-warning btn-xs">Close Period</button>
                                                <?= form_close() ?>
                                            <?php else: ?>
                                                <small class="text-muted">Closed <?= esc($p['closed_at'] ?? '') ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Post Opening Balances (Offsets Balanced to 3000 Retained Earnings / Opening Equity)</strong></div>
        <div class="panel-body">
            <?= form_open('accounting/postOpeningBalances') ?>
                <?= csrf_field() ?>
                <div class="form-inline" style="margin-bottom: 10px;">
                    <label>As of Date:&nbsp;</label>
                    <input type="date" name="as_of_date" class="form-control input-sm" value="<?= esc(date('Y-01-01')) ?>" required>
                    <button type="submit" class="btn btn-success btn-sm">Post Opening Balances Journal</button>
                </div>
                <table class="table table-bordered table-condensed">
                    <thead>
                        <tr><th>Code</th><th>Account</th><th>Type</th><th class="text-right">Current Opening</th><th>New Opening Balance</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $acc): ?>
                            <?php if (in_array($acc['account_type'], ['asset', 'liability', 'equity'], true) && (string) $acc['account_code'] !== '3000'): ?>
                                <tr>
                                    <td><?= esc($acc['account_code']) ?></td>
                                    <td><?= esc($acc['account_name']) ?></td>
                                    <td><?= esc(ucfirst($acc['account_type'])) ?></td>
                                    <td class="text-right"><?= to_currency($acc['opening_balance']) ?></td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="balances[<?= (int) $acc['account_id'] ?>]" class="form-control input-sm" value="0">
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>
