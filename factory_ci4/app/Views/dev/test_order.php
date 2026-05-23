<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= esc(lang('App.test_order_page_title')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title mb-0" style="font-family: 'Poppins', sans-serif;"><?= esc(lang('App.test_order_page_title')) ?></h3>
    </div>
    <div class="card-body">
        <p class="text-secondary mb-4"><?= esc(lang('App.test_order_intro')) ?></p>

        <?php if ($products === []) : ?>
            <div class="alert alert-warning mb-4" role="alert"><?= esc(lang('App.test_order_no_products')) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= esc(site_url('dev/test-order')) ?>" id="sandbox-order-form">
            <?= csrf_field() ?>

            <div class="mb-4">
                <label class="form-label" for="customer_name"><?= esc(lang('App.test_order_customer_name')) ?></label>
                <input
                    type="text"
                    class="form-control"
                    id="customer_name"
                    name="customer_name"
                    value="<?= esc(old('customer_name', (string) ($defaultCustomerName ?? ''))) ?>"
                    autocomplete="organization"
                    required
                >
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="mb-0"><?= esc(lang('App.test_order_items_heading')) ?></h4>
                <button type="button" class="btn btn-primary btn-sm" id="sandbox-add-row">
                    <?= esc(lang('App.test_order_add_item')) ?>
                </button>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-vcenter card-table align-middle">
                    <thead>
                        <tr>
                            <th style="min-width: 260px;"><?= esc(lang('App.test_order_col_product')) ?></th>
                            <th style="width: 140px;"><?= esc(lang('App.test_order_col_quantity')) ?></th>
                            <th style="width: 1%;"></th>
                        </tr>
                    </thead>
                    <tbody id="sandbox-order-rows"></tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= esc(site_url('orders')) ?>" class="btn btn-outline-secondary"><?= esc(lang('App.actions_cancel')) ?></a>
                <button type="submit" class="btn btn-primary" <?= $products === [] ? 'disabled' : '' ?>><?= esc(lang('App.test_order_submit')) ?></button>
            </div>
        </form>
    </div>
</div>

<template id="sandbox-row-template">
    <tr class="sandbox-order-row">
        <td>
            <select class="form-select js-product-select" name="products[__IDX__][id]" required>
                <option value=""><?= esc(lang('App.test_order_select_product')) ?></option>
                <?php foreach ($products as $product) : ?>
                    <?php
                    $pid = (int) ($product['id'] ?? 0);
                    if ($pid <= 0) {
                        continue;
                    }
                    $pname = trim((string) ($product['name'] ?? ''));
                    $psku = trim((string) ($product['sku'] ?? ''));
                    ?>
                    <option value="<?= $pid ?>">
                        <?= esc($pname) ?><?= $psku !== '' ? ' — ' . esc($psku) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input
                type="number"
                class="form-control"
                name="products[__IDX__][quantity]"
                min="1"
                step="1"
                value="1"
                required
            >
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-outline-danger btn-sm js-remove-row"><?= esc(lang('App.test_order_remove')) ?></button>
        </td>
    </tr>
</template>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var rowsEl = document.getElementById('sandbox-order-rows');
    var addButton = document.getElementById('sandbox-add-row');
    var templateEl = document.getElementById('sandbox-row-template');
    var rowIndex = 0;

    function nextIndex() {
        rowIndex += 1;
        return rowIndex;
    }

    function bindRow(row) {
        var removeButton = row.querySelector('.js-remove-row');
        if (removeButton) {
            removeButton.addEventListener('click', function () {
                if (rowsEl.querySelectorAll('.sandbox-order-row').length > 1) {
                    row.remove();
                }
            });
        }
    }

    function addRow() {
        if (!templateEl || !templateEl.content) {
            return;
        }

        var idx = nextIndex();
        var html = templateEl.innerHTML.replace(/__IDX__/g, String(idx));
        var wrapper = document.createElement('tbody');
        wrapper.innerHTML = html.trim();
        var row = wrapper.querySelector('tr');
        if (!row) {
            return;
        }

        rowsEl.appendChild(row);
        bindRow(row);

        var select = row.querySelector('.js-product-select');
        if (select && select.options.length > 1 && !select.value) {
            select.selectedIndex = 1;
        }
    }

    if (addButton) {
        addButton.addEventListener('click', addRow);
    }

    addRow();
})();
</script>
<?= $this->endSection() ?>
