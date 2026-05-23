<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= $mode === 'edit' ? 'Edit Production Specification' : 'Create Production Specification' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$maxPrinterFileRows = (int) ($maxPrinterFileRows ?? count($printerModels));
$initialFiles = [];
if (! empty($files)) {
    $initialFiles = $files;
} elseif ($maxPrinterFileRows > 0) {
    $initialFiles = [['printer_model' => '', 'file_path' => '']];
}
?>
<form method="post" action="<?= esc($actionUrl) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="product_id" value="<?= (int) ($product['id'] ?? 0) ?>">

    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title mb-0">General Info</h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="estimated_time">Estimated Time (min)</label>
                    <input type="number" min="0" step="1" class="form-control" id="estimated_time" name="estimated_time" value="<?= esc((string) ($spec['estimated_time'] ?? '')) ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="estimated_filament">Estimated Filament (g)</label>
                    <input type="number" min="0" step="0.01" class="form-control" id="estimated_filament" name="estimated_filament" value="<?= esc((string) ($spec['estimated_filament'] ?? '')) ?>">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="size_x">Size X</label>
                    <input type="number" min="0" step="0.01" class="form-control" id="size_x" name="size_x" value="<?= esc((string) ($spec['size_x'] ?? '')) ?>">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="size_y">Size Y</label>
                    <input type="number" min="0" step="0.01" class="form-control" id="size_y" name="size_y" value="<?= esc((string) ($spec['size_y'] ?? '')) ?>">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="size_z">Size Z</label>
                    <input type="number" min="0" step="0.01" class="form-control" id="size_z" name="size_z" value="<?= esc((string) ($spec['size_z'] ?? '')) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="required_material_type">Required Material</label>
                    <?php $selectedMaterialType = strtolower(trim((string) ($spec['required_material_type'] ?? 'pla'))); ?>
                    <select class="form-select" id="required_material_type" name="required_material_type">
                        <?php foreach (['PLA', 'PETG', 'ABS', 'ASA', 'TPU', 'PC'] as $materialType): ?>
                            <option value="<?= esc($materialType) ?>" <?= strtolower($materialType) === $selectedMaterialType ? 'selected' : '' ?>>
                                <?= esc($materialType) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Printer Files</h3>
            <button type="button" class="btn btn-outline-primary btn-sm" id="add-printer-file-row" <?= $maxPrinterFileRows < 1 ? 'disabled' : '' ?>>Add File</button>
        </div>
        <div class="card-body">
            <?php if ($maxPrinterFileRows < 1): ?>
                <p class="text-secondary mb-0">Add at least one printer with a model family configured to attach print projects.</p>
            <?php endif; ?>
            <div
                id="printer-files-list"
                class="vstack gap-2<?= $maxPrinterFileRows < 1 ? ' d-none' : '' ?>"
                data-printer-models="<?= esc(json_encode($printerModels, JSON_THROW_ON_ERROR), 'attr') ?>"
                data-max-rows="<?= $maxPrinterFileRows ?>"
            >
                <?php foreach ($initialFiles as $file): ?>
                    <div class="row g-2 align-items-end js-printer-file-row">
                        <div class="col-12 col-md-4">
                            <label class="form-label">Printer Model</label>
                            <select name="file_printer_model[]" class="form-select js-printer-model-select">
                                <option value="">Select printer model</option>
                                <?php foreach ($printerModels as $printerModel): ?>
                                    <option value="<?= esc($printerModel, 'attr') ?>" <?= (string) ($file['printer_model'] ?? '') === (string) $printerModel ? 'selected' : '' ?>>
                                        <?= esc($printerModel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-7">
                            <label class="form-label">Print project (.3mf)</label>
                            <?php $currentFilePath = (string) ($file['file_path'] ?? ''); ?>
                            <?php if ($currentFilePath !== ''): ?>
                                <div class="small text-secondary mb-1">Current: <code><?= esc($currentFilePath) ?></code></div>
                            <?php endif; ?>
                            <input type="hidden" name="current_file_path[]" value="<?= esc($currentFilePath) ?>">
                            <input type="file" name="file_upload[]" class="form-control" accept=".3mf,.gcode,.stl,.zip,.bgcode">
                        </div>
                        <div class="col-12 col-md-1 d-grid">
                            <button type="button" class="btn btn-outline-danger btn-sm js-remove-printer-file-row">Delete</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= base_url('production-specs') ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $mode === 'edit' ? 'Update' : 'Create' ?></button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addFileRowButton = document.getElementById('add-printer-file-row');
    const filesList = document.getElementById('printer-files-list');
    if (!filesList) {
        return;
    }

    let printerModelsList = [];
    try {
        printerModelsList = JSON.parse(filesList.getAttribute('data-printer-models') || '[]');
    } catch (e) {
        printerModelsList = [];
    }

    const maxRows = parseInt(filesList.getAttribute('data-max-rows') || '0', 10) || 0;

    function escapeHtml(text) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function (ch) { return map[ch]; });
    }

    function escapeAttr(text) {
        return escapeHtml(text).replace(/`/g, '&#096;');
    }

    function buildPrinterOptionsHtml(selectedValue) {
        let html = '<option value="">Select printer model</option>';
        printerModelsList.forEach(function (label) {
            const sel = label === selectedValue ? ' selected' : '';
            html += '<option value="' + escapeAttr(label) + '"' + sel + '>' + escapeHtml(label) + '</option>';
        });
        return html;
    }

    function refreshPrinterModelExclusiveOptions() {
        const selects = Array.from(filesList.querySelectorAll('.js-printer-model-select'));
        selects.forEach(function (sel) {
            sel.querySelectorAll('option').forEach(function (opt) {
                if (!opt.value) {
                    opt.disabled = false;
                    return;
                }
                const takenElsewhere = selects.some(function (other) {
                    return other !== sel && other.value === opt.value;
                });
                opt.disabled = takenElsewhere;
            });
        });
    }

    function syncAddButtonState() {
        if (!addFileRowButton) {
            return;
        }
        const count = filesList.querySelectorAll('.js-printer-file-row').length;
        addFileRowButton.disabled = maxRows < 1 || count >= maxRows;
    }

    const bindRemoveButtons = function () {
        filesList.querySelectorAll('.js-remove-printer-file-row').forEach(function (button) {
            button.onclick = function () {
                const row = button.closest('.js-printer-file-row');
                if (row) {
                    row.remove();
                    refreshPrinterModelExclusiveOptions();
                    syncAddButtonState();
                }
            };
        });
    };

    if (addFileRowButton) {
        addFileRowButton.addEventListener('click', function () {
            const count = filesList.querySelectorAll('.js-printer-file-row').length;
            if (count >= maxRows) {
                return;
            }
            const row = document.createElement('div');
            row.className = 'row g-2 align-items-end js-printer-file-row';
            row.innerHTML =
                '<div class="col-12 col-md-4"><label class="form-label">Printer Model</label><select name="file_printer_model[]" class="form-select js-printer-model-select">' +
                buildPrinterOptionsHtml('') +
                '</select></div>' +
                '<div class="col-12 col-md-7"><label class="form-label">Print project (.3mf)</label><input type="hidden" name="current_file_path[]" value=""><input type="file" name="file_upload[]" class="form-control" accept=".3mf,.gcode,.stl,.zip,.bgcode"></div>' +
                '<div class="col-12 col-md-1 d-grid"><button type="button" class="btn btn-outline-danger btn-sm js-remove-printer-file-row">Delete</button></div>';
            filesList.appendChild(row);
            bindRemoveButtons();
            refreshPrinterModelExclusiveOptions();
            syncAddButtonState();
        });
    }

    filesList.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('js-printer-model-select')) {
            refreshPrinterModelExclusiveOptions();
        }
    });

    bindRemoveButtons();
    refreshPrinterModelExclusiveOptions();
    syncAddButtonState();
});
</script>
<?= $this->endSection() ?>
