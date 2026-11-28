<?php
/**
 * @var array  $stores
 * @var int    $active_store_id
 * @var string $active_store
 * @var int    $total_stores
 * @var int    $total_items
 * @var int    $total_sales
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
                <small class="text-muted">Total Isolated Stores</small>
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
                <small class="text-muted">Products (All Stores)</small>
                <h3 id="kpi_total_items" style="margin: 4px 0 0; font-weight: 700;"><?= number_format($total_items) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-sm-3 col-xs-6">
        <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px;">
                <small class="text-muted">Sales (All Stores)</small>
                <h3 id="kpi_total_sales" style="margin: 4px 0 0; font-weight: 700;"><?= number_format($total_sales) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <div id="stores_toolbar">
            <button type="button" id="btn_new_store" class="btn btn-info btn-sm">
                <span class="glyphicon glyphicon-plus">&nbsp;</span>New Store
            </button>
        </div>

        <table id="stores_table"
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
                    <th data-field="organization_id" data-sortable="true" data-width="70">ID</th>
                    <th data-field="name_html" data-sortable="true">Store Name</th>
                    <th data-field="status_html" data-align="center" data-width="150">Status</th>
                    <th data-field="item_count" data-sortable="true" data-align="right" data-width="110">Products</th>
                    <th data-field="sale_count" data-sortable="true" data-align="right" data-width="110">Sales</th>
                    <th data-field="actions_html" data-align="right" data-width="240">Actions</th>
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
                <h4 class="modal-title" id="store_modal_title">New Store</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="store_org_id" value="-1">
                <div class="form-group">
                    <label for="store_name">Store Name</label>
                    <input type="text" id="store_name" class="form-control input-sm" placeholder="e.g. Kariakoo Supermarket" required>
                </div>
                <p class="help-block small" style="margin-bottom: 0;">
                    Each store has its own completely isolated products, stock, sales, customers, and reports.
                </p>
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
            const statusHtml = r.is_active
                ? '<span class="label label-primary">Active Store</span>'
                : '<span class="label label-default">Isolated</span>';

            const switchBtn = r.is_active
                ? ''
                : '<button type="button" class="btn btn-primary btn-xs" data-switch="' + r.organization_id + '" title="Switch to this store"><span class="glyphicon glyphicon-transfer"></span> Switch</button> ';
            const editBtn = '<button type="button" class="btn btn-default btn-xs" data-edit="' + r.organization_id + '" title="Rename"><span class="glyphicon glyphicon-edit"></span></button> ';
            const delBtn  = r.is_active
                ? ''
                : '<button type="button" class="btn btn-danger btn-xs" data-del="' + r.organization_id + '" title="Archive"><span class="glyphicon glyphicon-trash"></span></button>';

            return Object.assign({}, r, {
                name_html: '<strong>' + esc(r.name) + '</strong>',
                status_html: statusHtml,
                actions_html: switchBtn + editBtn + delBtn
            });
        });
    }

    function refreshTable(rows) {
        storeRows = rows;
        $('#stores_table').bootstrapTable('load', formatRows(rows));
        document.getElementById('kpi_total_stores').textContent = rows.length;
        const active = rows.find(r => r.is_active) || rows[0];
        document.getElementById('kpi_active_store').textContent = active ? active.name : '—';
        document.getElementById('kpi_total_items').textContent  = rows.reduce((s, r) => s + Number(r.item_count || 0), 0).toLocaleString();
        document.getElementById('kpi_total_sales').textContent  = rows.reduce((s, r) => s + Number(r.sale_count || 0), 0).toLocaleString();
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
            $('#store_modal_title').text('New Store');
            $('#store_org_id').val('-1');
            $('#store_name').val('');
            $('#store_modal').modal('show');
            setTimeout(() => $('#store_name').focus(), 250);
        });

        $('#btn_save_store').on('click', function() {
            const name = $('#store_name').val().trim();
            if (!name) {
                $('#store_name').focus();
                return;
            }
            postJson(urls.save, {
                organization_id: Number($('#store_org_id').val()),
                name: name
            }).then(data => {
                $('#store_modal').modal('hide');
                refreshTable(data.rows);
                showFeedback('success', data.message);
            }).catch(err => showFeedback('danger', err.message));
        });

        $('#stores_table').on('click', '[data-edit]', function() {
            const id = Number($(this).attr('data-edit'));
            const row = storeRows.find(r => r.organization_id === id);
            if (!row) return;
            $('#store_modal_title').text('Rename Store');
            $('#store_org_id').val(row.organization_id);
            $('#store_name').val(row.name);
            $('#store_modal').modal('show');
        });

        $('#stores_table').on('click', '[data-switch]', function() {
            const id = Number($(this).attr('data-switch'));
            postJson(urls.switchBase + '/' + id, {})
                .then(data => {
                    try {
                        localStorage.removeItem('azakaunting_st_basket_v1');
                        localStorage.removeItem('azakaunting_st_held_v1');
                    } catch (e) {}
                    window.location.href = <?= json_encode(site_url('stores')) ?> + '?org=' + encodeURIComponent(id) + '&t=' + Date.now();
                })
                .catch(err => showFeedback('danger', err.message));
        });

        $('#stores_table').on('click', '[data-del]', function() {
            const id = Number($(this).attr('data-del'));
            if (!confirm('Archive this store?')) return;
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
