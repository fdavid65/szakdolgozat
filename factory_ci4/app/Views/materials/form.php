<?= $this->extend('layout/main') ?>

<?php
$isEdit = is_array($material ?? null);
$pageTitle = $isEdit ? 'Edit Material' : 'New Material';
$brandOptions = [
    'Anycubic',
    'Bambu Lab',
    'Prusament',
    'eSun',
    'Sunlu',
    'Overture',
    'Jayo',
    'Polymaker',
    'Devil Design',
    'AzureFilm',
    'Fiberlogy',
    'Spectrum',
    'Hatchbox',
    'Generic',
];
$typeOptions = ['PLA', 'PETG', 'ASA', 'ABS', 'TPU'];
?>

<?= $this->section('page_title') ?><?= esc($pageTitle) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc((string) session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form method="post" action="<?= base_url('materials/save') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) ($material['id'] ?? 0) : 0 ?>">

    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= esc($pageTitle) ?></h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="brand">Brand</label>
                    <select class="form-select" id="brand" name="brand" required>
                        <option value="">Select brand</option>
                        <?php foreach ($brandOptions as $brandOption): ?>
                            <option value="<?= esc($brandOption) ?>" <?= (string) ($material['brand'] ?? '') === $brandOption ? 'selected' : '' ?>>
                                <?= esc($brandOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="type">Type</label>
                    <select class="form-select" id="type" name="type" required>
                        <option value="">Select type</option>
                        <?php foreach ($typeOptions as $typeOption): ?>
                            <option value="<?= esc($typeOption) ?>" <?= strtoupper((string) ($material['type'] ?? '')) === $typeOption ? 'selected' : '' ?>>
                                <?= esc($typeOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="product_name" name="product_name" placeholder=" " value="<?= esc((string) ($material['product_name'] ?? '')) ?>" required>
                        <label for="product_name">Product Name</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="number" min="1" class="form-control" id="weight_grams" name="weight_grams" placeholder=" " value="<?= esc((string) ($material['weight_grams'] ?? 1000)) ?>" required>
                        <label for="weight_grams">Weight (grams)</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="color_name" name="color_name" placeholder=" " value="<?= esc((string) ($material['color_name'] ?? '')) ?>">
                        <label for="color_name">Color Name</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="color_hex">Color Hex</label>
                    <div class="d-flex align-items-center gap-2">
                        <input
                            type="text"
                            class="form-control text-uppercase"
                            id="color_hex"
                            name="color_hex"
                            placeholder="#RRGGBB"
                            value="<?= esc((string) ($material['color_hex'] ?? '#000000')) ?>"
                            autocomplete="off"
                        >
                        <span
                            id="color_hex_preview"
                            class="d-inline-block rounded-circle border border-secondary"
                            style="width: 2rem; height: 2rem; background-color: <?= esc((string) ($material['color_hex'] ?? '#000000')) ?>;"
                            aria-label="Selected color preview"
                        ></span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3" id="color_hex_palette" aria-label="Quick color palette">
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#000000" title="Black" aria-label="Select black" style="width: 1.6rem; height: 1.6rem; background-color: #000000;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#FFFFFF" title="White" aria-label="Select white" style="width: 1.6rem; height: 1.6rem; background-color: #FFFFFF;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#FF0000" title="Red" aria-label="Select red" style="width: 1.6rem; height: 1.6rem; background-color: #FF0000;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#00FF00" title="Green" aria-label="Select green" style="width: 1.6rem; height: 1.6rem; background-color: #00FF00;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#0000FF" title="Blue" aria-label="Select blue" style="width: 1.6rem; height: 1.6rem; background-color: #0000FF;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#FFFF00" title="Yellow" aria-label="Select yellow" style="width: 1.6rem; height: 1.6rem; background-color: #FFFF00;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#FFA500" title="Orange" aria-label="Select orange" style="width: 1.6rem; height: 1.6rem; background-color: #FFA500;"></button>
                        <button type="button" class="btn p-0 border border-secondary rounded-circle" data-color="#808080" title="Grey" aria-label="Select grey" style="width: 1.6rem; height: 1.6rem; background-color: #808080;"></button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <?php if (! $isEdit): ?>
                <?php
                $autoCreateSpoolChecked = old('auto_create_spool');
                $isAutoCreateSpoolEnabled = $autoCreateSpoolChecked === null || (string) $autoCreateSpoolChecked === '1';
                ?>
                <div class="row g-3 mb-3">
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
                                <option value="<?= $locationId ?>" <?= (string) old('location_id') === (string) $locationId ? 'selected' : '' ?>>
                                    <?= esc((string) ($location['name'] ?? ('Location #' . $locationId))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= base_url('materials') ?>" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Update' : 'Create' ?>
                </button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const colorInput = document.getElementById('color_hex');
    const colorPreview = document.getElementById('color_hex_preview');
    const palette = document.getElementById('color_hex_palette');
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

    if (!colorInput || !colorPreview || !palette) {
        return;
    }

    const normalizeHex = function (value) {
        return String(value || '').trim().toUpperCase();
    };

    const isValidHex = function (value) {
        return /^#([0-9A-F]{6})$/.test(value);
    };

    const updatePreview = function (value) {
        if (isValidHex(value)) {
            colorPreview.style.backgroundColor = value;
        }
    };

    palette.addEventListener('click', function (event) {
        const target = event.target.closest('[data-color]');
        if (!target) {
            return;
        }

        const selectedColor = normalizeHex(target.getAttribute('data-color'));
        colorInput.value = selectedColor;
        updatePreview(selectedColor);
    });

    colorInput.addEventListener('input', function () {
        const typedColor = normalizeHex(colorInput.value);
        updatePreview(typedColor);
    });

    colorInput.value = normalizeHex(colorInput.value);
    updatePreview(colorInput.value);
});
</script>
<?= $this->endSection() ?>
