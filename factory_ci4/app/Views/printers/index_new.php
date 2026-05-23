<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.printers_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$printerStatusStyles = [
    'idle' => ['class' => 'bg-secondary-lt text-secondary', 'label' => lang('App.status_idle')],
    'assigned' => ['class' => 'bg-blue-lt text-blue', 'label' => lang('App.status_assigned')],
    'printing' => ['class' => 'bg-success-lt text-success', 'label' => lang('App.status_printing')],
    'offline' => ['class' => 'bg-dark-lt text-dark', 'label' => lang('App.status_offline')],
    'paused' => ['class' => 'bg-warning-lt text-warning', 'label' => lang('App.status_paused')],
    'error' => ['class' => 'bg-danger-lt text-danger', 'label' => lang('App.status_error')],
    'maintenance' => ['class' => 'bg-purple-lt text-purple', 'label' => lang('App.status_maintenance')],
];
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= lang('App.printers_list') ?></h3>
        <a href="<?= base_url('printers/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-plus me-1"></i><?= lang('App.printers_add_new') ?>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th><?= lang('App.printers_name') ?></th>
                    <th><?= lang('App.printer_model') ?></th>
                    <th><?= lang('App.printers_status') ?></th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($printers as $printer): ?>
                    <?php $statusKey = strtolower(trim((string) ($printer['live_status'] ?? 'offline'))); ?>
                    <?php $statusStyle = $printerStatusStyles[$statusKey] ?? $printerStatusStyles['idle']; ?>
                    <?php $effectiveSerial = trim((string) ($printer['effective_serial'] ?? ($printer['serial'] ?? ($printer['network_serial'] ?? '')))); ?>
                <tr>
                    <td><?= esc($printer['name']) ?></td>
                    <td class="text-secondary"><?= esc(normalize_printer_model($printer['model'] ?? '')) ?></td>
                    <td>
                        <span class="badge <?= esc($statusStyle['class']) ?>"><?= esc($statusStyle['label']) ?></span>
                    </td>
                    <td>
                        <div class="btn-list flex-nowrap">
                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm js-printer-details"
                                data-bs-toggle="modal"
                                data-bs-target="#printerStateModal"
                                data-printer-name="<?= esc($printer['name']) ?>"
                                data-serial="<?= esc($effectiveSerial) ?>"
                            >
                                <?= lang('App.printers_details') ?>
                            </button>
                            <a href="<?= base_url('printers/edit/' . $printer['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= lang('App.actions_edit') ?></a>
                            <button
                                type="button"
                                class="btn btn-outline-danger btn-sm js-delete-printer"
                                data-bs-toggle="modal"
                                data-bs-target="#deletePrinterModal"
                                data-delete-url="<?= esc(base_url('printers/delete/' . $printer['id'])) ?>"
                                data-printer-name="<?= esc($printer['name']) ?>"
                            >
                                <i class="ti ti-trash me-1"></i>Törlés
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal modal-blur fade" id="deletePrinterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-family: 'Poppins', sans-serif;">Nyomtató törlése</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Bezárás"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="delete-printer-message">Biztosan törölni szeretné a kiválasztott nyomtatót? Ez a művelet nem vonható vissza.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Mégse</button>
                <a href="#" id="delete-printer-link" class="btn btn-danger">Törlés</a>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="printerStateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document" style="max-width: 1080px;">
        <div class="modal-content border-0" style="background: linear-gradient(180deg, #192233 0%, #0f172a 100%); color: #e5e7eb; border-radius: 20px; overflow: hidden; box-shadow: 0 24px 80px rgba(0,0,0,.45);">
            <div class="modal-header border-0 px-4 px-lg-5 pt-4 pb-3" style="background: rgba(255,255,255,.02);">
                <div>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <h4 class="modal-title mb-0 fw-bold" id="printer-state-title" style="letter-spacing: -.02em;"><?= lang('App.printers_state_title') ?></h4>
                        <span id="printer-state-badge" class="badge rounded-pill px-3 py-2 bg-secondary text-white">-</span>
                    </div>
                    <div class="text-secondary small mt-1" id="printer-state-subtitle">-</div>
                </div>
                <button type="button" class="btn-close btn-close-white ms-3" data-bs-dismiss="modal" aria-label="<?= lang('App.actions_cancel') ?>"></button>
            </div>

            <div class="modal-body px-4 px-lg-5 pb-4">
                <div id="printer-state-alert" class="alert alert-danger d-none mb-4" role="alert"></div>

                <div id="printer-state-loading" class="d-flex align-items-center justify-content-center py-5 d-none">
                    <div class="text-center">
                        <div class="spinner-border text-info mb-3" role="status" aria-hidden="true"></div>
                        <div class="fw-semibold">Loading printer state...</div>
                    </div>
                </div>

                <div id="printer-state-content" class="d-none">
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-body p-4">
                                    <div class="text-secondary text-uppercase small fw-semibold mb-2">Status</div>
                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                        <div>
                                            <div class="fs-3 fw-bold lh-1" id="printer-state-status">-</div>
                                            <div class="text-secondary small mt-2" id="printer-state-gcode">-</div>
                                        </div>
                                        <i class="ti ti-activity fs-1 text-info opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-body p-4">
                                    <div class="text-secondary text-uppercase small fw-semibold mb-2">Progress</div>
                                    <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                                        <div class="fs-3 fw-bold lh-1"><span id="printer-state-progress">0</span><span class="fs-5 text-secondary">%</span></div>
                                        <i class="ti ti-progress fs-1 text-success opacity-75"></i>
                                    </div>
                                    <div class="progress progress-sm bg-body-secondary" style="height: 10px;">
                                        <div class="progress-bar bg-success" id="printer-state-progress-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                    <div class="small text-secondary mt-2" id="printer-state-remaining">-</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-body p-4">
                                    <div class="text-secondary text-uppercase small fw-semibold mb-2">Current job</div>
                                    <div class="fw-semibold fs-5 text-truncate" id="printer-state-job">-</div>
                                    <div class="small text-secondary mt-2" id="printer-state-layer">-</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-body p-4">
                                    <div class="text-secondary text-uppercase small fw-semibold mb-2">Connectivity</div>
                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                        <div>
                                            <div class="fw-bold fs-3 lh-1" id="printer-state-wifi">-</div>
                                            <div class="small text-secondary mt-2" id="printer-state-firmware">-</div>
                                        </div>
                                        <i class="ti ti-wifi fs-1 text-warning opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-6">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0">
                                    <div class="fw-bold fs-6">Temperatures</div>
                                </div>
                                <div class="card-body px-4 pb-4 pt-3">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="text-secondary small text-uppercase mb-1">Nozzle</div>
                                                <div class="d-flex align-items-baseline gap-2">
                                                    <div class="display-6 fw-bold mb-0" id="printer-state-nozzle">-</div>
                                                    <div class="text-secondary">°C</div>
                                                </div>
                                                <div class="small text-secondary mt-1" id="printer-state-nozzle-target">-</div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="text-secondary small text-uppercase mb-1">Bed</div>
                                                <div class="d-flex align-items-baseline gap-2">
                                                    <div class="display-6 fw-bold mb-0" id="printer-state-bed">-</div>
                                                    <div class="text-secondary">°C</div>
                                                </div>
                                                <div class="small text-secondary mt-1" id="printer-state-bed-target">-</div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="text-secondary small text-uppercase mb-1">Chamber</div>
                                                <div class="d-flex align-items-baseline gap-2">
                                                    <div class="display-6 fw-bold mb-0" id="printer-state-chamber">-</div>
                                                    <div class="text-secondary">°C</div>
                                                </div>
                                                <div class="small text-secondary mt-1">-</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0">
                                    <div class="fw-bold fs-6">Fans & Speeds</div>
                                </div>
                                <div class="card-body px-4 pb-4 pt-3">
                                    <div class="row g-3">
                                        <div class="col-6 col-xl-3">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="small text-secondary text-uppercase mb-1">Cooling</div>
                                                <div class="fs-3 fw-bold" id="printer-state-cooling-fan">-</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-xl-3">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="small text-secondary text-uppercase mb-1">Big fan 1</div>
                                                <div class="fs-3 fw-bold" id="printer-state-big-fan1">-</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-xl-3">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="small text-secondary text-uppercase mb-1">Big fan 2</div>
                                                <div class="fs-3 fw-bold" id="printer-state-big-fan2">-</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-xl-3">
                                            <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                                <div class="small text-secondary text-uppercase mb-1">Heatbreak</div>
                                                <div class="fs-3 fw-bold" id="printer-state-heatbreak-fan">-</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-5">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0">
                                    <div class="fw-bold fs-6">Printer State Details</div>
                                </div>
                                <div class="card-body px-4 pb-4 pt-3">
                                    <dl class="row mb-0 small g-2">
                                        <dt class="col-5 text-secondary">G-code state</dt><dd class="col-7 mb-0" id="printer-state-gcode-state">-</dd>
                                        <dt class="col-5 text-secondary">Print type</dt><dd class="col-7 mb-0" id="printer-state-print-type">-</dd>
                                        <dt class="col-5 text-secondary">Lifecycle</dt><dd class="col-7 mb-0" id="printer-state-lifecycle">-</dd>
                                        <dt class="col-5 text-secondary">Error</dt><dd class="col-7 mb-0 text-danger" id="printer-state-error">-</dd>
                                        <dt class="col-5 text-secondary">MC %</dt><dd class="col-7 mb-0" id="printer-state-mc-percent">-</dd>
                                        <dt class="col-5 text-secondary">Remaining</dt><dd class="col-7 mb-0" id="printer-state-mc-remaining">-</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-4">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0 d-flex align-items-center justify-content-between">
                                    <div class="fw-bold fs-6">Camera</div>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">Placeholder</span>
                                </div>
                                <div class="card-body px-4 pb-4 pt-3">
                                    <div class="ratio ratio-16x9 rounded-4 overflow-hidden border border-dashed border-secondary-subtle" style="background: radial-gradient(circle at top, rgba(56,189,248,.16), rgba(17,24,39,.95));">
                                        <div class="d-flex align-items-center justify-content-center text-center p-4">
                                            <div>
                                                <i class="ti ti-camera fs-1 text-secondary mb-2"></i>
                                                <div class="fw-semibold">Camera stream placeholder</div>
                                                <div class="small text-secondary mt-1">Stream URL can be connected later</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-3">
                            <div class="card h-100 border-0 shadow-sm bg-dark text-light rounded-4">
                                <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0">
                                    <div class="fw-bold fs-6">Connectivity</div>
                                </div>
                                <div class="card-body px-4 pb-4 pt-3">
                                    <div class="d-grid gap-3">
                                        <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10">
                                            <div class="small text-secondary text-uppercase mb-1">Wi-Fi signal</div>
                                            <div class="fs-3 fw-bold" id="printer-state-wifi-signal">-</div>
                                        </div>
                                        <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10">
                                            <div class="small text-secondary text-uppercase mb-1">Online</div>
                                            <div class="fs-4 fw-bold" id="printer-state-online">-</div>
                                        </div>
                                        <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10">
                                            <div class="small text-secondary text-uppercase mb-1">Firmware</div>
                                            <div class="fw-semibold" id="printer-state-firmware-status">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="printer-state-ams-section" class="card border-0 shadow-sm bg-dark text-light rounded-4 mb-4 d-none">
                        <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold fs-6">AMS Overview</div>
                                <div class="small text-secondary">Automatic Material System</div>
                            </div>
                            <span class="badge rounded-pill bg-info-subtle text-info">AMS</span>
                        </div>
                        <div class="card-body px-4 pb-4 pt-3">
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-4">
                                    <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                        <div class="small text-secondary text-uppercase mb-1">AMS status</div>
                                        <div class="fw-bold fs-5" id="printer-state-ams-status">-</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                        <div class="small text-secondary text-uppercase mb-1">Tray now</div>
                                        <div class="fw-bold fs-5" id="printer-state-ams-tray-now">-</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">
                                        <div class="small text-secondary text-uppercase mb-1">Tray target</div>
                                        <div class="fw-bold fs-5" id="printer-state-ams-tray-tar">-</div>
                                    </div>
                                </div>
                            </div>
                            <div id="printer-state-ams-slots" class="row g-3"></div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm bg-dark text-light rounded-4 mb-4">
                        <div class="card-header border-0 bg-transparent px-4 pt-4 pb-0 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold fs-6">Raw JSON</div>
                                <div class="small text-secondary">Collapsible debug data</div>
                            </div>
                            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#printerRawJsonCollapse" aria-expanded="false" aria-controls="printerRawJsonCollapse">
                                Toggle
                            </button>
                        </div>
                        <div class="collapse" id="printerRawJsonCollapse">
                            <div class="card-body px-4 pb-4 pt-3">
                                <pre id="printer-state-raw-json" class="mb-0 p-3 rounded-4 bg-body-tertiary text-light" style="max-height: 340px; overflow:auto; font-size: 12px; white-space: pre-wrap;">-</pre>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="small text-secondary" id="printer-state-updated-at">-</div>
                        <button type="button" class="btn btn-primary px-4" id="printer-action-refresh">
                            <i class="ti ti-refresh me-2"></i><?= lang('App.printer_action_refresh') ?>
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 px-lg-5 pb-4 pt-0 d-flex justify-content-between">
                <div class="small text-secondary">Printer state modal</div>
                <div class="btn-list">
                    <button type="button" class="btn btn-outline-warning btn-sm" id="printer-action-pause"><?= lang('App.printer_action_pause') ?></button>
                    <button type="button" class="btn btn-outline-success btn-sm" id="printer-action-resume"><?= lang('App.printer_action_resume') ?></button>
                    <button type="button" class="btn btn-outline-danger btn-sm" id="printer-action-stop"><?= lang('App.printer_action_stop') ?></button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const messageEl = document.getElementById('delete-printer-message');
    const deleteLink = document.getElementById('delete-printer-link');
    const detailsButtons = document.querySelectorAll('.js-printer-details');
    const stateTitle = document.getElementById('printer-state-title');
    const stateSubtitle = document.getElementById('printer-state-subtitle');
    const stateAlert = document.getElementById('printer-state-alert');
    const stateLoading = document.getElementById('printer-state-loading');
    const stateContent = document.getElementById('printer-state-content');
    const stateBadge = document.getElementById('printer-state-badge');
    const stateStatus = document.getElementById('printer-state-status');
    const stateGcode = document.getElementById('printer-state-gcode');
    const stateProgress = document.getElementById('printer-state-progress');
    const stateProgressBar = document.getElementById('printer-state-progress-bar');
    const stateRemaining = document.getElementById('printer-state-remaining');
    const stateJob = document.getElementById('printer-state-job');
    const stateLayer = document.getElementById('printer-state-layer');
    const stateWifi = document.getElementById('printer-state-wifi');
    const stateFirmware = document.getElementById('printer-state-firmware');
    const stateNozzle = document.getElementById('printer-state-nozzle');
    const stateNozzleTarget = document.getElementById('printer-state-nozzle-target');
    const stateBed = document.getElementById('printer-state-bed');
    const stateBedTarget = document.getElementById('printer-state-bed-target');
    const stateChamber = document.getElementById('printer-state-chamber');
    const stateCoolingFan = document.getElementById('printer-state-cooling-fan');
    const stateBigFan1 = document.getElementById('printer-state-big-fan1');
    const stateBigFan2 = document.getElementById('printer-state-big-fan2');
    const stateHeatbreakFan = document.getElementById('printer-state-heatbreak-fan');
    const stateWifiSignal = document.getElementById('printer-state-wifi-signal');
    const stateOnline = document.getElementById('printer-state-online');
    const stateFirmwareStatus = document.getElementById('printer-state-firmware-status');
    const stateGcodeState = document.getElementById('printer-state-gcode-state');
    const statePrintType = document.getElementById('printer-state-print-type');
    const stateLifecycle = document.getElementById('printer-state-lifecycle');
    const stateError = document.getElementById('printer-state-error');
    const stateMcPercent = document.getElementById('printer-state-mc-percent');
    const stateMcRemaining = document.getElementById('printer-state-mc-remaining');
    const stateAmsSection = document.getElementById('printer-state-ams-section');
    const stateAmsStatus = document.getElementById('printer-state-ams-status');
    const stateAmsTrayNow = document.getElementById('printer-state-ams-tray-now');
    const stateAmsTrayTar = document.getElementById('printer-state-ams-tray-tar');
    const stateAmsSlots = document.getElementById('printer-state-ams-slots');
    const stateRawJson = document.getElementById('printer-state-raw-json');
    const stateUpdatedAt = document.getElementById('printer-state-updated-at');
    const pauseBtn = document.getElementById('printer-action-pause');
    const resumeBtn = document.getElementById('printer-action-resume');
    const stopBtn = document.getElementById('printer-action-stop');
    const refreshBtn = document.getElementById('printer-action-refresh');

    const statusLabels = {
        idle: '<?= esc(lang('App.status_idle'), 'js') ?>',
        assigned: '<?= esc(lang('App.status_assigned'), 'js') ?>',
        printing: '<?= esc(lang('App.status_printing'), 'js') ?>',
        offline: '<?= esc(lang('App.status_offline'), 'js') ?>',
        paused: '<?= esc(lang('App.status_paused'), 'js') ?>',
        error: '<?= esc(lang('App.status_error'), 'js') ?>',
        maintenance: '<?= esc(lang('App.status_maintenance'), 'js') ?>'
    };

    const textLoading = '<?= esc(lang('App.printer_state_loading'), 'js') ?>';
    const textUnavailable = '<?= esc(lang('App.printer_state_unavailable'), 'js') ?>';
    const textActionFailed = '<?= esc(lang('App.printer_action_failed'), 'js') ?>';

    let currentSerial = '';
    let currentName = '';
    let currentData = null;

    function toText(value, fallback = '-') {
        if (value === null || value === undefined || value === '') {
            return fallback;
        }

        return String(value);
    }

    function toNumber(value, fallback = 0) {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : fallback;
    }

    function getNested(source, path, fallback = null) {
        if (!source) {
            return fallback;
        }

        const parts = path.split('.');
        let cursor = source;

        for (const part of parts) {
            if (cursor === null || cursor === undefined || typeof cursor !== 'object' || !(part in cursor)) {
                return fallback;
            }

            cursor = cursor[part];
        }

        return cursor === undefined ? fallback : cursor;
    }

    function colorFromHex(hex) {
        const value = String(hex || '').replace('#', '').trim();
        if (!value) {
            return '#6b7280';
        }

        if (value.length === 3) {
            return '#' + value.split('').map(function (char) { return char + char; }).join('');
        }

        return '#' + value.padStart(6, '0').slice(0, 6);
    }

    function normalizeList(value) {
        if (!value) {
            return [];
        }

        if (Array.isArray(value)) {
            return value;
        }

        if (typeof value === 'object') {
            return Object.values(value);
        }

        return [];
    }

    function statusKey(value) {
        return String(value || '').toLowerCase().trim();
    }

    function badgeClassForStatus(value) {
        const key = statusKey(value);
        if (key.includes('print')) {
            return 'bg-success text-white';
        }
        if (key.includes('error') || key.includes('fail')) {
            return 'bg-danger text-white';
        }
        if (key.includes('offline') || key.includes('disconn')) {
            return 'bg-dark text-white';
        }
        return 'bg-secondary text-white';
    }

    function statusTextClass(value) {
        const key = statusKey(value);
        if (key.includes('print')) {
            return 'text-success';
        }
        if (key.includes('error') || key.includes('fail')) {
            return 'text-danger';
        }
        if (key.includes('offline') || key.includes('disconn')) {
            return 'text-secondary';
        }
        return 'text-info';
    }

    function tempClass(current, target) {
        const currentValue = toNumber(current, 0);
        const targetValue = toNumber(target, 0);
        if (currentValue >= targetValue && targetValue > 0) {
            return 'text-danger';
        }
        if (currentValue > 0) {
            return 'text-warning';
        }
        return 'text-info';
    }

    function firmwareLabel(raw) {
        const status = getNested(raw, 'print.firmware.version', null) || getNested(raw, 'upgrade_state.status', null) || getNested(raw, 'firmware_state.status', null);
        return toText(status, '-');
    }

    function safeJsonPretty(value) {
        try {
            return JSON.stringify(value, null, 2);
        } catch (error) {
            return String(value);
        }
    }

    function setAlert(message) {
        if (!message) {
            stateAlert.classList.add('d-none');
            stateAlert.textContent = '';
            return;
        }

        stateAlert.classList.remove('d-none');
        stateAlert.textContent = message;
    }

    function mapStatusLabel(status) {
        const key = String(status || '').toLowerCase().trim();
        return statusLabels[key] || status || textUnavailable;
    }

    function setLoading() {
        stateLoading.classList.remove('d-none');
        stateContent.classList.add('d-none');
        stateStatus.textContent = textLoading;
        stateProgress.textContent = '-';
        stateNozzle.textContent = '-';
        stateBed.textContent = '-';
    }

    function renderState(data) {
        currentData = data || {};
        const raw = currentData.raw || {};
        const print = getNested(currentData, 'raw.print', {}) || getNested(currentData, 'print', {}) || {};

        const progress = toNumber(currentData.progress ?? getNested(print, 'mc_percent', 0), 0);
        const nozzleCurrent = currentData.nozzle ?? getNested(print, 'nozzle_temp', null) ?? getNested(print, 'nozzle_temp_cur', null);
        const nozzleTarget = getNested(print, 'nozzle_temp_target', null) ?? getNested(print, 'nozzle_target', null);
        const bedCurrent = currentData.bed ?? getNested(print, 'bed_temp', null) ?? getNested(print, 'bed_temp_cur', null);
        const bedTarget = getNested(print, 'bed_temp_target', null) ?? getNested(print, 'bed_target', null);
        const chamberTemp = getNested(print, 'chamber_temp', null);
        const wifiSignal = getNested(print, 'wifi_signal', null);
        const onlineValue = getNested(print, 'online', null);
        const firmwareState = getNested(print, 'upgrade_state.status', null) || getNested(raw, 'upgrade_state.status', null);
        const gcodeState = getNested(print, 'gcode_state', currentData.status || '-');
        const printType = getNested(print, 'print_type', null) || getNested(print, 'print_type_name', null);
        const lifecycle = getNested(print, 'lifecycle', null);
        const printError = getNested(print, 'print_error', null) || getNested(print, 'error', null);
        const mcPercent = getNested(print, 'mc_percent', progress);
        const mcRemainingTime = getNested(print, 'mc_remaining_time', null);
        const remainingTime = getNested(print, 'remaining_time', null) || mcRemainingTime;
        const currentJob = getNested(print, 'gcode_file', null) || getNested(print, 'job_name', null) || '-';
        const layerNum = getNested(print, 'layer_num', null);
        const totalLayerNum = getNested(print, 'total_layer_num', null);

        const ams = getNested(print, 'ams', null);
        const amsExistBits = getNested(ams, 'ams_exist_bits', '0');
        const amsTrayNow = getNested(ams, 'tray_now', null);
        const amsTrayTar = getNested(ams, 'tray_tar', null);
        const vtTray = normalizeList(getNested(print, 'vt_tray', null));

        const statusValue = currentData.status || gcodeState || 'offline';
        const statusBadgeClass = badgeClassForStatus(statusValue);
        const topStatusTextClass = statusTextClass(statusValue);
        const onlineLabel = onlineValue === null || onlineValue === undefined ? '-' : (String(onlineValue) === '1' || onlineValue === true ? 'Online' : 'Offline');

        stateLoading.classList.add('d-none');
        stateContent.classList.remove('d-none');

        stateSubtitle.textContent = currentSerial ? 'Serial: ' + currentSerial : '-';
        stateBadge.className = 'badge rounded-pill px-3 py-2 ' + statusBadgeClass;
        stateBadge.textContent = mapStatusLabel(statusValue);
        stateStatus.textContent = mapStatusLabel(statusValue);
        stateStatus.className = 'fs-3 fw-bold lh-1 mb-0 ' + topStatusTextClass;
        stateGcode.textContent = 'G-code: ' + toText(gcodeState, '-');

        stateProgress.textContent = progress;
        stateProgressBar.style.width = Math.max(0, Math.min(100, progress)) + '%';
        stateProgressBar.className = 'progress-bar ' + (progress >= 80 ? 'bg-success' : progress >= 40 ? 'bg-warning' : 'bg-info');
        stateRemaining.textContent = remainingTime !== null && remainingTime !== undefined ? 'Remaining time: ' + remainingTime : 'Remaining time: -';

        stateJob.textContent = toText(currentJob, '-');
        stateLayer.textContent = 'Layer ' + toText(layerNum, '-') + ' / ' + toText(totalLayerNum, '-');

        stateWifi.textContent = wifiSignal !== null && wifiSignal !== undefined ? wifiSignal + ' dBm' : '-';
        stateFirmware.textContent = 'Firmware: ' + firmwareLabel(print || raw);

        stateNozzle.textContent = toNumber(nozzleCurrent, 0);
        stateNozzle.className = 'display-6 fw-bold mb-0 ' + tempClass(nozzleCurrent, nozzleTarget);
        stateNozzleTarget.textContent = nozzleTarget !== null && nozzleTarget !== undefined ? 'Target: ' + nozzleTarget + ' °C' : 'Target: -';

        stateBed.textContent = toNumber(bedCurrent, 0);
        stateBed.className = 'display-6 fw-bold mb-0 ' + tempClass(bedCurrent, bedTarget);
        stateBedTarget.textContent = bedTarget !== null && bedTarget !== undefined ? 'Target: ' + bedTarget + ' °C' : 'Target: -';

        stateChamber.textContent = chamberTemp !== null && chamberTemp !== undefined ? chamberTemp : '-';

        stateCoolingFan.textContent = toText(getNested(print, 'cooling_fan_speed', '-')) + '%';
        stateBigFan1.textContent = toText(getNested(print, 'big_fan1_speed', '-')) + '%';
        stateBigFan2.textContent = toText(getNested(print, 'big_fan2_speed', '-')) + '%';
        stateHeatbreakFan.textContent = toText(getNested(print, 'heatbreak_fan_speed', '-')) + '%';

        stateWifiSignal.textContent = wifiSignal !== null && wifiSignal !== undefined ? wifiSignal + ' dBm' : '-';
        stateOnline.textContent = onlineLabel;
        stateOnline.className = 'fs-4 fw-bold ' + (onlineLabel === 'Online' ? 'text-success' : 'text-secondary');
        stateFirmwareStatus.textContent = toText(firmwareState, '-');

        stateGcodeState.textContent = toText(gcodeState, '-');
        statePrintType.textContent = toText(printType, '-');
        stateLifecycle.textContent = toText(lifecycle, '-');
        stateError.textContent = toText(printError, '-');
        stateMcPercent.textContent = toText(mcPercent, '-') + '%';
        stateMcRemaining.textContent = toText(mcRemainingTime, '-');

        if (String(amsExistBits) !== '0') {
            stateAmsSection.classList.remove('d-none');
            stateAmsStatus.textContent = toText(getNested(ams, 'status', null) || getNested(print, 'ams_status', null), '-');
            stateAmsTrayNow.textContent = toText(amsTrayNow, '-');
            stateAmsTrayTar.textContent = toText(amsTrayTar, '-');

            if (vtTray.length > 0) {
                stateAmsSlots.innerHTML = vtTray.map(function (slot, index) {
                    const color = colorFromHex(slot.color || slot.hex || slot.filament_color || '#6b7280');
                    const slotName = toText(slot.slot || slot.tray || slot.name || ('Slot ' + (index + 1)), 'Slot ' + (index + 1));
                    const filamentType = toText(slot.type || slot.filament_type || slot.material || '-', '-');
                    const remain = toText(slot.remain ?? slot.remaining ?? '-', '-');
                    const nozzleRange = toText(slot.nozzle_temp_range || slot.nozzle_temp || '-', '-');
                    const bedRange = toText(slot.bed_temp || slot.bed_temp_range || '-', '-');

                    return '<div class="col-12 col-md-6 col-xl-4">' +
                        '<div class="p-3 rounded-4 bg-body-tertiary bg-opacity-10 h-100">' +
                            '<div class="d-flex align-items-center justify-content-between mb-3">' +
                                '<div class="d-flex align-items-center gap-2">' +
                                    '<span style="width:12px;height:12px;border-radius:999px;display:inline-block;background:' + color + ';"></span>' +
                                    '<div class="fw-semibold">' + slotName + '</div>' +
                                '</div>' +
                                '<span class="badge rounded-pill bg-secondary-subtle text-secondary">' + remain + '%</span>' +
                            '</div>' +
                            '<div class="small text-secondary text-uppercase">' + filamentType + '</div>' +
                            '<div class="small mt-2">Nozzle: ' + nozzleRange + '</div>' +
                            '<div class="small">Bed: ' + bedRange + '</div>' +
                        '</div>' +
                    '</div>';
                }).join('');
            } else {
                stateAmsSlots.innerHTML = '<div class="col-12"><div class="alert alert-secondary mb-0">AMS slots data is not available.</div></div>';
            }
        } else {
            stateAmsSection.classList.add('d-none');
            stateAmsSlots.innerHTML = '';
        }

        stateRawJson.textContent = safeJsonPretty(currentData);
        stateUpdatedAt.textContent = 'Updated: ' + new Date().toLocaleString();
    }

    async function loadState(serial) {
        if (!serial) {
            setAlert(textUnavailable);
            return;
        }

        setAlert('');
        setLoading();

        const endpoint = '<?= base_url('printer/state') ?>/' + encodeURIComponent(serial);

        try {
            const response = await fetch(endpoint, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await response.json();
            renderState(data || {});

            if (!response.ok || data.error) {
                setAlert(data.error || textUnavailable);
            }
        } catch (error) {
            setAlert(textUnavailable);
            setLoading();
        }
    }

    document.querySelectorAll('.js-delete-printer').forEach(function (button) {
        button.addEventListener('click', function () {
            const name = button.getAttribute('data-printer-name') || '';
            const deleteUrl = button.getAttribute('data-delete-url') || '#';

            messageEl.textContent = 'Biztosan törölni szeretné a(z) ' + name + ' nyomtatót? Ez a művelet nem vonható vissza.';
            deleteLink.setAttribute('href', deleteUrl);
        });
    });

    detailsButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            currentSerial = button.dataset.serial || button.getAttribute('data-serial') || button.getAttribute('data-printer-serial') || '';
            currentName = button.getAttribute('data-printer-name') || '';
            stateTitle.textContent = '<?= esc(lang('App.printers_state_title'), 'js') ?>: ' + currentName;
            stateSubtitle.textContent = currentSerial ? 'Serial: ' + currentSerial : '-';
            setAlert('');
            loadState(currentSerial);
        });
    });

    refreshBtn.addEventListener('click', function () {
        loadState(currentSerial);
    });
});
</script>
<?= $this->endSection() ?>
