<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.nav_dashboard') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$roleLabels = [
    'admin' => lang('App.users_role_admin'),
    'operator' => lang('App.users_role_operator'),
    'warehouse' => lang('App.users_role_warehouse'),
];

$orderStatusStyles = [
    'pending' => ['class' => 'bg-secondary-lt text-secondary', 'label' => lang('App.orders_status_pending')],
    'processing' => ['class' => 'bg-info-lt text-info', 'label' => lang('App.orders_status_processing')],
    'completed' => ['class' => 'bg-success-lt text-success', 'label' => lang('App.orders_status_completed')],
    'cancelled' => ['class' => 'bg-danger-lt text-danger', 'label' => lang('App.orders_status_cancelled')],
];

$jobStatusStyles = [
    'pending' => ['class' => 'bg-secondary-lt text-secondary', 'label' => lang('App.dashboard_job_status_pending')],
    'assigned' => ['class' => 'bg-blue-lt text-blue', 'label' => lang('App.dashboard_job_status_assigned')],
    'printing' => ['class' => 'bg-success-lt text-success', 'label' => lang('App.dashboard_job_status_printing')],
    'failed' => ['class' => 'bg-danger-lt text-danger', 'label' => lang('App.dashboard_job_status_failed')],
];
?>

<div class="row g-3 mb-3 mb-lg-4">
    <div class="col-12 col-md-4">
        <div class="card dashboard-base-card dashboard-welcome-card h-100">
            <div class="card-header dashboard-card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="dashboard-card-header-icon"><i class="ti ti-dashboard"></i></span>
                    <h3 class="dashboard-card-header-title"><?= lang('App.nav_dashboard') ?></h3>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="dashboard-welcome-title mb-2"><?= lang('App.welcome_back', ['name' => $displayName ?: lang('App.users_user')]) ?>!</div>
                        <div class="text-secondary small"><?= lang('App.dashboard_hero_subtitle') ?></div>
                    </div>
                    <div class="d-none d-sm-flex text-primary opacity-75 flex-shrink-0">
                        <i class="ti ti-layout-dashboard fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card dashboard-base-card h-100">
            <div class="card-header dashboard-card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="dashboard-card-header-icon"><i class="ti ti-cube-plus"></i></span>
                    <h3 class="dashboard-card-header-title"><?= lang('App.dashboard_active_production_jobs_title') ?></h3>
                </div>
            </div>
            <div class="card-body">
                <?php $activeJobsTotal = (int) ($activeJobsTotal ?? 0); ?>
                <div class="dashboard-stat-row d-flex align-items-center justify-content-between mb-3">
                    <span class="text-secondary small"><?= lang('App.dashboard_active_production_jobs_stat') ?></span>
                    <div class="h2 mb-0"><?= $activeJobsTotal ?></div>
                </div>

                <?php if (! empty($activeJobs)): ?>
                    <div class="list-group list-group-flush list-group-hoverable">
                        <?php foreach ($activeJobs as $job): ?>
                            <?php
                            $status = strtolower(trim((string) ($job['status'] ?? 'pending')));
                            $style = $jobStatusStyles[$status] ?? $jobStatusStyles['pending'];
                            $jobId = (int) ($job['id'] ?? 0);
                            $productName = trim((string) ($job['product_name'] ?? ''));
                            $productDisplay = $productName !== '' ? $productName : lang('App.dashboard_job_value_unknown');
                            $printerLine = trim((string) ($job['printer_line'] ?? ''));
                            $printerDisplay = $printerLine !== '' ? $printerLine : lang('App.dashboard_job_value_unknown');
                            $statusLabel = (string) ($job['status_label'] ?? $style['label']);
                            $payloadJson = json_encode($job['modal_payload'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                            ?>
                            <div class="list-group-item px-0 dashboard-active-job-row">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0" style="min-width: 7.5rem;">
                                        <span class="fw-semibold text-nowrap">#<?= $jobId ?></span>
                                        <span class="badge <?= esc($style['class']) ?> text-truncate" style="max-width: 6.5rem;"><?= esc($statusLabel) ?></span>
                                    </div>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-semibold text-truncate"><?= esc($productDisplay) ?></div>
                                        <div class="text-secondary small text-truncate"><?= esc($printerDisplay) ?></div>
                                    </div>
                                    <button
                                        type="button"
                                        class="btn btn-ghost-secondary btn-icon rounded-circle dashboard-job-info-btn flex-shrink-0"
                                        aria-label="<?= esc(lang('App.dashboard_job_details_modal_title')) ?>"
                                        data-job-payload="<?= esc($payloadJson, 'attr') ?>"
                                    >
                                        <i class="ti ti-info-circle"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-secondary small"><?= lang('App.dashboard_no_active_jobs') ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div
            id="dashboard-orders-panel"
            class="card dashboard-base-card h-100"
            data-source-url="<?= esc(base_url('dashboard/orders/live')) ?>"
            data-empty-message="<?= esc(lang('App.dashboard_no_processing_orders')) ?>"
            data-label-processing="<?= esc(lang('App.orders_status_processing')) ?>"
            data-badge-class-processing="bg-info-lt text-info"
            data-order-id-prefix="<?= esc(lang('App.orders_id_prefix')) ?>"
        >
            <div class="card-header dashboard-card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="dashboard-card-header-icon"><i class="ti ti-shopping-cart"></i></span>
                    <h3 class="dashboard-card-header-title"><?= lang('App.dashboard_orders_title') ?></h3>
                </div>
            </div>
            <div class="card-body">
                <div class="dashboard-stat-row d-flex align-items-center justify-content-between mb-3">
                    <div class="text-secondary small">
                        <div><?= lang('App.dashboard_active_orders') ?></div>
                        <div class="mt-1 opacity-75"><?= lang('App.dashboard_orders_processing_hint') ?></div>
                    </div>
                    <div class="h2 mb-0" id="dashboard-orders-count"><?= (int) $totalOrders ?></div>
                </div>

                <div id="dashboard-orders-list" class="list-group list-group-flush list-group-hoverable <?= empty($processingOrders) ? 'd-none' : '' ?>">
                    <?php foreach ($processingOrders as $order): ?>
                        <?php
                        $status = strtolower(trim((string) ($order['status'] ?? '')));
                        $statusStyle = $orderStatusStyles[$status] ?? $orderStatusStyles['processing'];
                        $orderIdentifier = $order['external_order_id'] ?? null;
                        $orderLabel = $orderIdentifier ? '#' . $orderIdentifier : lang('App.orders_id_prefix') . ' #' . (int) ($order['id'] ?? 0);
                        $customerName = trim((string) ($order['customer_name'] ?? ''));
                        ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate"><?= esc($orderLabel) ?></div>
                                    <?php if ($customerName !== ''): ?>
                                        <div class="text-secondary small text-truncate"><?= esc($customerName) ?></div>
                                    <?php endif; ?>
                                </div>
                                <span class="badge <?= esc($statusStyle['class']) ?>"><?= esc($statusStyle['label']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="dashboard-orders-empty" class="text-secondary small <?= empty($processingOrders) ? '' : 'd-none' ?>"><?= lang('App.dashboard_no_processing_orders') ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-md-6">
        <div class="card dashboard-base-card h-100">
            <div class="card-header dashboard-card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="dashboard-card-header-icon"><i class="ti ti-users"></i></span>
                    <h3 class="dashboard-card-header-title"><?= lang('App.dashboard_users_title') ?></h3>
                </div>
            </div>
            <div class="card-body">
                <div class="dashboard-stat-row d-flex align-items-center justify-content-between mb-3">
                    <span class="text-secondary small"><?= lang('App.dashboard_coworkers') ?></span>
                    <div class="h2 mb-0"><?= (int) $totalUsers ?></div>
                </div>

                <div class="mb-3">
                    <?php if (! empty($roleDistribution)): ?>
                        <?php foreach ($roleDistribution as $role => $count): ?>
                            <span class="badge bg-secondary-lt me-1 mb-1"><?= esc($roleLabels[$role] ?? lang('App.dashboard_role_unknown')) ?>: <?= (int) $count ?></span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-secondary small"><?= lang('App.dashboard_no_active_data') ?></span>
                    <?php endif; ?>
                </div>

                <div class="list-group list-group-flush list-group-hoverable">
                    <?php if (! empty($users)): ?>
                        <?php foreach (array_slice($users, 0, 5) as $user): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate"><?= esc(trim((string) ($user['name'] ?? '')) ?: lang('App.users_user')) ?></div>
                                        <div class="text-secondary small text-truncate"><?= esc($user['email'] ?? '') ?></div>
                                    </div>
                                    <span class="badge bg-dark-lt text-secondary flex-shrink-0"><?= esc($roleLabels[$user['role'] ?? ''] ?? lang('App.dashboard_role_unknown')) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-secondary small"><?= lang('App.dashboard_no_active_data') ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="card dashboard-base-card h-100">
            <div class="card-header dashboard-card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="dashboard-card-header-icon"><i class="ti ti-printer"></i></span>
                    <h3 class="dashboard-card-header-title"><?= lang('App.dashboard_printers_label') ?></h3>
                </div>
            </div>
            <div class="card-body">
                <div class="dashboard-stat-row d-flex align-items-center justify-content-between mb-3">
                    <span class="text-secondary small"><?= lang('App.dashboard_printers_label') ?></span>
                    <div class="h2 mb-0" id="dashboard-printer-count"><?= (int) $totalPrinters ?></div>
                </div>

                <div id="dashboard-printers-root"
                     data-source-url="<?= esc(base_url('dashboard/printers/live')) ?>"
                     data-label-idle="<?= esc(lang('App.status_idle')) ?>"
                     data-label-printing="<?= esc(lang('App.status_printing')) ?>"
                     data-label-assigned="<?= esc(lang('App.status_assigned')) ?>"
                     data-label-error="<?= esc(lang('App.status_error')) ?>"
                     data-label-finished="Finished"
                     data-label-preparing="Preparing"
                     data-label-empty="EMPTY"
                     data-label-ams="<?= esc(lang('App.dashboard_ams_badge')) ?>"
                     data-label-ip="<?= esc(lang('App.dashboard_printer_ip')) ?>"
                     data-label-ip-unknown="<?= esc(lang('App.dashboard_printer_ip_unknown')) ?>"
                     data-label-unavailable="Printers unavailable"
                     data-label-loading="<?= esc(lang('App.system_status_connecting')) ?>">
                </div>
                <div id="dashboard-printers-loading" class="d-flex flex-column gap-2" aria-hidden="true">
                    <div class="printer-skeleton"></div>
                    <div class="printer-skeleton"></div>
                </div>
                <div id="dashboard-printers-error" class="alert alert-warning py-2 px-3 mb-0 d-none" role="alert"></div>
                <div id="dashboard-printers-empty" class="text-secondary small d-none"><?= lang('App.dashboard_no_active_data') ?></div>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="dashboardJobModal" tabindex="-1" aria-labelledby="dashboardJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content dashboard-job-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dashboardJobModalLabel"><?= esc(lang('App.dashboard_job_details_modal_title')) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-secondary"><?= esc(lang('App.dashboard_job_field_job_id')) ?></dt>
                    <dd class="col-sm-8 mb-2" id="dashboardJobModalJobId"></dd>
                    <dt class="col-sm-4 text-secondary"><?= esc(lang('App.dashboard_job_field_order')) ?></dt>
                    <dd class="col-sm-8 mb-2" id="dashboardJobModalOrder"></dd>
                    <dt class="col-sm-4 text-secondary"><?= esc(lang('App.dashboard_job_field_product')) ?></dt>
                    <dd class="col-sm-8 mb-2" id="dashboardJobModalProduct"></dd>
                    <dt class="col-sm-4 text-secondary"><?= esc(lang('App.dashboard_job_field_printer')) ?></dt>
                    <dd class="col-sm-8 mb-2" id="dashboardJobModalPrinter"></dd>
                    <dt class="col-sm-4 text-secondary"><?= esc(lang('App.dashboard_job_field_estimated')) ?></dt>
                    <dd class="col-sm-8 mb-2" id="dashboardJobModalEstimated"></dd>
                    <dt class="col-sm-4 text-secondary"><?= esc(lang('App.dashboard_job_field_status')) ?></dt>
                    <dd class="col-sm-8 mb-0" id="dashboardJobModalStatus"></dd>
                </dl>
                <a href="<?= base_url('jobs') ?>" class="btn btn-primary w-100 mt-3"><?= esc(lang('App.dashboard_job_go_to_jobs')) ?></a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    window.addEventListener('load', function () {
        var modalEl = document.getElementById('dashboardJobModal');
        if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            return;
        }

        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        var fields = {
            jobId: document.getElementById('dashboardJobModalJobId'),
            order: document.getElementById('dashboardJobModalOrder'),
            product: document.getElementById('dashboardJobModalProduct'),
            printer: document.getElementById('dashboardJobModalPrinter'),
            estimated: document.getElementById('dashboardJobModalEstimated'),
            status: document.getElementById('dashboardJobModalStatus')
        };

        document.querySelectorAll('.dashboard-job-info-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var raw = btn.getAttribute('data-job-payload');
                if (!raw) {
                    return;
                }

                var data;
                try {
                    data = JSON.parse(raw);
                } catch (e) {
                    return;
                }

                if (fields.jobId) {
                    fields.jobId.textContent = data.jobId != null ? String(data.jobId) : '';
                }
                if (fields.order) {
                    fields.order.textContent = data.order != null ? String(data.order) : '';
                }
                if (fields.product) {
                    fields.product.textContent = data.product != null ? String(data.product) : '';
                }
                if (fields.printer) {
                    fields.printer.textContent = data.printer != null ? String(data.printer) : '';
                }
                if (fields.estimated) {
                    fields.estimated.textContent = data.estimated != null ? String(data.estimated) : '';
                }
                if (fields.status) {
                    fields.status.textContent = data.status != null ? String(data.status) : '';
                }

                modal.show();
            });
        });
    });
})();

