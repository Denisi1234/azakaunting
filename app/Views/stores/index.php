<?php
/**
 * @var array  $stores
 * @var int    $active_store_id
 * @var string $active_store
 * @var string $default_store
 * @var int    $total_stores
 * @var float  $total_units
 */
?>

<?= view('partial/header') ?>

<div id="stores_feedback" class="alert alert-dismissible" style="display: none; margin-bottom: 12px;">
    <span id="stores_feedback_text"></span>
</div>

<div class="row" style="margin-bottom: 14px;">
    <div class="col-sm-3 col-xs-6">
        <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px;">
                <small class="text-muted">Total Stores</small>
                <h3 id="kpi_total_stores" style="margin: 4px 0 0; font-weight: 700;"><?= (int) $total_stores ?></h3>
            </div>
        </div>
    </div>
    <div class="col-sm-3 col-xs-6">
        <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px;">
                <small class="text-muted">Active Store</small>
                <h4 id="kpi_active_store" style="margin: 6px 0 0; font-weight: 700;" class="text-primary"><?= esc($active_store) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-3 col-xs-6">
        <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px;">
                <small class="text-muted">Default Store</small>
                <h4 id="kpi_default_store" style="margin: 6px 0 0; font-weight: 700;" class="text-success"><?= esc($default_store) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-3 col-xs-6">
        <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px;">
                <small class="text-muted">Total Stock Units</small>
                <h3 id="kpi_total_units" style="margin: 4px 0 0; font-weight: 700;"><?= number_format($total_units, 0) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <div id="stores_toolbar">
            <button type="button" id="btn_new_store" class="btn btn-info btn-sm">
                <span class="glyphicon glyphicon-plus">&nbsp;</span>New Store / Branch
            </button>
        </div>

        <table id="stores_table"
               data-toggle="table"
               data-toolbar="#stores_toolbar"
               data-search="true"
               data-show-refresh="true"
               data-show-columns="true"
               data-pagination="true"
               data-page-size="15"
               data-striped="true"
               data-classes="table table-hover table-striped table-condensed">
            <thead>
                <tr>
                    <th data-field="location_id" data-sortable="true" data-width="70">ID</th>
                    <th data-field="location_name" data-sortable="true">Store / Branch Name</th>
                    <th data-field="status_html" data-align="center" data-width="170">Status</th>
                    <th data-field="sku_count" data-sortable="true" data-align="right" data-width="110">Products</th>
                    <th data-field="total_units" data-sortable="true" data-align="right" data-width="120">Stock Units</th>
                    <th data-field="actions_html" data-align="right" data-width="260">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Add / Edit Store Modal -->
