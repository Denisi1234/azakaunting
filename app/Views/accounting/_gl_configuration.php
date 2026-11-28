<?php if ($active_tab === 'account_groups'): ?>
    <div id="toolbar" class="print_hide">
        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#addAccountGroupModal">
            <span class="glyphicon glyphicon-plus">&nbsp;</span>Add Account Class / Group
        </button>
    </div>

    <table class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Account Type</th>
                <th data-sortable="true">Class</th>
                <th data-sortable="true">Group Name</th>
                <th data-sortable="true">Code Prefix</th>
                <th data-sortable="true">Description</th>
                <th data-sortable="true">Status</th>
                <th class="print_hide">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($account_groups as $grp): ?>
                <tr>
                    <td><span class="label label-info"><?= esc(ucfirst((string) $grp['account_type'])) ?></span></td>
                    <td><strong><?= esc($grp['class_name']) ?></strong></td>
                    <td><?= esc($grp['group_name']) ?></td>
                    <td><code><?= esc($grp['code_prefix'] ?: '-') ?></code></td>
                    <td><?= esc($grp['description'] ?: '-') ?></td>
                    <td><span class="label label-<?= (int) $grp['is_active'] === 1 ? 'success' : 'default' ?>"><?= (int) $grp['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <td class="print_hide">
                        <?= form_open('accounting/deleteAccountGroup', ['style' => 'display:inline;']) ?>
                            <?= form_hidden('group_id', (string) $grp['group_id']) ?>
                            <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this account group?');">Delete</button>
                        <?= form_close() ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="modal fade" id="addAccountGroupModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('accounting/saveAccountGroup') ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Add Account Class &amp; Group</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label>Account Type *</label>
                                <select name="account_type" class="form-control input-sm" required>
                                    <option value="asset">Asset</option>
                                    <option value="liability">Liability</option>
                                    <option value="equity">Equity</option>
                                    <option value="revenue">Revenue</option>
                                    <option value="expense">Expense</option>
                                </select>
                            </div>
                            <div class="col-sm-6 form-group">
                                <label>Code Prefix</label>
                                <input type="text" name="code_prefix" class="form-control input-sm" placeholder="e.g. 1100">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Class Name *</label>
                            <input type="text" name="class_name" class="form-control input-sm" placeholder="e.g. Current Assets, Operating Expenses" required>
                        </div>
                        <div class="form-group">
                            <label>Group Name *</label>
                            <input type="text" name="group_name" class="form-control input-sm" placeholder="e.g. Cash & Bank, Receivables, Utilities" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="description" class="form-control input-sm">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Group</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

<?php elseif ($active_tab === 'accounting_settings'): ?>
    <table class="table table-striped table-hover"
           data-toggle="table"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Resource</th>
                <th>Default GL Account</th>
                <th>Optional / Secondary Account</th>
                <th class="print_hide">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($resource_settings as $rs): ?>
                <?php $formId = 'res_set_' . $rs['setting_id']; ?>
                <tr>
                    <td>
                        <strong><?= esc($rs['resource_label']) ?></strong>
                        <div class="small text-muted"><code><?= esc($rs['resource_key']) ?></code></div>
                    </td>
                    <td>
                        <?= form_open('accounting/saveAccountingSetting', ['id' => $formId, 'style' => 'margin:0;']) ?>
                            <?= form_hidden('setting_id', (string) $rs['setting_id']) ?>
                            <select name="default_account_id" class="form-control input-sm">
                                <option value="0">-- Not Mapped --</option>
                                <?php foreach ($coa_accounts as $acc): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>" <?= (int) ($rs['default_account_id'] ?? 0) === (int) $acc['account_id'] ? 'selected' : '' ?>>
                                        <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?= form_close() ?>
                    </td>
                    <td>
                        <select name="optional_account_id" form="<?= esc($formId) ?>" class="form-control input-sm">
                            <option value="0">-- None --</option>
                            <?php foreach ($coa_accounts as $acc): ?>
                                <option value="<?= (int) $acc['account_id'] ?>" <?= (int) ($rs['optional_account_id'] ?? 0) === (int) $acc['account_id'] ? 'selected' : '' ?>>
                                    <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="print_hide">
                        <button type="submit" form="<?= esc($formId) ?>" class="btn btn-primary btn-xs">Save</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php elseif ($active_tab === 'renewal_alerts'): ?>
    <div id="toolbar" class="print_hide">
        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#addRenewalAlertModal">
            <span class="glyphicon glyphicon-plus">&nbsp;</span>Add Renewal Alert
        </button>
    </div>

    <table class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Account</th>
                <th data-sortable="true">Renewal / Contract Title</th>
                <th data-sortable="true">Expiry Date</th>
                <th data-sortable="true" data-align="right">Days Left</th>
                <th data-sortable="true">Alert State</th>
                <th data-sortable="true">Notes</th>
                <th class="print_hide">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $todayTs = strtotime(date('Y-m-d')); ?>
            <?php foreach ($renewal_alerts as $al): ?>
                <?php
                $daysLeft = (int) round((strtotime((string) $al['expiry_date']) - $todayTs) / 86400);
                $isDone   = ($al['status'] ?? 'active') === 'renewed';
                $badge    = $isDone ? 'label-default' : ($daysLeft < 0 ? 'label-danger' : ($daysLeft <= (int) $al['alert_days_before'] ? 'label-warning' : 'label-success'));
                $stateLbl = $isDone ? 'Renewed' : ($daysLeft < 0 ? 'Expired' : ($daysLeft <= (int) $al['alert_days_before'] ? 'Expiring Soon' : 'Active'));
                ?>
                <tr>
                    <td><code><?= esc($al['account_code'] ?? '') ?></code> <?= esc($al['account_name'] ?? '') ?></td>
                    <td><strong><?= esc($al['renewal_title']) ?></strong></td>
                    <td><?= esc($al['expiry_date']) ?></td>
                    <td><?= $isDone ? '-' : esc((string) $daysLeft) ?></td>
                    <td><span class="label <?= esc($badge) ?>"><?= esc($stateLbl) ?></span></td>
                    <td><?= esc($al['notes'] ?: '-') ?></td>
                    <td class="print_hide">
                        <?php if (! $isDone): ?>
                            <?= form_open('accounting/markRenewalDone', ['style' => 'display:inline;']) ?>
                                <?= form_hidden('alert_id', (string) $al['alert_id']) ?>
                                <button type="submit" class="btn btn-xs btn-success">Mark Renewed</button>
                            <?= form_close() ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="modal fade" id="addRenewalAlertModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('accounting/saveRenewalAlert') ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Add Account Renewal Alert</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>GL Account *</label>
                            <select name="account_id" class="form-control input-sm" required>
                                <?php foreach ($coa_accounts as $acc): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Renewal / License / Contract Title *</label>
                            <input type="text" name="renewal_title" class="form-control input-sm" placeholder="e.g. Annual Business License / Insurance Policy" required>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label>Expiry Date *</label>
                                <input type="date" name="expiry_date" class="form-control input-sm" required>
                            </div>
                            <div class="col-sm-6 form-group">
                                <label>Alert Days Before</label>
                                <input type="number" name="alert_days_before" class="form-control input-sm" min="1" value="30">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <input type="text" name="notes" class="form-control input-sm">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Alert</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

<?php elseif ($active_tab === 'journal_types'): ?>
    <div id="toolbar" class="print_hide">
        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#addJournalTypeModal">
            <span class="glyphicon glyphicon-plus">&nbsp;</span>Add Journal Transaction Type
        </button>
    </div>

    <table class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Code</th>
                <th data-sortable="true">Transaction Type</th>
                <th data-sortable="true">Default Debit Account</th>
                <th data-sortable="true">Default Credit Account</th>
                <th data-sortable="true">Description</th>
                <th class="print_hide">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($journal_types as $jt): ?>
                <tr>
                    <td><code><?= esc($jt['type_code']) ?></code></td>
                    <td><strong><?= esc($jt['type_name']) ?></strong></td>
                    <td><?= ! empty($jt['debit_code']) ? esc($jt['debit_code'] . ' - ' . $jt['debit_name']) : '-' ?></td>
                    <td><?= ! empty($jt['credit_code']) ? esc($jt['credit_code'] . ' - ' . $jt['credit_name']) : '-' ?></td>
                    <td><?= esc($jt['description'] ?: '-') ?></td>
                    <td class="print_hide">
                        <?= form_open('accounting/deleteJournalType', ['style' => 'display:inline;']) ?>
                            <?= form_hidden('type_id', (string) $jt['type_id']) ?>
                            <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this journal type?');">Delete</button>
                        <?= form_close() ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="modal fade" id="addJournalTypeModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('accounting/saveJournalType') ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Add Journal Transaction Type</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-sm-4 form-group">
                                <label>Type Code *</label>
                                <input type="text" name="type_code" class="form-control input-sm" placeholder="e.g. SALES_INV" required>
                            </div>
                            <div class="col-sm-8 form-group">
                                <label>Type Name *</label>
                                <input type="text" name="type_name" class="form-control input-sm" placeholder="e.g. Sales Invoice Posting" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Default Debit Account</label>
                            <select name="default_debit_account_id" class="form-control input-sm">
                                <option value="0">-- None --</option>
                                <?php foreach ($coa_accounts as $acc): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Default Credit Account</label>
                            <select name="default_credit_account_id" class="form-control input-sm">
                                <option value="0">-- None --</option>
                                <?php foreach ($coa_accounts as $acc): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="description" class="form-control input-sm">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Transaction Type</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
<?php endif; ?>