(function () {
    var root = document.getElementById('dashboard-printers-root');
    if (!root) {
        return;
    }

    var countEl = document.getElementById('dashboard-printer-count');
    var loadingEl = document.getElementById('dashboard-printers-loading');
    var errorEl = document.getElementById('dashboard-printers-error');
    var emptyEl = document.getElementById('dashboard-printers-empty');

    var labels = {
        idle: root.dataset.labelIdle || 'Idle',
        printing: root.dataset.labelPrinting || 'Printing',
        assigned: root.dataset.labelAssigned || 'Assigned',
        error: root.dataset.labelError || 'Error',
        finished: root.dataset.labelFinished || 'Finished',
        preparing: root.dataset.labelPreparing || 'Preparing',
        paused: 'Paused',
        unknown: 'Unknown',
        empty: root.dataset.labelEmpty || 'EMPTY',
        ams: root.dataset.labelAms || 'AMS',
        ip: root.dataset.labelIp || 'IP:',
        ipUnknown: root.dataset.labelIpUnknown || '\u2014',
        unavailable: root.dataset.labelUnavailable || 'Printers unavailable',
        loading: root.dataset.labelLoading || 'Loading'
    };

    var statusMap = {
        IDLE: { badgeClass: 'bg-secondary-lt text-secondary', statusLabel: labels.idle },
        RUNNING: { badgeClass: 'bg-success-lt text-success', statusLabel: labels.printing },
        PREPARE: { badgeClass: 'bg-warning-lt text-warning', statusLabel: labels.preparing },
        FAILED: { badgeClass: 'bg-danger-lt text-danger', statusLabel: labels.error },
        FINISH: { badgeClass: 'bg-blue-lt text-blue', statusLabel: labels.finished },
        PAUSE: { badgeClass: 'bg-warning-lt text-warning', statusLabel: labels.paused }
    };

    function resolveStatus(statusValue) {
        var normalized = String(statusValue || '').trim().toUpperCase();
        if (normalized && statusMap[normalized]) {
            return statusMap[normalized];
        }

        return {
            badgeClass: 'bg-secondary-lt text-secondary',
            statusLabel: normalized || labels.unknown
        };
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function clampProgress(value) {
        var number = Number(value);
        if (!Number.isFinite(number)) {
            return 0;
        }

        if (number < 0) {
            return 0;
        }

        if (number > 100) {
            return 100;
        }

        return Math.round(number);
    }

    function normalizeHexColor(value) {
        var raw = String(value || '').trim();
        if (!raw) {
            return '#6b7280';
        }

        if (raw.charAt(0) !== '#') {
            raw = '#' + raw;
        }

        return raw;
    }

    function getTextColor(hex) {
        var safeHex = normalizeHexColor(hex);
        if (safeHex.length !== 7) {
            return '#FFFFFF';
        }

        var r = parseInt(safeHex.substr(1, 2), 16);
        var g = parseInt(safeHex.substr(3, 2), 16);
        var b = parseInt(safeHex.substr(5, 2), 16);

        if (!Number.isFinite(r) || !Number.isFinite(g) || !Number.isFinite(b)) {
            return '#FFFFFF';
        }

        var brightness = (r * 299 + g * 587 + b * 114) / 1000;

        return brightness > 150 ? '#000000' : '#FFFFFF';
    }

    function materialBadge(material) {
        var type = escapeHtml(material.type || labels.empty);
        var color = normalizeHexColor(material.color);
        var textColor = getTextColor(color);

        return '<span class="printer-filament-badge border" style="background-color: ' + escapeHtml(color) + '; color: ' + escapeHtml(textColor) + ';">'
            + type
            + '</span>';
    }

    function emptyMaterialBadge() {
        return '<span class="printer-filament-badge border text-secondary bg-transparent">' + escapeHtml(labels.empty) + '</span>';
    }

    function isOfflineStatus(statusValue) {
        return String(statusValue || '').trim().toLowerCase() === 'offline';
    }

    function renderMaterialsSection(printer) {
        if (isOfflineStatus(printer.status)) {
            return '';
        }

        var wrapOpen = '<div class="printer-card-materials d-flex flex-wrap gap-1 align-items-center">';
        var wrapClose = '</div>';

        if (Array.isArray(printer.materials) && printer.materials.length > 0) {
            return wrapOpen + printer.materials.map(materialBadge).join(' ') + wrapClose;
        }

        return wrapOpen + emptyMaterialBadge() + wrapClose;
    }

    var PrinterCardComponent = {
        render: function (printer) {
            var state = resolveStatus(printer.status);
            var normalizedStatus = String(printer.status || '').trim().toUpperCase();
            var isBusyActivity = normalizedStatus === 'RUNNING' || printer.is_busy === true;
            var ipRaw = String(printer.ip || printer.ip_address || '').trim();
            var ipDisplay = ipRaw !== '' ? escapeHtml(ipRaw) : escapeHtml(labels.ipUnknown);

            var materialsBlock = renderMaterialsSection(printer);

            var progress = clampProgress(printer.progress);
            var progressHtml = '';
            if (printer.is_busy === true) {
                progressHtml = ''
                    + '<div class="mt-2">'
                    + '  <div class="d-flex justify-content-between small text-secondary mb-1">'
                    + '    <span>' + escapeHtml(labels.printing) + '</span>'
                    + '    <span>' + progress + '%</span>'
                    + '  </div>'
                    + '  <div class="printer-progress-track">'
                    + '    <div class="printer-progress-fill" style="width: ' + progress + '%;"></div>'
                    + '  </div>'
                    + '</div>';
            }

            var amsBadge = printer.has_ams ? '<span class="badge bg-blue-lt text-blue">' + escapeHtml(labels.ams) + '</span>' : '';
            var activityBadge = isBusyActivity
                ? '<span class="badge bg-blue-lt text-blue">' + escapeHtml(labels.assigned) + '</span>'
                : '';

            return ''
                + '<div class="printer-card-item mb-2">'
                + '  <div class="d-flex justify-content-between align-items-start gap-2">'
                + '    <div class="min-w-0">'
                + '      <div class="fw-semibold text-truncate">' + escapeHtml(printer.display_name || printer.serial || '') + '</div>'
                + '      <div class="small text-secondary text-truncate">' + escapeHtml(labels.ip) + ' ' + ipDisplay + '</div>'
                + '    </div>'
                + '    <div class="d-flex align-items-center gap-1 flex-shrink-0">'
                +          amsBadge
                + '      <span class="badge ' + state.badgeClass + '">' + escapeHtml(state.statusLabel) + '</span>'
                +        activityBadge
                + '    </div>'
                + '  </div>'
                + '  ' + materialsBlock
                +      progressHtml
                + '</div>';
        }
    };

    function setLoading(loading) {
        if (loadingEl) {
            loadingEl.classList.toggle('d-none', !loading);
        }
    }

    function setError(message) {
        if (!errorEl) {
            return;
        }

        if (message) {
            errorEl.textContent = message;
            errorEl.classList.remove('d-none');
        } else {
            errorEl.textContent = '';
            errorEl.classList.add('d-none');
        }
    }

    function setEmpty(visible) {
        if (emptyEl) {
            emptyEl.classList.toggle('d-none', !visible);
        }
    }

    function renderList(printers) {
        var list = Array.isArray(printers) ? printers : [];
        if (countEl) {
            countEl.textContent = String(list.length);
        }

        if (list.length === 0) {
            root.innerHTML = '';
            setEmpty(true);
            return;
        }

        setEmpty(false);
        root.innerHTML = list.map(function (printer) {
            return PrinterCardComponent.render(printer);
        }).join('');
    }

    async function fetchPrinters() {
        var response;

        try {
            response = await fetch(root.dataset.sourceUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
        } catch (error) {
            throw new Error(labels.unavailable);
        }

        if (!response.ok) {
            throw new Error(labels.unavailable);
        }

        var payload = await response.json();
        if (!payload || payload.ok !== true || !Array.isArray(payload.data)) {
            throw new Error(payload && payload.message ? payload.message : labels.unavailable);
        }

        return payload.data;
    }

    async function refreshPrinters(isInitial) {
        if (isInitial) {
            setLoading(true);
        }

        try {
            var printers = await fetchPrinters();
            setError('');
            renderList(printers);
        } catch (error) {
            root.innerHTML = '';
            setEmpty(false);
            setError((error && error.message) ? error.message : labels.unavailable);
            if (countEl) {
                countEl.textContent = '0';
            }
        } finally {
            if (isInitial) {
                setLoading(false);
            }
        }
    }

    refreshPrinters(true);
    window.setInterval(function () {
        refreshPrinters(false);
    }, 2000);
})();

(function () {
    var panel = document.getElementById('dashboard-orders-panel');
    if (!panel || !panel.dataset.sourceUrl) {
        return;
    }

    var countEl = document.getElementById('dashboard-orders-count');
    var listEl = document.getElementById('dashboard-orders-list');
    var emptyEl = document.getElementById('dashboard-orders-empty');

    var emptyMessage = panel.dataset.emptyMessage || '';
    var labelProcessing = panel.dataset.labelProcessing || 'Processing';
    var badgeClassProcessing = panel.dataset.badgeClassProcessing || 'bg-info-lt text-info';
    var orderIdPrefix = panel.dataset.orderIdPrefix || 'ID';

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function orderLabel(order) {
        var ext = order.external_order_id;
        if (ext !== undefined && ext !== null && String(ext).trim() !== '') {
            return '#' + escapeHtml(String(ext).trim());
        }
        return escapeHtml(orderIdPrefix) + ' #' + String(parseInt(order.id, 10) || 0);
    }

    function renderOrderRow(order) {
        var customer = String(order.customer_name || '').trim();
        var customerLine = customer !== ''
            ? '<div class="text-secondary small text-truncate">' + escapeHtml(customer) + '</div>'
            : '';

        return ''
            + '<div class="list-group-item px-0">'
            + '  <div class="d-flex align-items-center justify-content-between gap-3">'
            + '    <div class="min-w-0">'
            + '      <div class="fw-semibold text-truncate">' + orderLabel(order) + '</div>'
            +        customerLine
            + '    </div>'
            + '    <span class="badge ' + badgeClassProcessing + '">' + escapeHtml(labelProcessing) + '</span>'
            + '  </div>'
            + '</div>';
    }

    function applyOrders(payload) {
        if (!payload || payload.ok !== true) {
            return;
        }

        var activeCount = parseInt(payload.active_orders_count, 10);
        if (!Number.isFinite(activeCount)) {
            activeCount = 0;
        }
        if (countEl) {
            countEl.textContent = String(activeCount);
        }

        var rows = Array.isArray(payload.processing_orders) ? payload.processing_orders : [];
        var onlyProcessing = rows.filter(function (o) {
            return String(o.status || '').trim().toLowerCase() === 'processing';
        });

        if (!listEl || !emptyEl) {
            return;
        }

        if (onlyProcessing.length === 0) {
            listEl.classList.add('d-none');
            listEl.innerHTML = '';
            emptyEl.textContent = emptyMessage;
            emptyEl.classList.remove('d-none');
            return;
        }

        emptyEl.classList.add('d-none');
        listEl.classList.remove('d-none');
        listEl.innerHTML = onlyProcessing.map(renderOrderRow).join('');
    }

    async function refreshOrders() {
        try {
            var response = await fetch(panel.dataset.sourceUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!response.ok) {
                return;
            }
            var payload = await response.json();
            applyOrders(payload);
        } catch (e) {
            /* keep last good state on transient errors */
        }
    }

    refreshOrders();
    window.setInterval(refreshOrders, 3000);
})();
</script>
<?= $this->endSection() ?>
