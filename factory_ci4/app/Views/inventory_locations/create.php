<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.inventory_location_create_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('inventory-locations/store') ?>">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.inventory_location_form') ?></h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-12">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="name" name="name" placeholder=" " value="<?= esc(old('name')) ?>" required>
                        <label for="name">Name</label>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="address" name="address" placeholder=" " value="<?= esc(old('address')) ?>">
                        <label for="address">Address</label>
                    </div>
                </div>
                <div class="col-md-12">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="4" placeholder="Optional notes"><?= esc(old('notes')) ?></textarea>
                    <small class="form-text text-secondary">Optional internal note for this location.</small>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= base_url('inventory-locations') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
            <button type="submit" class="btn btn-primary"><?= lang('App.actions_save') ?></button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
