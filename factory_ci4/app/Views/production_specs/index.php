<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?>Production Specifications<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label" for="specs-name-filter">Product name</label>
                <input type="text" id="specs-name-filter" class="form-control" placeholder="Search product name">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="specs-sku-filter">SKU</label>
                <input type="text" id="specs-sku-filter" class="form-control" placeholder="Search SKU">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="specs-status-filter">Spec status</label>
                <select id="specs-status-filter" class="form-select">
                    <option value="">All</option>
                    <option value="missing">Missing</option>
                    <option value="configured">Configured</option>
                </select>
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="specs-filter-reset" class="btn btn-outline-secondary">Reset</button>
            </div>
        </div>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Price</th>
                    <th>Spec Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr
                        class="js-spec-row"
                        data-product-name="<?= esc(strtolower((string) ($product['name'] ?? '')), 'attr') ?>"
                        data-sku="<?= esc(strtolower((string) ($product['sku'] ?? '')), 'attr') ?>"
                        data-spec-status="<?= $hasSpec ? 'configured' : 'missing' ?>"
                    >
                        <td colspan="5" class="text-center text-secondary py-4">No products available.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <?php
                    $hasSpec = ! empty($product['has_spec']);
                    $specId = (int) ($product['spec_id'] ?? 0);
                    ?>
                    <tr>
                        <td class="fw-semibold"><?= esc((string) ($product['name'] ?? '-')) ?></td>
                        <td style="font-family: 'Courier New', Courier, monospace;"><?= esc((string) ($product['sku'] ?? '-')) ?></td>
                        <td><?= esc(number_format((float) ($product['price'] ?? 0), 0, '', ' ')) ?> HUF</td>
                        <td>
                            <?php if ($hasSpec): ?>
                                <span class="badge bg-blue-lt text-blue">Configured</span>
                            <?php else: ?>
                                <span class="badge bg-yellow-lt text-yellow">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($hasSpec && $specId > 0): ?>
                                <a href="<?= base_url('production-specs/edit/' . $specId) ?>" class="btn btn-outline-primary btn-icon btn-sm" title="Edit Spec" aria-label="Edit Spec"><i class="ti ti-pencil"></i></a>
                            <?php else: ?>
                                <a href="<?= base_url('production-specs/create/' . (int) ($product['id'] ?? 0)) ?>" class="btn btn-warning btn-icon btn-sm" title="Add Spec" aria-label="Add Spec">
                                    <i class="ti ti-alert-triangle"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = document.querySelectorAll('.js-spec-row');
    var nameFilter = document.getElementById('specs-name-filter');
    var skuFilter = document.getElementById('specs-sku-filter');
    var statusFilter = document.getElementById('specs-status-filter');
    var resetBtn = document.getElementById('specs-filter-reset');

    function applyFilter() {
        var nameValue = String(nameFilter ? nameFilter.value : '').toLowerCase().trim();
        var skuValue = String(skuFilter ? skuFilter.value : '').toLowerCase().trim();
        var statusValue = String(statusFilter ? statusFilter.value : '').toLowerCase().trim();
        rows.forEach(function (row) {
            var rowName = String(row.getAttribute('data-product-name') || '');
            var rowSku = String(row.getAttribute('data-sku') || '');
            var rowStatus = String(row.getAttribute('data-spec-status') || '');
            var matches = (nameValue === '' || rowName.indexOf(nameValue) !== -1)
                && (skuValue === '' || rowSku.indexOf(skuValue) !== -1)
                && (statusValue === '' || rowStatus === statusValue);
            row.style.display = matches ? '' : 'none';
        });
    }

    if (nameFilter) {
        nameFilter.addEventListener('input', applyFilter);
    }
    if (skuFilter) {
        skuFilter.addEventListener('input', applyFilter);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', applyFilter);
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (nameFilter) {
                nameFilter.value = '';
            }
            if (skuFilter) {
                skuFilter.value = '';
            }
            if (statusFilter) {
                statusFilter.value = '';
            }
            applyFilter();
        });
    }
});
</script>
<?= $this->endSection() ?>
