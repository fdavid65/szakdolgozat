<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.materials_edit_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('materials/update/' . $material['id']) ?>">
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
                                    $selectedItemId = (string) old('inventory_item_id', $material['inventory_item_id'] ?? '');
                                    $selected = $selectedItemId === (string) $item['id'];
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
                            <div class="form-floating">
                                <input type="text" id="name" name="name" class="form-control" placeholder=" " value="<?= esc(old('name', $material['name'])) ?>" required>
                                <label for="name"><?= lang('App.materials_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="text" id="brand" name="brand_view" class="form-control" placeholder=" " value="<?= esc(old('brand_view', $material['brand'])) ?>" readonly>
                                <label for="brand"><?= lang('App.materials_brand') ?></label>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <input type="text" id="type" name="type_view" class="form-control" placeholder=" " value="<?= esc(old('type_view', $material['type'])) ?>" readonly>
                                <label for="type"><?= lang('App.materials_type') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="category_display" class="form-control" placeholder=" " value="<?= esc(old('category_display', $material['category'])) ?>" readonly>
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
                                <input type="text" id="color_name" name="color_name" class="form-control" placeholder=" " value="<?= esc(old('color_name', $material['color_name'])) ?>">
                                <label for="color_name"><?= lang('App.materials_color_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="color_hex" class="form-label"><?= lang('App.materials_color_hex') ?></label>
                            <input type="color" id="color_hex" name="color_hex" class="form-control form-control-color w-100" value="<?= esc(old('color_hex', $material['color_hex'] ?: '#3B82F6')) ?>" title="<?= lang('App.materials_color_hex') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= base_url('materials') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.actions_update') ?></button>
            </div>
        </div>
    </div>
</form>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemSelect = document.getElementById('inventory_item_id');
    const brandInput = document.getElementById('brand');
    const typeInput = document.getElementById('type');
    const categoryInput = document.getElementById('category_display');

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
    };

    itemSelect.addEventListener('change', syncItemData);
    syncItemData();
});
</script>
<?= $this->endSection() ?>
