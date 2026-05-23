<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?>Spools<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert"><?= esc((string) session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc((string) session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="font-family: 'Poppins', sans-serif;">Spools</h3>
        <a href="<?= base_url('spools/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-plus me-1"></i>New Spool
        </a>
    </div>
    <div class="card-body border-top">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label" for="spools-name-filter">Name</label>
                <input type="text" id="spools-name-filter" class="form-control" placeholder="Search spool name">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="spools-color-filter">Color</label>
                <select id="spools-color-filter" class="form-select">
                    <option value="">All</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label" for="spools-status-filter">Status</label>
                <select id="spools-status-filter" class="form-select">
                    <option value="">All</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="spools-location-filter">Location</label>
                <select id="spools-location-filter" class="form-select">
                    <option value="">All</option>
                </select>
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="spools-filter-reset" class="btn btn-outline-secondary">Reset</button>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Notes</th>
                    <th class="w-1">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($spools)): ?>
                    <?php foreach ($spools as $spool): ?>
                        <?php
                        $status = strtoupper((string) ($spool['status'] ?? 'EMPTY'));
                        $statusBadgeClass = 'bg-secondary-lt text-secondary';
                        if ($status === 'FULL') {
                            $statusBadgeClass = 'bg-green-lt text-green';
                        } elseif ($status === 'IN_USE') {
                            $statusBadgeClass = 'bg-yellow-lt text-yellow';
                        } elseif ($status === 'EMPTY') {
                            $statusBadgeClass = 'bg-red-lt text-red';
                        }

                        $colorHex = trim((string) ($spool['color_hex'] ?? ''));
                        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $colorHex)) {
                            $colorHex = '#6b7280';
                        }
                        ?>
                        <tr
                            class="js-spool-row"
                            data-name="<?= esc(strtolower(trim((string) (($spool['brand'] ?? '') . ' ' . ($spool['product_name'] ?? '')))), 'attr') ?>"
                            data-color="<?= esc(strtolower((string) ($spool['color_name'] ?? '')), 'attr') ?>"
                            data-status="<?= esc(strtolower($status), 'attr') ?>"
                            data-location="<?= esc(strtolower((string) ($spool['location_name'] ?? '')), 'attr') ?>"
                        >
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="d-inline-block rounded-circle border border-secondary" style="width: 0.875rem; height: 0.875rem; background-color: <?= esc($colorHex) ?>;"></span>
                                    <span><?= esc(trim((string) (($spool['brand'] ?? '') . ' ' . ($spool['product_name'] ?? '')))) ?></span>
                                </div>
                            </td>
                            <td><span class="badge <?= esc($statusBadgeClass) ?>"><?= esc($status) ?></span></td>
                            <td><?= esc((string) ($spool['location_name'] ?? '-')) ?></td>
                            <td><?= esc((string) ($spool['notes'] ?? '-')) ?></td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="<?= base_url('spools/edit/' . (int) ($spool['id'] ?? 0)) ?>" class="btn btn-outline-secondary btn-icon btn-sm" title="Edit" aria-label="Edit"><i class="ti ti-pencil"></i></a>
                                    <form method="post" action="<?= base_url('spools/delete/' . (int) ($spool['id'] ?? 0)) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-icon btn-sm" onclick="return confirm('Delete this spool?');" title="Delete" aria-label="Delete"><i class="ti ti-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">No spools yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = document.querySelectorAll('.js-spool-row');
    var nameFilter = document.getElementById('spools-name-filter');
    var colorFilter = document.getElementById('spools-color-filter');
    var statusFilter = document.getElementById('spools-status-filter');
    var locationFilter = document.getElementById('spools-location-filter');
    var resetBtn = document.getElementById('spools-filter-reset');

    function fillSelectFromRows(selectEl, dataKey) {
        if (!selectEl) {
            return;
        }
        var unique = [];
        rows.forEach(function (row) {
            var value = String(row.getAttribute(dataKey) || '').trim();
            if (value !== '' && unique.indexOf(value) === -1) {
                unique.push(value);
            }
        });
        unique.sort();
        unique.forEach(function (value) {
            var option = document.createElement('option');
            option.value = value;
            option.textContent = value.toUpperCase();
            selectEl.appendChild(option);
        });
    }

    function applyFilters() {
        var nameValue = String(nameFilter ? nameFilter.value : '').toLowerCase().trim();
        var colorValue = String(colorFilter ? colorFilter.value : '').toLowerCase().trim();
        var statusValue = String(statusFilter ? statusFilter.value : '').toLowerCase().trim();
        var locationValue = String(locationFilter ? locationFilter.value : '').toLowerCase().trim();

        rows.forEach(function (row) {
            var rowName = String(row.getAttribute('data-name') || '');
            var rowColor = String(row.getAttribute('data-color') || '');
            var rowStatus = String(row.getAttribute('data-status') || '');
            var rowLocation = String(row.getAttribute('data-location') || '');
            var matches = (nameValue === '' || rowName.indexOf(nameValue) !== -1)
                && (colorValue === '' || rowColor === colorValue)
                && (statusValue === '' || rowStatus === statusValue)
                && (locationValue === '' || rowLocation === locationValue);
            row.style.display = matches ? '' : 'none';
        });
    }

    fillSelectFromRows(colorFilter, 'data-color');
    fillSelectFromRows(statusFilter, 'data-status');
    fillSelectFromRows(locationFilter, 'data-location');

    if (nameFilter) {
        nameFilter.addEventListener('input', applyFilters);
    }
    if (colorFilter) {
        colorFilter.addEventListener('change', applyFilters);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', applyFilters);
    }
    if (locationFilter) {
        locationFilter.addEventListener('change', applyFilters);
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (nameFilter) {
                nameFilter.value = '';
            }
            if (colorFilter) {
                colorFilter.value = '';
            }
            if (statusFilter) {
                statusFilter.value = '';
            }
            if (locationFilter) {
                locationFilter.value = '';
            }
            applyFilters();
        });
    }
});
</script>
<?= $this->endSection() ?>
