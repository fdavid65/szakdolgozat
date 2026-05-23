<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.inventory_locations_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.inventory_locations_title') ?></h3>
        <a href="<?= base_url('inventory-locations/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-plus me-1"></i><?= lang('App.inventory_add_location') ?>
        </a>
    </div>
    <div class="card-body border-top">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label" for="location-name-filter">Name</label>
                <input type="text" id="location-name-filter" class="form-control" placeholder="Search location name">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="location-address-filter">Address</label>
                <select id="location-address-filter" class="form-select">
                    <option value="">All</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="location-user-filter">Responsible user</label>
                <select id="location-user-filter" class="form-select">
                    <option value="">All</option>
                </select>
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="location-filter-reset" class="btn btn-outline-secondary">Reset</button>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Responsible User</th>
                    <th>Address</th>
                    <th>Notes</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($locations)): ?>
                    <?php foreach ($locations as $location): ?>
                        <?php
                        $userName = trim((string) ($location['user_name'] ?? ''));
                        $userEmail = trim((string) ($location['user_email'] ?? ''));
                        $userDisplay = $userName !== '' ? $userName : $userEmail;
                        ?>
                        <tr
                            class="js-location-row"
                            data-location-name="<?= esc(strtolower((string) ($location['name'] ?? '')), 'attr') ?>"
                            data-address="<?= esc(strtolower(trim((string) ($location['address'] ?? ''))), 'attr') ?>"
                            data-user="<?= esc(strtolower($userDisplay !== '' ? $userDisplay : ''), 'attr') ?>"
                        >
                            <td><?= esc((string) ($location['name'] ?? '')) ?></td>
                            <td>
                                <?= $userDisplay !== '' ? esc($userDisplay) : '<span class="text-secondary">-</span>' ?>
                            </td>
                            <td>
                                <?php $address = trim((string) ($location['address'] ?? '')); ?>
                                <?= $address !== '' ? esc($address) : '<span class="text-secondary">-</span>' ?>
                            </td>
                            <td>
                                <?php $notes = trim((string) ($location['notes'] ?? '')); ?>
                                <?= $notes !== '' ? esc($notes) : '<span class="text-secondary">-</span>' ?>
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="<?= base_url('inventory-locations/edit/' . (int) $location['id']) ?>" class="btn btn-outline-secondary btn-icon btn-sm" title="<?= esc(lang('App.actions_edit'), 'attr') ?>" aria-label="<?= esc(lang('App.actions_edit'), 'attr') ?>"><i class="ti ti-pencil"></i></a>
                                    <a href="<?= base_url('inventory-locations/delete/' . (int) $location['id']) ?>" class="btn btn-outline-danger btn-icon btn-sm" title="<?= esc(lang('App.actions_delete'), 'attr') ?>" aria-label="<?= esc(lang('App.actions_delete'), 'attr') ?>"><i class="ti ti-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4"><?= lang('App.inventory_locations_empty') ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = document.querySelectorAll('.js-location-row');
    var nameFilter = document.getElementById('location-name-filter');
    var addressFilter = document.getElementById('location-address-filter');
    var userFilter = document.getElementById('location-user-filter');
    var resetBtn = document.getElementById('location-filter-reset');

    function appendUniqueOptions(selectEl, dataKey) {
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
            option.textContent = value;
            selectEl.appendChild(option);
        });
    }

    function applyFilter() {
        var nameValue = String(nameFilter ? nameFilter.value : '').toLowerCase().trim();
        var addressValue = String(addressFilter ? addressFilter.value : '').toLowerCase().trim();
        var userValue = String(userFilter ? userFilter.value : '').toLowerCase().trim();

        rows.forEach(function (row) {
            var rowName = String(row.getAttribute('data-location-name') || '');
            var rowAddress = String(row.getAttribute('data-address') || '');
            var rowUser = String(row.getAttribute('data-user') || '');
            var matches = (nameValue === '' || rowName.indexOf(nameValue) !== -1)
                && (addressValue === '' || rowAddress === addressValue)
                && (userValue === '' || rowUser === userValue);
            row.style.display = matches ? '' : 'none';
        });
    }

    appendUniqueOptions(addressFilter, 'data-address');
    appendUniqueOptions(userFilter, 'data-user');

    if (nameFilter) {
        nameFilter.addEventListener('input', applyFilter);
    }
    if (addressFilter) {
        addressFilter.addEventListener('change', applyFilter);
    }
    if (userFilter) {
        userFilter.addEventListener('change', applyFilter);
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (nameFilter) {
                nameFilter.value = '';
            }
            if (addressFilter) {
                addressFilter.value = '';
            }
            if (userFilter) {
                userFilter.value = '';
            }
            applyFilter();
        });
    }
});
</script>
<?= $this->endSection() ?>
