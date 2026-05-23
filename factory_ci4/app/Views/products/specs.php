<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.specs_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('production-specs/store') ?>" enctype="multipart/form-data">
    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.specs_form_title') ?></h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <input type="hidden" name="spec_id" value="<?= isset($editSpec['id']) ? (int) $editSpec['id'] : '' ?>">
                <div class="col-md-4">
                    <label class="form-label" for="product_id"><?= lang('App.specs_product') ?></label>
                    <select class="form-select" id="product_id" name="product_id" required>
                        <option value=""><?= lang('App.specs_select_product') ?></option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int) $product['id'] ?>" <?= isset($editSpec['product_id']) && (int) $editSpec['product_id'] === (int) $product['id'] ? 'selected' : '' ?>>
                                <?= esc((string) ($product['name'] ?? '-')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status"><?= lang('App.specs_status') ?></label>
                    <select class="form-select" id="status" name="status" required>
                        <?php $currentStatus = isset($editSpec['status']) ? (string) $editSpec['status'] : 'INCOMPLETE'; ?>
                        <option value="INCOMPLETE" <?= $currentStatus === 'INCOMPLETE' ? 'selected' : '' ?>><?= lang('App.status_incomplete') ?></option>
                        <option value="READY" <?= $currentStatus === 'READY' ? 'selected' : '' ?>><?= lang('App.status_ready') ?></option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="printer_class"><?= lang('App.specs_printer_class') ?></label>
                    <select class="form-select" id="printer_class" name="printer_class" required>
                        <?php $printerClass = isset($editSpec['printer_class']) ? (string) $editSpec['printer_class'] : 'ANY'; ?>
                        <option value="ANY" <?= $printerClass === 'ANY' ? 'selected' : '' ?>><?= lang('App.printer_class_any') ?></option>
                        <option value="A1_OK" <?= $printerClass === 'A1_OK' ? 'selected' : '' ?>><?= lang('App.printer_class_a1_ok') ?></option>
                        <option value="P1S_ONLY" <?= $printerClass === 'P1S_ONLY' ? 'selected' : '' ?>><?= lang('App.printer_class_p1s_only') ?></option>
                        <option value="AMS_REQUIRED" <?= $printerClass === 'AMS_REQUIRED' ? 'selected' : '' ?>><?= lang('App.printer_class_ams_required') ?></option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="bbox_x_mm"><?= lang('App.specs_dimensions') ?> X</label>
                    <input type="number" class="form-control" id="bbox_x_mm" name="bbox_x_mm" value="<?= isset($editSpec['bbox_x_mm']) ? (int) $editSpec['bbox_x_mm'] : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="bbox_y_mm"><?= lang('App.specs_dimensions') ?> Y</label>
                    <input type="number" class="form-control" id="bbox_y_mm" name="bbox_y_mm" value="<?= isset($editSpec['bbox_y_mm']) ? (int) $editSpec['bbox_y_mm'] : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="bbox_z_mm"><?= lang('App.specs_dimensions') ?> Z</label>
                    <input type="number" class="form-control" id="bbox_z_mm" name="bbox_z_mm" value="<?= isset($editSpec['bbox_z_mm']) ? (int) $editSpec['bbox_z_mm'] : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="material_type"><?= lang('App.specs_material_type') ?></label>
                    <input type="text" class="form-control" id="material_type" name="material_type" value="<?= isset($editSpec['material_type']) ? esc((string) $editSpec['material_type']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="color"><?= lang('App.specs_color') ?></label>
                    <input type="text" class="form-control" id="color" name="color" value="<?= isset($editSpec['color']) ? esc((string) $editSpec['color']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="filament_required_g"><?= lang('App.specs_filament_required') ?></label>
                    <input type="number" class="form-control" id="filament_required_g" name="filament_required_g" value="<?= isset($editSpec['filament_required_g']) ? (int) $editSpec['filament_required_g'] : '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="stl_url"><?= lang('App.specs_stl_url') ?></label>
                    <input type="url" class="form-control" id="stl_url" name="stl_url" value="<?= isset($editSpec['stl_url']) ? esc((string) $editSpec['stl_url']) : '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="gcode_url"><?= lang('App.specs_gcode_url') ?></label>
                    <input type="url" class="form-control" id="gcode_url" name="gcode_url" value="<?= isset($editSpec['gcode_url']) ? esc((string) $editSpec['gcode_url']) : '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="project_3mf_file"><?= lang('App.specs_3mf_file') ?></label>
                    <input type="file" class="form-control" id="project_3mf_file" name="project_3mf_file" accept=".3mf">
                    <small class="form-hint text-muted">
                        .3mf Bambu Studio projektfájl feltöltése (opcionális).
                        <?php if (! empty($editSpec['project_3mf_path'])): ?>
                            <br><?= lang('App.specs_3mf_existing_hint') ?>
                        <?php endif; ?>
                    </small>
                    <div id="project_3mf_parse_status" class="small mt-2 text-muted"><?= lang('App.specs_3mf_parsing_hint') ?></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="estimated_minutes"><?= lang('App.specs_estimated_minutes') ?></label>
                    <input type="number" class="form-control" id="estimated_minutes" name="estimated_minutes" value="<?= isset($editSpec['estimated_minutes']) ? (int) $editSpec['estimated_minutes'] : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="packing_time_minutes"><?= lang('App.specs_packing_minutes') ?></label>
                    <input type="number" class="form-control" id="packing_time_minutes" name="packing_time_minutes" value="<?= isset($editSpec['packing_time_minutes']) ? (int) $editSpec['packing_time_minutes'] : 0 ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="assembly_time_minutes"><?= lang('App.specs_assembly_minutes') ?></label>
                    <input type="number" class="form-control" id="assembly_time_minutes" name="assembly_time_minutes" value="<?= isset($editSpec['assembly_time_minutes']) ? (int) $editSpec['assembly_time_minutes'] : 0 ?>">
                </div>
                <div class="col-12 d-flex gap-4">
                    <label class="form-check form-switch">
                        <?php $requiresAms = isset($editSpec['requires_ams']) ? (bool) $editSpec['requires_ams'] : false; ?>
                        <input type="checkbox" class="form-check-input" name="requires_ams" value="1" <?= $requiresAms ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= lang('App.specs_requires_ams') ?></span>
                    </label>
                    <label class="form-check form-switch">
                        <?php $qcRequired = isset($editSpec['qc_required']) ? (bool) $editSpec['qc_required'] : true; ?>
                        <input type="checkbox" class="form-check-input" name="qc_required" value="1" <?= $qcRequired ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= lang('App.specs_qc_required') ?></span>
                    </label>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <div>
                <a href="<?= base_url('production-specs') ?>" class="btn btn-link px-0"><?= lang('App.actions_reset') ?></a>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('products') ?>" class="btn btn-outline-secondary btn-lg px-4 py-2"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary btn-lg px-4 py-2"><?= lang('App.actions_save') ?></button>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.specs_existing') ?></h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th><?= lang('App.specs_product') ?></th>
                    <th><?= lang('App.specs_status') ?></th>
                    <th><?= lang('App.specs_printer_class') ?></th>
                    <th><?= lang('App.specs_estimated_minutes') ?></th>
                    <th><?= lang('App.specs_3mf_present') ?></th>
                    <th><?= lang('App.actions_edit') ?></th>
                    <th><?= lang('App.actions_delete') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($specs)): ?>
                    <?php foreach ($specs as $spec): ?>
                        <tr>
                            <td>#<?= (int) ($spec['product_id'] ?? 0) ?></td>
                            <td><?= esc((string) ($spec['status'] ?? '-')) ?></td>
                            <td><?= esc((string) ($spec['printer_class'] ?? '-')) ?></td>
                            <td><?= esc((string) ($spec['estimated_minutes'] ?? '-')) ?></td>
                            <td>
                                <?php if (! empty($spec['project_3mf_path'])): ?>
                                    <a href="<?= base_url('production-specs/download/' . (int) ($spec['id'] ?? 0)) ?>" class="btn btn-sm btn-outline-primary">
                                        <?= lang('App.specs_3mf_download') ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= base_url('production-specs?id=' . (int) ($spec['id'] ?? 0)) ?>" class="btn btn-sm btn-outline-secondary">
                                    <?= lang('App.actions_edit') ?>
                                </a>
                            </td>
                            <td>
                                <form method="post" action="<?= base_url('production-specs/delete/' . (int) ($spec['id'] ?? 0)) ?>" onsubmit="return confirm('<?= lang('App.specs_delete_confirm') ?>');" class="d-inline">
                                    <?php if (function_exists('csrf_field')): ?>
                                        <?= csrf_field() ?>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <?= lang('App.actions_delete') ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4"><?= lang('App.specs_empty') ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var fileInput = document.getElementById('project_3mf_file');
    var statusEl = document.getElementById('project_3mf_parse_status');
    var endpoint = '<?= base_url('production-specs/parse-3mf') ?>';

    if (!fileInput || !statusEl) {
        return;
    }

    var fields = {
        estimated_minutes: document.getElementById('estimated_minutes'),
        filament_required_g: document.getElementById('filament_required_g'),
        material_type: document.getElementById('material_type')
    };

    function setStatus(message, kind) {
        statusEl.textContent = message;
        statusEl.className = 'small mt-2';

        if (kind === 'success') {
            statusEl.classList.add('text-success');
            return;
        }

        if (kind === 'warning') {
            statusEl.classList.add('text-warning');
            return;
        }

        if (kind === 'danger') {
            statusEl.classList.add('text-danger');
            return;
        }

        statusEl.classList.add('text-muted');
    }

    function setFieldValue(field, value) {
        if (!field || value === null || value === undefined || value === '') {
            return;
        }

        field.value = value;
    }

    fileInput.addEventListener('change', function () {
        var file = fileInput.files && fileInput.files.length > 0 ? fileInput.files[0] : null;

        if (!file) {
            setStatus('<?= lang('App.specs_3mf_parsing_hint') ?>', 'muted');
            return;
        }

        if (!/\.3mf$/i.test(file.name)) {
            setStatus('<?= lang('App.specs_3mf_invalid') ?>', 'danger');
            return;
        }

        var formData = new FormData();
        formData.append('project_3mf_file', file, file.name);

        setStatus('<?= lang('App.specs_3mf_parsing') ?>', 'muted');

        fetch(endpoint, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    return { response: response, payload: payload };
                });
            })
            .then(function (result) {
                if (!result.response.ok || !result.payload || result.payload.success !== true) {
                    setStatus((result.payload && result.payload.message) ? result.payload.message : '<?= lang('App.specs_3mf_parse_error') ?>', 'danger');
                    return;
                }

                var data = result.payload.data || {};
                setFieldValue(fields.estimated_minutes, data.estimated_minutes);
                setFieldValue(fields.filament_required_g, data.filament_required_g);
                setFieldValue(fields.material_type, data.material_type);

                setStatus(result.payload.message || '<?= lang('App.specs_3mf_parse_success') ?>', result.payload.status || 'success');
            })
            .catch(function () {
                setStatus('<?= lang('App.specs_3mf_parse_error') ?>', 'danger');
            });
    });
})();
</script>
<?= $this->endSection() ?>
