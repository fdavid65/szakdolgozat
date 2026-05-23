<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.inventory_edit_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('inventory/update/' . (int) $item['id']) ?>">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.inventory_item_form') ?></h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="sku" name="sku" placeholder=" " value="<?= esc(old('sku', $item['sku'] ?? '')) ?>" required>
                        <label for="sku"><?= lang('App.inventory_sku') ?></label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="name" name="name" placeholder=" " value="<?= esc(old('name', $item['name'] ?? '')) ?>" required>
                        <label for="name"><?= lang('App.inventory_item_name') ?></label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="category" name="category" placeholder=" " value="<?= esc(old('category', $item['category'] ?? '')) ?>" required>
                        <label for="category"><?= lang('App.inventory_category') ?></label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="unit" name="unit" placeholder=" " value="<?= esc(old('unit', $item['unit'] ?? '')) ?>">
                        <label for="unit"><?= lang('App.inventory_unit') ?></label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-floating">
                        <input type="number" step="0.001" class="form-control" id="min_stock" name="min_stock" placeholder=" " value="<?= esc(old('min_stock', $item['min_stock'] ?? '0')) ?>">
                        <label for="min_stock"><?= lang('App.inventory_min_stock') ?></label>
                    </div>
                </div>
                <div class="col-md-4 d-flex align-items-center">
                    <label class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= (int) old('is_active', $item['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= lang('App.inventory_is_active') ?></span>
                    </label>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= base_url('inventory') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
            <button type="submit" class="btn btn-primary"><?= lang('App.actions_update') ?></button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
