<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.printer_edit') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('printers/update/' . $printer['id']) ?>">
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title"><?= lang('App.card_basic_data') ?></h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="name" name="name" class="form-control" placeholder=" " value="<?= esc(old('name', $printer['name'])) ?>" required>
                                <label for="name"><?= lang('App.printers_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="model"><?= lang('App.printer_model') ?></label>
                            <select id="model" name="model" class="form-select" required>
                                <?php $selectedModel = old('model', (string) ($printer['printer_model'] ?? '')); ?>
                                <?php foreach ($printerModelOptions as $modelValue => $modelLabel): ?>
                                    <option value="<?= esc($modelValue) ?>" <?= $selectedModel === $modelValue ? 'selected' : '' ?>><?= esc($modelLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="row g-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><?= lang('App.card_network_settings') ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="text" id="ip_address" name="ip_address" class="form-control" placeholder=" " value="<?= esc(old('ip_address', $printer['ip_address'])) ?>">
                                        <label for="ip_address"><?= lang('App.printer_ip_address') ?></label>
                                        <small class="form-text text-muted d-block mt-2"><?= lang('App.printer_help_ip_address') ?></small>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="network_serial"><?= lang('App.printer_network_serial') ?></label>
                                    <div class="input-group input-group-flat">
                                        <input type="password" id="network_serial" name="network_serial" class="form-control" placeholder=" " value="<?= esc(old('network_serial', $printer['network_serial'])) ?>">
                                        <span class="input-group-text">
                                            <a href="#" class="toggle-field-visibility link-secondary" data-target="network_serial" title="<?= esc(lang('App.login_show_password')) ?>" data-bs-toggle="tooltip" data-bs-placement="left">
                                                <i class="ti ti-eye toggle-field-icon"></i>
                                            </a>
                                        </span>
                                    </div>
                                    <small class="form-text text-muted d-block mt-2"><?= lang('App.printer_help_network_serial') ?></small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="access_code"><?= lang('App.printer_access_code') ?></label>
                                    <div class="input-group input-group-flat">
                                        <input type="password" id="access_code" name="access_code" class="form-control" placeholder=" " value="<?= esc(old('access_code', $printer['access_code'])) ?>">
                                        <span class="input-group-text">
                                            <a href="#" class="toggle-field-visibility link-secondary" data-target="access_code" title="<?= esc(lang('App.login_show_password')) ?>" data-bs-toggle="tooltip" data-bs-placement="left">
                                                <i class="ti ti-eye toggle-field-icon"></i>
                                            </a>
                                        </span>
                                    </div>
                                    <small class="form-text text-muted d-block mt-2"><?= lang('App.printer_help_access_code') ?></small>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="number" id="mqtt_port" name="mqtt_port" class="form-control" placeholder=" " value="<?= esc(old('mqtt_port', $printer['mqtt_port'] ?? 8883)) ?>">
                                        <label for="mqtt_port"><?= lang('App.printer_mqtt_port') ?></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex gap-2 justify-content-end">
                <a href="<?= base_url('printers') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.actions_update') ?></button>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-field-visibility').forEach(function (toggle) {
        toggle.addEventListener('click', function (event) {
            event.preventDefault();
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('.toggle-field-icon');

            if (!input || !icon) {
                return;
            }

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            icon.classList.toggle('ti-eye', !isPassword);
            icon.classList.toggle('ti-eye-off', isPassword);
            this.setAttribute('title', isPassword
                ? '<?= esc(lang('App.login_hide_password'), 'js') ?>'
                : '<?= esc(lang('App.login_show_password'), 'js') ?>');
        });
    });

    // Tooltip-ok inicializálása
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
    }
});
</script>
<?= $this->endSection() ?>