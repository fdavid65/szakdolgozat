<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.cameras_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$printerFilterOptions = [];
foreach ($cameras as $cameraItem) {
    $printerId = (int) ($cameraItem['printer_id'] ?? 0);
    $printerName = trim((string) ($cameraItem['printer_name'] ?? ''));
    if ($printerId > 0 && $printerName !== '') {
        $printerFilterOptions[$printerId] = $printerName;
    }
}
asort($printerFilterOptions, SORT_NATURAL | SORT_FLAG_CASE);

$formatCameraTechType = static function (array $cam): string {
    $raw = trim((string) ($cam['camera_type'] ?? $cam['type'] ?? ''));
    if ($raw === '') {
        return '-';
    }
    $norm = strtolower(str_replace(['-', ' '], '_', $raw));
    if (in_array($norm, ['built_in', 'builtin'], true)) {
        return esc(lang('App.cameras_type_built_in'));
    }
    if ($norm === 'external') {
        return esc(lang('App.cameras_type_external'));
    }

    return esc(ucfirst(str_replace('_', ' ', $raw)));
};
?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0" style="font-family: 'Poppins', sans-serif;"><?= lang('App.cameras_title') ?></h3>
        <?php if (in_array((string) session('role'), ['admin', 'operator'], true)): ?>
            <a href="<?= base_url('cameras/create') ?>" class="btn btn-primary btn-sm">
                <i class="ti ti-plus me-1"></i><?= lang('App.cameras_add_new') ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label" for="camera-type-filter">Camera Type</label>
                <select id="camera-type-filter" class="form-select">
                    <option value="all">All</option>
                    <option value="printer">Printer (Built-in)</option>
                    <option value="external">External</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="camera-status-filter">Status</label>
                <select id="camera-status-filter" class="form-select">
                    <option value="all">All</option>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="camera-printer-filter">Related Printer</label>
                <select id="camera-printer-filter" class="form-select">
                    <option value="all">All</option>
                    <?php foreach ($printerFilterOptions as $printerId => $printerName): ?>
                        <option value="<?= (int) $printerId ?>"><?= esc($printerName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="camera-filter-reset" class="btn btn-outline-secondary">Reset</button>
            </div>
        </div>
    </div>
</div>

<?php if (in_array((string) session('role'), ['admin', 'operator'], true)): ?>
    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title mb-0" style="font-family: 'Poppins', sans-serif;">Fleet Controls</h3>
        </div>
        <div class="card-body py-3">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <button type="button" class="btn btn-warning js-fleet-action" data-fleet-action="pause">
                    <span class="spinner-border spinner-border-sm me-1 d-none js-fleet-spinner" role="status" aria-hidden="true"></span>
                    <i class="ti ti-player-pause me-1 js-fleet-icon"></i>Pause All
                </button>
                <button type="button" class="btn btn-success js-fleet-action" data-fleet-action="resume">
                    <span class="spinner-border spinner-border-sm me-1 d-none js-fleet-spinner" role="status" aria-hidden="true"></span>
                    <i class="ti ti-player-play me-1 js-fleet-icon"></i>Resume All
                </button>
                <button type="button" class="btn btn-danger js-fleet-action" data-fleet-action="stop">
                    <span class="spinner-border spinner-border-sm me-1 d-none js-fleet-spinner" role="status" aria-hidden="true"></span>
                    <i class="ti ti-player-stop me-1 js-fleet-icon"></i>Stop All
                </button>
                <button type="button" class="btn btn-warning js-fleet-home-trigger">
                    <i class="ti ti-home me-1"></i>Home All
                </button>
                <button type="button" class="btn btn-info js-fleet-action" data-fleet-action="light" data-fleet-mode="on">
                    <span class="spinner-border spinner-border-sm me-1 d-none js-fleet-spinner" role="status" aria-hidden="true"></span>
                    <i class="ti ti-bulb me-1 js-fleet-icon"></i>Lights On
                </button>
                <button type="button" class="btn btn-secondary js-fleet-action" data-fleet-action="light" data-fleet-mode="off">
                    <span class="spinner-border spinner-border-sm me-1 d-none js-fleet-spinner" role="status" aria-hidden="true"></span>
                    <i class="ti ti-bulb-off me-1 js-fleet-icon"></i>Lights Off
                </button>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row row-cards">
    <?php if (! empty($cameras)): ?>
        <?php foreach ($cameras as $camera): ?>
            <div
                class="col-12 col-md-6 col-xl-4 js-camera-card"
                data-camera-type="<?= esc((string) ($camera['source_type'] ?? 'external')) ?>"
                data-camera-status="<?= ! empty($camera['is_online']) ? 'online' : 'offline' ?>"
                data-camera-key="<?= esc((string) ($camera['id'] ?? '')) ?>"
                data-printer-id="<?= (int) ($camera['printer_id'] ?? 0) ?>"
            >
                <div class="card h-100">
                    <div class="position-relative">
                        <div class="ratio ratio-16x9 bg-dark overflow-hidden">
                            <?php
                                $isMimeExternal = ($camera['source_type'] ?? '') === 'external';
                                $streamSrc = $isMimeExternal
                                    ? base_url('proxy/camera/external/' . rawurlencode((string) ($camera['id'] ?? '')))
                                    : trim((string) ($camera['stream_url'] ?? ''));

                                if ($streamSrc === '') {
                                    $streamSrc = 'https://placehold.co/1280x720/1f2937/94a3b8?text=Auto+Camera';
                                }
                            ?>
                            <img
                                src="<?= esc((string) $streamSrc) ?>"
                                class="card-img-top img-fluid object-fit-cover w-100 h-100"
                                alt="<?= esc((string) ($camera['name'] ?? $camera['camera_type'] ?? 'Camera')) ?>"
                                onerror="this.onerror=null;this.src='https://placehold.co/1280x720/1f2937/94a3b8?text=Kamera+Offline';"
                            >
                        </div>
                        <span class="badge position-absolute top-0 end-0 m-2 js-camera-status-badge <?= ! empty($camera['is_online']) ? 'bg-success-lt text-success' : 'bg-secondary-lt text-secondary' ?>" style="backdrop-filter: blur(4px); z-index: 2; border: 1px solid rgba(255,255,255,0.15);">
                            <span class="status-dot me-1 js-camera-status-dot <?= ! empty($camera['is_online']) ? 'bg-success' : 'bg-secondary' ?>" style="box-shadow: 0 0 0 2px rgba(0,0,0,0.35);"></span>
                            <span class="js-camera-status-text"><?= ! empty($camera['is_online']) ? lang('App.system_status_online') : lang('App.system_status_offline') ?></span>
                        </span>
                        <?php if (($camera['source_type'] ?? '') === 'printer'): ?>
                            <span class="badge bg-azure-lt text-azure position-absolute top-0 start-0 m-2">AUTO</span>
                        <?php endif; ?>
                    </div>

                    <div class="card-body">
                        <div class="subheader mb-1"><?= lang('App.cameras_live_view') ?></div>
                        <h3 class="card-title mb-1" style="font-family: 'Poppins', sans-serif;"><?= esc((string) ($camera['name'] ?? '-')) ?></h3>
                        <div class="text-secondary small">Type: <?= esc((string) (($camera['source_type'] ?? '') === 'printer' ? 'Printer' : 'External')) ?></div>
                        <div class="text-secondary small"><?= lang('App.cameras_type') ?>: <?= $formatCameraTechType($camera) ?></div>
                        <div class="text-secondary small mt-1"><?= lang('App.cameras_related_printer') ?>: <?= esc((string) ($camera['printer_name'] ?? '-')) ?></div>
                    </div>

                    <div class="card-footer">
                        <div class="row g-2">
                            <?php if (in_array((string) session('role'), ['admin', 'operator'], true)): ?>
                                <?php if (! empty($camera['can_edit'])): ?>
                                    <div class="col-6 d-grid">
                                        <a href="<?= base_url('cameras/edit/' . (int) $camera['id']) ?>" class="btn btn-outline-primary btn-sm w-100">
                                            <i class="ti ti-edit me-1"></i><?= lang('App.actions_edit') ?>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="col-6 d-grid">
                                        <button type="button" class="btn btn-outline-secondary btn-sm w-100" disabled>
                                            <i class="ti ti-lock me-1"></i>Auto
                                        </button>
                                    </div>
                                <?php endif; ?>

                                <?php if (! empty($camera['can_delete'])): ?>
                                    <div class="col-6 d-grid">
                                        <button
                                            type="button"
                                            class="btn btn-outline-danger btn-sm w-100 js-delete-camera"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteCameraModal"
                                            data-delete-url="<?= esc(base_url('cameras/delete/' . (int) $camera['id'])) ?>"
                                            data-printer-name="<?= esc((string) ($camera['name'] ?? '-')) ?>"
                                        >
                                            <i class="ti ti-trash me-1"></i><?= lang('App.actions_delete') ?>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="col-6 d-grid">
                                        <button type="button" class="btn btn-outline-secondary btn-sm w-100" disabled>
                                            <i class="ti ti-trash-off me-1"></i><?= lang('App.actions_delete') ?>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-2"><i class="ti ti-camera-off fs-1 text-secondary"></i></div>
                    <div class="h3 mb-1" style="font-family: 'Poppins', sans-serif;"><?= lang('App.cameras_empty_title') ?></div>
                    <div class="text-secondary"><?= lang('App.cameras_empty_subtitle') ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="modal modal-blur fade" id="deleteCameraModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.cameras_delete_modal_title') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Bezárás"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="delete-camera-message"><?= lang('App.cameras_delete_confirm') ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= lang('App.actions_cancel') ?></button>
                <a href="#" id="delete-camera-link" class="btn btn-danger"><?= lang('App.actions_delete') ?></a>
            </div>
        </div>
    </div>
</div>

<?php if (in_array((string) session('role'), ['admin', 'operator'], true)): ?>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
        <div id="fleet-toast" class="toast align-items-center border-0" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="fleet-toast-message"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="modal modal-blur fade" id="fleetHomeConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-family: 'Poppins', sans-serif;">Confirm Home All</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 text-danger">
                    This will send every printer to home position. If any object is on a printer bed, this can cause severe hardware damage.
                    Continue only if all beds are clear.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= lang('App.actions_cancel') ?></button>
                <button type="button" id="fleet-home-confirm-btn" class="btn btn-danger">Confirm Home All</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusApiUrl = '<?= esc(base_url('cameras/live-status'), 'js') ?>';
    const statusPollMs = 5000;
    const statusOnlineLabel = '<?= esc(lang('App.system_status_online'), 'js') ?>';
    const statusOfflineLabel = '<?= esc(lang('App.system_status_offline'), 'js') ?>';
    const messageEl = document.getElementById('delete-camera-message');
    const deleteLink = document.getElementById('delete-camera-link');
    const typeFilter = document.getElementById('camera-type-filter');
    const statusFilter = document.getElementById('camera-status-filter');
    const printerFilter = document.getElementById('camera-printer-filter');
    const resetFilterBtn = document.getElementById('camera-filter-reset');
    const cameraCards = document.querySelectorAll('.js-camera-card');
    let statusPollHandle = null;

    const fleetActionUrl = '<?= esc(base_url('fleet/action'), 'js') ?>';
    const fleetToastElement = document.getElementById('fleet-toast');
    const fleetToastMessage = document.getElementById('fleet-toast-message');
    const fleetToast = fleetToastElement && typeof bootstrap !== 'undefined' ? new bootstrap.Toast(fleetToastElement) : null;
    const fleetHomeModalElement = document.getElementById('fleetHomeConfirmModal');
    const fleetHomeModal = fleetHomeModalElement && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(fleetHomeModalElement) : null;
    const fleetHomeConfirmBtn = document.getElementById('fleet-home-confirm-btn');

    const showFleetToast = function (message, isSuccess) {
        if (!fleetToast || !fleetToastElement || !fleetToastMessage) {
            return;
        }
        fleetToastMessage.textContent = message;
        fleetToastElement.classList.remove('bg-success', 'bg-danger', 'text-white');
        fleetToastElement.classList.add(isSuccess ? 'bg-success' : 'bg-danger', 'text-white');
        fleetToast.show();
    };

    const runFleetAction = async function (button) {
        if (!button || button.disabled) {
            return;
        }

        const action = String(button.getAttribute('data-fleet-action') || '');
        const mode = String(button.getAttribute('data-fleet-mode') || '');
        const spinner = button.querySelector('.js-fleet-spinner');
        const icon = button.querySelector('.js-fleet-icon');

        const payload = { action: action };
        if (action === 'light' && mode !== '') {
            payload.mode = mode;
        }

        button.disabled = true;
        if (spinner) {
            spinner.classList.remove('d-none');
        }
        if (icon) {
            icon.classList.add('d-none');
        }

        try {
            const response = await fetch(fleetActionUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });

            let data = null;
            try {
                data = await response.json();
            } catch (ignore) {
                data = null;
            }

            if (!response.ok || (data && data.success === false)) {
                const errMsg = data && data.message ? String(data.message) : 'Fleet action failed.';
                showFleetToast(errMsg, false);
                return;
            }

            const count = data && (data.targetedPrinterCount !== undefined ? data.targetedPrinterCount : data.targeted_printer_count);
            const msg = data && data.message ? String(data.message) : 'Fleet command completed.';
            let line = msg;
            if (count !== undefined && count !== null && String(count) !== '') {
                line = msg + ' Targeted printers: ' + String(count) + '.';
            }
            showFleetToast(line, true);
        } catch (error) {
            showFleetToast(error instanceof Error ? error.message : 'Fleet action failed.', false);
        } finally {
            button.disabled = false;
            if (spinner) {
                spinner.classList.add('d-none');
            }
            if (icon) {
                icon.classList.remove('d-none');
            }
        }
    };

    document.querySelectorAll('.js-fleet-action').forEach(function (btn) {
        btn.addEventListener('click', function () {
            runFleetAction(btn);
        });
    });
    document.querySelectorAll('.js-fleet-home-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (fleetHomeModal) {
                fleetHomeModal.show();
            }
        });
    });
    if (fleetHomeConfirmBtn) {
        fleetHomeConfirmBtn.addEventListener('click', async function () {
            fleetHomeConfirmBtn.disabled = true;
            try {
                await runFleetAction({
                    disabled: false,
                    getAttribute: function (name) {
                        if (name === 'data-fleet-action') {
                            return 'home';
                        }

                        return '';
                    },
                    querySelector: function () { return null; }
                });
                if (fleetHomeModal) {
                    fleetHomeModal.hide();
                }
            } finally {
                fleetHomeConfirmBtn.disabled = false;
            }
        });
    }

    const applyCameraFilters = function () {
        const typeValue = typeFilter ? typeFilter.value : 'all';
        const statusValue = statusFilter ? statusFilter.value : 'all';
        const printerValue = printerFilter ? printerFilter.value : 'all';

        cameraCards.forEach(function (card) {
            const cardType = card.getAttribute('data-camera-type') || 'external';
            const cardStatus = card.getAttribute('data-camera-status') || 'offline';
            const cardPrinterId = card.getAttribute('data-printer-id') || '0';

            const typeMatch = typeValue === 'all' || cardType === typeValue;
            const statusMatch = statusValue === 'all' || cardStatus === statusValue;
            const printerMatch = printerValue === 'all' || cardPrinterId === printerValue;

            card.style.display = typeMatch && statusMatch && printerMatch ? '' : 'none';
        });
    };

    const updateCameraBadge = function (card, isOnline) {
        const badge = card.querySelector('.js-camera-status-badge');
        const dot = card.querySelector('.js-camera-status-dot');
        const text = card.querySelector('.js-camera-status-text');
        const nextStatus = isOnline ? 'online' : 'offline';

        card.setAttribute('data-camera-status', nextStatus);

        if (badge) {
            const addClass = isOnline ? 'bg-success-lt' : 'bg-secondary-lt';
            const removeClass = isOnline ? 'bg-secondary-lt' : 'bg-success-lt';
            const addTextClass = isOnline ? 'text-success' : 'text-secondary';
            const removeTextClass = isOnline ? 'text-secondary' : 'text-success';

            if (badge.classList.contains(removeClass)) {
                badge.classList.replace(removeClass, addClass);
            } else if (!badge.classList.contains(addClass)) {
                badge.classList.add(addClass);
            }

            if (badge.classList.contains(removeTextClass)) {
                badge.classList.replace(removeTextClass, addTextClass);
            } else if (!badge.classList.contains(addTextClass)) {
                badge.classList.add(addTextClass);
            }
        }

        if (dot) {
            const addDotClass = isOnline ? 'bg-success' : 'bg-secondary';
            const removeDotClass = isOnline ? 'bg-secondary' : 'bg-success';

            if (dot.classList.contains(removeDotClass)) {
                dot.classList.replace(removeDotClass, addDotClass);
            } else if (!dot.classList.contains(addDotClass)) {
                dot.classList.add(addDotClass);
            }
        }

        if (text) {
            text.textContent = isOnline ? statusOnlineLabel : statusOfflineLabel;
        }
    };

    const refreshCameraStatuses = async function () {
        try {
            const response = await fetch(statusApiUrl, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            const liveMap = payload && typeof payload === 'object' ? payload.data : null;
            if (!liveMap || typeof liveMap !== 'object') {
                return;
            }

            cameraCards.forEach(function (card) {
                const cameraKey = card.getAttribute('data-camera-key');
                if (!cameraKey || !Object.prototype.hasOwnProperty.call(liveMap, cameraKey)) {
                    return;
                }

                const liveItem = liveMap[cameraKey];
                const liveStatus = String(liveItem && liveItem.status ? liveItem.status : '');
                const isOnline = liveStatus.toLowerCase() !== 'offline';

                updateCameraBadge(card, isOnline);
            });

            applyCameraFilters();
        } catch (error) {
            // Keep last known UI state when polling fails.
        }
    };

    if (typeFilter) {
        typeFilter.addEventListener('change', applyCameraFilters);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', applyCameraFilters);
    }
    if (printerFilter) {
        printerFilter.addEventListener('change', applyCameraFilters);
    }
    if (resetFilterBtn) {
        resetFilterBtn.addEventListener('click', function () {
            if (typeFilter) {
                typeFilter.value = 'all';
            }
            if (statusFilter) {
                statusFilter.value = 'all';
            }
            if (printerFilter) {
                printerFilter.value = 'all';
            }
            applyCameraFilters();
        });
    }

    document.querySelectorAll('.js-delete-camera').forEach(function (button) {
        button.addEventListener('click', function () {
            const printerName = button.getAttribute('data-printer-name') || '';
            const deleteUrl = button.getAttribute('data-delete-url') || '#';

            messageEl.textContent = '<?= esc(lang('App.cameras_delete_modal_message_prefix'), 'js') ?> ' + printerName + '?';
            deleteLink.setAttribute('href', deleteUrl);
        });
    });

    applyCameraFilters();
    refreshCameraStatuses();
    statusPollHandle = window.setInterval(refreshCameraStatuses, statusPollMs);

    window.addEventListener('beforeunload', function () {
        if (statusPollHandle !== null) {
            window.clearInterval(statusPollHandle);
        }
    });
});
</script>
<?= $this->endSection() ?>