<div class="modal fade" id="store_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="store_modal_title">New Store / Branch</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="store_location_id" value="-1">
                <div class="form-group">
                    <label for="store_location_name">Store / Branch Name</label>
                    <input type="text" id="store_location_name" class="form-control input-sm" placeholder="e.g. Kariakoo Branch" required>
                </div>
                <div class="checkbox">
                    <label>
                        <input type="checkbox" id="store_is_default"> Set as default store
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" id="btn_save_store" class="btn btn-primary btn-sm">
                    <span class="glyphicon glyphicon-ok">&nbsp;</span>Save Store
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const urls = {
        save:       <?= json_encode(site_url('stores/save')) ?>,
        switchBase: <?= json_encode(site_url('stores/switch')) ?>,
        defBase:    <?= json_encode(site_url('stores/setDefault')) ?>,
        delBase:    <?= json_encode(site_url('stores/delete')) ?>
    };
    const csrfName = <?= json_encode(csrf_token()) ?>;
    const csrfHash = <?= json_encode(csrf_hash()) ?>;
    let storeRows  = <?= json_encode($stores) ?>;

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function showFeedback(type, msg) {
        const el = document.getElementById('stores_feedback');
        el.className = 'alert alert-dismissible alert-' + type;
        el.style.display = 'block';
        document.getElementById('stores_feedback_text').textContent = msg;
    }

    function formatRows(rows) {
        return rows.map(r => {
            const badges = [];
            if (r.is_active) badges.push('<span class="label label-primary">Active</span>');
            if (r.is_default) badges.push('<span class="label label-success">Default</span>');
            if (badges.length === 0) badges.push('<span class="label label-default">Branch</span>');

            const switchBtn = r.is_active
                ? ''
                : '<button type="button" class="btn btn-primary btn-xs" data-switch="' + r.location_id + '" title="Use this store in POS"><span class="glyphicon glyphicon-transfer"></span> Switch</button> ';
            const defBtn = r.is_default
                ? ''
                : '<button type="button" class="btn btn-default btn-xs" data-default="' + r.location_id + '" title="Set as default">Default</button> ';
            const editBtn = '<button type="button" class="btn btn-default btn-xs" data-edit="' + r.location_id + '" title="Edit"><span class="glyphicon glyphicon-edit"></span></button> ';
            const delBtn  = '<button type="button" class="btn btn-danger btn-xs" data-del="' + r.location_id + '" title="Delete"><span class="glyphicon glyphicon-trash"></span></button>';

            return Object.assign({}, r, {
                location_name: '<strong>' + esc(r.location_name) + '</strong>',
                status_html: badges.join(' '),
                total_units: Number(r.total_units || 0).toLocaleString(),
                actions_html: switchBtn + defBtn + editBtn + delBtn
            });
        });
    }

    function refreshTable(rows) {
        storeRows = rows;
        $('#stores_table').bootstrapTable('load', formatRows(rows));

        document.getElementById('kpi_total_stores').textContent = rows.length;
        const active = rows.find(r => r.is_active) || rows[0];
        const def    = rows.find(r => r.is_default) || rows[0];
        const units  = rows.reduce((sum, r) => sum + Number(r.total_units || 0), 0);
        document.getElementById('kpi_active_store').textContent  = active ? active.location_name : '—';
        document.getElementById('kpi_default_store').textContent = def ? def.location_name : '—';
        document.getElementById('kpi_total_units').textContent   = Math.round(units).toLocaleString();
    }

    function postJson(url, body) {
        const payload = Object.assign({}, body || {});
        payload[csrfName] = csrfHash;
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfHash
            },
            body: JSON.stringify(payload)
        }).then(async r => {
            const data = await r.json();
            if (!r.ok || !data.success) throw new Error(data.message || 'Action failed.');
            return data;
        });
    }

    $(document).ready(function() {
        $('#stores_table').bootstrapTable({ data: formatRows(storeRows) });

        $('#btn_new_store').on('click', function() {
            $('#store_modal_title').text('New Store / Branch');
            $('#store_location_id').val('-1');
            $('#store_location_name').val('');
            $('#store_is_default').prop('checked', false);
            $('#store_modal').modal('show');
            setTimeout(() => $('#store_location_name').focus(), 250);
        });

        $('#btn_save_store').on('click', function() {
            const name = $('#store_location_name').val().trim();
            if (!name) {
                $('#store_location_name').focus();
                return;
            }
            postJson(urls.save, {
                location_id: Number($('#store_location_id').val()),
                location_name: name,
                is_default: $('#store_is_default').is(':checked') ? 1 : 0
            }).then(data => {
                $('#store_modal').modal('hide');
                refreshTable(data.rows);
                showFeedback('success', data.message);
            }).catch(err => showFeedback('danger', err.message));
        });

        $('#stores_table').on('click', '[data-edit]', function() {
            const id = Number($(this).attr('data-edit'));
            const row = storeRows.find(r => r.location_id === id);
            if (!row) return;
            $('#store_modal_title').text('Edit Store / Branch');
            $('#store_location_id').val(row.location_id);
            $('#store_location_name').val(row.location_name);
            $('#store_is_default').prop('checked', !!row.is_default);
            $('#store_modal').modal('show');
        });

        $('#stores_table').on('click', '[data-switch]', function() {
            const id = Number($(this).attr('data-switch'));
            postJson(urls.switchBase + '/' + id, {})
                .then(data => {
                    refreshTable(data.rows);
                    showFeedback('success', data.message);
                })
                .catch(err => showFeedback('danger', err.message));
        });

        $('#stores_table').on('click', '[data-default]', function() {
            const id = Number($(this).attr('data-default'));
            postJson(urls.defBase + '/' + id, {})
                .then(data => {
                    refreshTable(data.rows);
                    showFeedback('success', data.message);
                })
                .catch(err => showFeedback('danger', err.message));
        });

        $('#stores_table').on('click', '[data-del]', function() {
            const id = Number($(this).attr('data-del'));
            if (!confirm('Delete this store / branch?')) return;
            postJson(urls.delBase + '/' + id, {})
                .then(data => {
                    refreshTable(data.rows);
                    showFeedback('info', data.message);
                })
                .catch(err => showFeedback('danger', err.message));
        });
    });
})();
</script>

<?= view('partial/footer') ?>
