<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.materials_create_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('materials/store') ?>">
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header py-3">
                    <h3 class="card-title"><?= lang('App.materials_basic_data') ?></h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="inventory_item_id" class="form-label"><?= lang('App.materials_inventory_item') ?></label>
                            <select id="inventory_item_id" name="inventory_item_id" class="form-select" required>
                                <option value=""><?= lang('App.materials_select_inventory_item') ?></option>
                                <?php foreach ($inventoryItems as $item): ?>
                                    <?php
                                    $selected = (string) old('inventory_item_id') === (string) $item['id'];
                                    ?>
                                    <option
                                        value="<?= esc((string) $item['id']) ?>"
                                        data-brand="<?= esc((string) ($item['brand'] ?? '')) ?>"
                                        data-type="<?= esc((string) ($item['type'] ?? '')) ?>"
                                        data-category="<?= esc((string) ($item['category'] ?? '')) ?>"
                                        data-sku="<?= esc((string) ($item['sku'] ?? '')) ?>"
                                        <?= $selected ? 'selected' : '' ?>
                                    >
                                        <?= esc((string) ($item['sku'] ?? '-')) ?> - <?= esc((string) ($item['name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="location_code" class="form-label"><?= lang('App.materials_location') ?></label>
                            <select id="location_code" name="location_code" class="form-select" required>
                                <?php
                                $selectedLocation = (string) old('location_code');
                                $locationOptions = [];
                                foreach ($inventoryBalances as $balance) {
                                    $key = (string) ($balance['inventory_item_id'] ?? '') . '|' . (string) ($balance['location_code'] ?? '');
                                    $locationOptions[$key] = $balance;
                                }
                                ?>
                                <?php foreach ($locationOptions as $balance): ?>
                                    <?php
                                    $loc = (string) ($balance['location_code'] ?? '');
                                    $itemId = (string) ($balance['inventory_item_id'] ?? '');
                                    $qty = (string) ($balance['quantity'] ?? '0');
                                    ?>
                                    <option value="<?= esc($loc) ?>" data-item-id="<?= esc($itemId) ?>" <?= $selectedLocation === $loc ? 'selected' : '' ?>>
                                        <?= esc($loc) ?> (<?= lang('App.materials_stock_label') ?>: <?= esc($qty) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="name" name="name" class="form-control" placeholder=" " value="<?= esc(old('name')) ?>" required>
                                <label for="name"><?= lang('App.materials_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="text" id="brand" name="brand_view" class="form-control" placeholder=" " value="<?= esc(old('brand_view')) ?>" readonly>
                                <label for="brand"><?= lang('App.materials_brand') ?></label>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="text" id="type" name="type_view" class="form-control" placeholder=" " value="<?= esc(old('type_view')) ?>" readonly>
                                <label for="type"><?= lang('App.materials_type') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="category_display" class="form-control" placeholder=" " value="" readonly>
                                <label for="category_display"><?= lang('App.materials_category') ?></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header py-3">
                    <h3 class="card-title"><?= lang('App.materials_color_data') ?></h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="color_name" name="color_name" class="form-control" placeholder=" " value="<?= esc(old('color_name')) ?>">
                                <label for="color_name"><?= lang('App.materials_color_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="color_hex" class="form-label"><?= lang('App.materials_color_hex') ?></label>
                            <input type="color" id="color_hex" name="color_hex" class="form-control form-control-color w-100" value="<?= esc(old('color_hex', '#3B82F6')) ?>" title="<?= lang('App.materials_color_hex') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <?php $autoCreateSpoolChecked = old('auto_create_spool'); ?>
            <?php $isAutoCreateSpoolEnabled = $autoCreateSpoolChecked === null || (string) $autoCreateSpoolChecked === '1'; ?>
            <div class="card">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-12">
                            <div class="form-check mb-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="auto_create_spool"
                                    name="auto_create_spool"
                                    value="1"
                                    <?= $isAutoCreateSpoolEnabled ? 'checked' : '' ?>
                                >
                                <label class="form-check-label" for="auto_create_spool">
                                    Auto-create a Spool for this material
                                </label>
                                <div class="form-text">
                                    This will automatically add a FULL spool to your primary inventory location.
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <label for="location_id" class="form-label">Spool Location</label>
                            <select
                                id="location_id"
                                name="location_id"
                                class="form-select"
                                <?= $isAutoCreateSpoolEnabled ? '' : 'disabled' ?>
                            >
                                <option value="">Select a location</option>
                                <?php foreach (($locations ?? []) as $location): ?>
                                    <?php $locationId = (int) ($location['id'] ?? 0); ?>
                                    <?php if ($locationId <= 0) {
                                        continue;
                                    } ?>
                                    <option
                                        value="<?= $locationId ?>"
                                        <?= (string) old('location_id') === (string) $locationId ? 'selected' : '' ?>
                                    >
                                        <?= esc((string) ($location['name'] ?? ('Location #' . $locationId))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="<?= base_url('materials') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.actions_save') ?></button>
            </div>
        </div>
    </div>
</form>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemSelect = document.getElementById('inventory_item_id');
    const locationSelect = document.getElementById('location_code');
    const brandInput = document.getElementById('brand');
    const typeInput = document.getElementById('type');
    const categoryInput = document.getElementById('category_display');
    const autoCreateSpoolCheckbox = document.getElementById('auto_create_spool');
    const spoolLocationSelect = document.getElementById('location_id');

    const syncSpoolLocationState = function () {
        if (!autoCreateSpoolCheckbox || !spoolLocationSelect) {
            return;
        }

        if (autoCreateSpoolCheckbox.checked) {
            spoolLocationSelect.removeAttribute('disabled');
            return;
        }

        spoolLocationSelect.value = '';
        spoolLocationSelect.setAttribute('disabled', 'disabled');
    };

    if (autoCreateSpoolCheckbox && spoolLocationSelect) {
        autoCreateSpoolCheckbox.addEventListener('change', syncSpoolLocationState);
        syncSpoolLocationState();
    }

    const mapCategory = function (value) {
        const v = (value || '').toLowerCase();
        if (v === 'filament') return 'Filament';
        if (v === 'resin') return 'Műgyanta';
        if (v === 'powder') return 'Por';
        return 'Egyéb';
    };

    const syncItemData = function () {
        const opt = itemSelect.options[itemSelect.selectedIndex];
        brandInput.value = opt ? (opt.dataset.brand || '') : '';
        typeInput.value = opt ? (opt.dataset.type || '') : '';
        categoryInput.value = opt ? mapCategory(opt.dataset.category || '') : '';

        const selectedItemId = opt ? String(opt.value) : '';
        Array.from(locationSelect.options).forEach(function (locOpt) {
            const match = !selectedItemId || String(locOpt.dataset.itemId || '') === selectedItemId;
            locOpt.hidden = !match;
        });

        const visibleOption = Array.from(locationSelect.options).find(function (locOpt) {
            return !locOpt.hidden;
        });
        if (visibleOption) {
            locationSelect.value = visibleOption.value;
        }
    };

    itemSelect.addEventListener('change', syncItemData);
    syncItemData();
});
</script>
<?= $this->endSection() ?>
