<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= esc(lang('App.production_jobs_title')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="mb-5" id="printer-workload-board-shell">
    <h2 class="mb-2" style="font-family: 'Poppins', sans-serif; font-size: 1.35rem;"><?= esc(lang('App.production_workload_board_title')) ?></h2>
    <p class="text-secondary small mb-3 col-lg-10 mb-lg-3"><?= esc(lang('App.production_workload_board_subtitle')) ?></p>
    <div class="row g-3" id="printer-workload-cards" aria-live="polite"></div>
</div>

<script type="application/json" id="printer-workloads-initial"><?= json_encode($printer_workloads ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<script type="application/json" id="workload-i18n"><?= json_encode([
    'online' => lang('App.production_workload_online'),
    'offline' => lang('App.production_workload_offline'),
    'emptyQueue' => lang('App.production_workload_empty_queue'),
    'queueHeading' => lang('App.production_workload_queue_heading'),
    'apLabel' => lang('App.production_workload_ap_label'),
    'progressAndQueue' => lang('App.production_workload_progress_and_queue'),
    'decision' => lang('App.production_details'),
    'jobPrefix' => lang('App.production_job_id'),
    'minutesUnit' => lang('App.production_minutes'),
    'evalPrefix' => base_url('jobs/job/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<?php
$printersForFilter = $printers_for_filter ?? [];
$jobStatusFilterOptions = [
    '' => lang('App.production_jobs_filter_all_status'),
    'PENDING' => lang('App.production_status_pending'),
    'WAITING_FOR_RESOURCES' => lang('App.production_status_waiting_for_resources'),
    'ASSIGNED' => lang('App.production_status_assigned'),
    'PRINTING' => lang('App.production_status_printing'),
    'DONE' => lang('App.production_status_done'),
    'FAILED' => lang('App.production_status_failed'),
    'CANCELLED' => lang('App.production_status_cancelled'),
];
$jobsTableRows = $jobs_table_rows ?? [];
?>

<?php if (! empty($groups)): ?>
    <div class="card mb-3 order-group-card">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label" for="jobs-search-filter"><?= esc(lang('App.production_jobs_filter_search')) ?></label>
                    <input
                        type="text"
                        id="jobs-search-filter"
                        class="form-control"
                        placeholder="<?= esc(lang('App.production_jobs_filter_search_placeholder')) ?>"
                        autocomplete="off"
                    >
                </div>
                <div class="col-12 col-md-4 col-lg-2">
                    <label class="form-label" for="jobs-printer-filter"><?= esc(lang('App.production_jobs_filter_printer')) ?></label>
                    <select id="jobs-printer-filter" class="form-select">
                        <option value=""><?= esc(lang('App.production_jobs_filter_all_printers')) ?></option>
                        <?php foreach ($printersForFilter as $pf): ?>
                            <?php
                            $pfi = (int) ($pf['id'] ?? 0);
                            if ($pfi <= 0) {
                                continue;
                            }
                            ?>
                            <option value="<?= $pfi ?>"><?= esc((string) ($pf['name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label" for="jobs-status-filter"><?= esc(lang('App.production_jobs_filter_status')) ?></label>
                    <select id="jobs-status-filter" class="form-select">
                        <?php foreach ($jobStatusFilterOptions as $sv => $sl): ?>
                            <option value="<?= esc($sv, 'attr') ?>"><?= esc($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-auto">
                    <button type="button" id="jobs-filter-reset" class="btn btn-outline-secondary"><?= esc(lang('App.production_jobs_filter_reset')) ?></button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h2 class="mb-1" style="font-family: 'Poppins', sans-serif; font-size: 1.35rem;"><?= esc(lang('App.production_jobs_grouped_title')) ?></h2>
        <p class="text-secondary mb-0 small"><?= esc(lang('App.production_jobs_grouped_subtitle')) ?></p>
    </div>
    <form method="post" action="<?= esc(base_url('jobs/retry-assignment')) ?>" class="m-0">
        <button type="submit" class="btn btn-primary">
            <?= esc(lang('App.production_retry_unassigned')) ?>
        </button>
    </form>
</div>

<?php if (empty($groups)): ?>
    <div class="card order-group-card">
        <div class="card-body">
            <div class="alert alert-info mb-0" role="alert">
                <?= esc(lang('App.production_no_jobs')) ?>
            </div>
        </div>
    </div>
<?php else: ?>
    <div id="jobs-filter-empty" class="card order-group-card mb-3 d-none" role="status" aria-live="polite">
        <div class="card-body">
            <p class="text-secondary mb-0"><?= esc(lang('App.production_jobs_filter_no_results')) ?></p>
        </div>
    </div>
    <div class="card order-group-card" id="jobs-table-card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table mb-0">
                <thead>
                    <tr>
                        <th class="cursor-pointer jobs-sortable-header js-jobs-sort-header text-nowrap job-metrics" style="width: 1%;" data-sort-by="job_id"><?= esc(lang('App.production_job_id')) ?> <span class="js-jobs-sort-icon"></span></th>
                        <th class="cursor-pointer jobs-sortable-header js-jobs-sort-header job-id-label" style="min-width: 7rem;" data-sort-by="order_id"><?= esc(lang('App.orders_number')) ?> <span class="js-jobs-sort-icon"></span></th>
                        <th class="cursor-pointer jobs-sortable-header js-jobs-sort-header" style="min-width: 8rem;" data-sort-by="customer"><?= esc(lang('App.orders_customer')) ?> <span class="js-jobs-sort-icon"></span></th>
                        <th class="cursor-pointer jobs-sortable-header js-jobs-sort-header" style="min-width: 9rem;" data-sort-by="printer"><?= esc(lang('App.printers_title')) ?> <span class="js-jobs-sort-icon"></span></th>
                        <th class="cursor-pointer jobs-sortable-header js-jobs-sort-header text-end text-nowrap job-metrics" style="width: 1%;" data-sort-by="estimated_minutes"><?= esc(lang('App.production_estimated_minutes')) ?> <span class="js-jobs-sort-icon"></span></th>
                        <th class="cursor-pointer jobs-sortable-header js-jobs-sort-header" style="min-width: 7rem;" data-sort-by="status"><?= esc(lang('App.printers_status')) ?> <span class="js-jobs-sort-icon"></span></th>
                        <th class="text-end" style="min-width: 12rem;"><?= esc(lang('App.orders_actions')) ?></th>
                    </tr>
                </thead>
                <tbody id="jobs-table-body">
                    <?php foreach ($jobsTableRows as $job): ?>
                        <?php
                        $jid = (int) ($job['id'] ?? 0);
                        $pid = (int) ($job['printer_id'] ?? 0);
                        $orderIdRow = (int) ($job['_order_id'] ?? 0);
                        $orderDisplay = (string) ($job['_order_display'] ?? '');
                        $customerDisplay = (string) ($job['_customer_display'] ?? '');
                        $st = strtoupper(trim((string) ($job['status'] ?? '')));
                        $estMin = (int) ($job['estimated_minutes'] ?? 0);
                        $pname = trim((string) ($job['printer_name'] ?? ''));
                        $printerCell = $pname !== '' ? $pname : ($pid > 0 ? lang('App.production_printer_prefix') . ' ' . $pid : '');
                        $printerSort = strtolower($printerCell !== '' ? $printerCell : '');

                        $searchParts = array_filter([
                            (string) $jid,
                            '#' . $jid,
                            (string) $orderIdRow,
                            $orderIdRow > 0 ? '#' . $orderIdRow : '',
                            $orderDisplay,
                            $customerDisplay,
                            $pname,
                            $printerCell,
                        ], static fn ($v): bool => $v !== '' && $v !== null);
                        $searchIndex = strtolower(implode(' ', $searchParts));

                        $badgeClass = match ($st) {
                            'DONE' => 'bg-success-lt text-success',
                            'FAILED', 'CANCELLED' => 'bg-danger-lt text-danger',
                            'PRINTING' => 'bg-azure-lt text-azure',
                            'ASSIGNED' => 'bg-cyan-lt text-cyan',
                            'WAITING_FOR_RESOURCES' => 'bg-warning-lt text-warning',
                            default => 'bg-secondary-lt text-secondary',
                        };
                        ?>
                        <tr
                            class="js-job-row"
                            data-job-id="<?= $jid ?>"
                            data-order-id="<?= $orderIdRow ?>"
                            data-printer-id="<?= $pid ?>"
                            data-customer-sort="<?= esc(strtolower($customerDisplay), 'attr') ?>"
                            data-printer-sort="<?= esc($printerSort, 'attr') ?>"
                            data-status="<?= esc($st, 'attr') ?>"
                            data-estimated-minutes="<?= $estMin ?>"
                            data-search="<?= esc($searchIndex, 'attr') ?>"
                        >
                            <td class="job-metrics text-white">#<?= $jid ?></td>
                            <td class="job-id-label text-white"><?= esc($orderDisplay) ?></td>
                            <td><?= esc($customerDisplay) ?></td>
                            <td>
                                <?php if ($printerCell !== ''): ?>
                                    <?= esc($printerCell) ?>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="job-metrics text-end"><?= $estMin ?> <?= esc(lang('App.production_minutes')) ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?php
                                $statusLabel = match ($st) {
                                    'PENDING' => lang('App.production_status_pending'),
                                    'WAITING_FOR_RESOURCES' => lang('App.production_status_waiting_for_resources'),
                                    'ASSIGNED' => lang('App.production_status_assigned'),
                                    'PRINTING' => lang('App.production_status_printing'),
                                    'FAILED' => lang('App.production_status_failed'),
                                    'DONE' => lang('App.production_status_done'),
                                    'CANCELLED' => lang('App.production_status_cancelled'),
                                    default => $st !== '' ? $st : '—',
                                };
                        echo esc((string) $statusLabel);
                        ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-nowrap gap-1 justify-content-end align-items-center">
                                    <?php if ($st === 'ASSIGNED'): ?>
                                        <?php
                                        $dispatchPrinterLabel = $printerCell !== '' ? $printerCell : '—';
                                        $dispatchProductLabel = trim((string) ($job['product_name'] ?? ''));
                                        if ($dispatchProductLabel === '') {
                                            $dispatchProductLabel = '—';
                                        }
                                        ?>
                                        <button
                                            type="button"
                                            class="btn btn-success btn-icon btn-sm js-start-print"
                                            data-job-id="<?= $jid ?>"
                                            data-product-name="<?= esc($dispatchProductLabel, 'attr') ?>"
                                            data-printer-name="<?= esc($dispatchPrinterLabel, 'attr') ?>"
                                            title="<?= esc(lang('App.production_start_print'), 'attr') ?>"
                                            aria-label="<?= esc(lang('App.production_start_print'), 'attr') ?>"
                                        ><i class="ti ti-player-play"></i></button>
                                    <?php endif; ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-icon btn-sm js-job-decision"
                                        data-job-id="<?= $jid ?>"
                                        data-evaluation-url="<?= esc(base_url('jobs/job/' . $jid . '/evaluation'), 'attr') ?>"
                                        title="<?= esc(lang('App.production_details'), 'attr') ?>"
                                        aria-label="<?= esc(lang('App.production_details'), 'attr') ?>"
                                    ><i class="ti ti-info-circle"></i></button>
                                    <?php if (in_array($st, ['WAITING_FOR_RESOURCES', 'DONE'], true)): ?>
                                        <span class="text-secondary small"><?= esc(lang('App.production_status_actions_locked')) ?></span>
                                    <?php else: ?>
                                        <form method="post" action="<?= esc(base_url('jobs/status/' . $jid)) ?>" class="d-flex flex-nowrap gap-1 align-items-center justify-content-end">
                                            <select name="status" class="form-select form-select-sm" style="min-width: 7.5rem;">
                                                <option value="PENDING" <?= $st === 'PENDING' ? 'selected' : '' ?>><?= esc(lang('App.production_status_pending')) ?></option>
                                                <option value="WAITING_FOR_RESOURCES" <?= $st === 'WAITING_FOR_RESOURCES' ? 'selected' : '' ?>><?= esc(lang('App.production_status_waiting_for_resources')) ?></option>
                                                <option value="ASSIGNED" <?= $st === 'ASSIGNED' ? 'selected' : '' ?>><?= esc(lang('App.production_status_assigned')) ?></option>
                                                <option value="PRINTING" <?= $st === 'PRINTING' ? 'selected' : '' ?>><?= esc(lang('App.production_status_printing')) ?></option>
                                                <option value="FAILED" <?= $st === 'FAILED' ? 'selected' : '' ?>><?= esc(lang('App.production_status_failed')) ?></option>
                                                <option value="DONE" <?= $st === 'DONE' ? 'selected' : '' ?>><?= esc(lang('App.production_status_done')) ?></option>
                                                <option value="CANCELLED" <?= $st === 'CANCELLED' ? 'selected' : '' ?>><?= esc(lang('App.production_status_cancelled')) ?></option>
                                            </select>
                                            <button
                                                type="submit"
                                                class="btn btn-outline-primary btn-icon btn-sm"
                                                title="<?= esc(lang('App.production_change_status'), 'attr') ?>"
                                                aria-label="<?= esc(lang('App.production_change_status'), 'attr') ?>"
                                            ><i class="ti ti-check"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<script type="application/json" id="job-rationales-data"><?= json_encode($rationalesByJobId ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<script type="application/json" id="dispatch-modal-i18n"><?= json_encode([
    'send' => lang('App.production_dispatch_send'),
    'sending' => lang('App.production_dispatch_sending'),
    'dispatchBase' => base_url('jobs/dispatch/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<script type="application/json" id="decision-modal-i18n"><?= json_encode([
    'context' => lang('App.production_decision_context'),
    'winnerNl' => lang('App.production_decision_winner_nl'),
    'incompatibleNl' => lang('App.production_decision_incompatible_nl'),
    'suboptimalNl' => lang('App.production_decision_suboptimal_nl'),
    'viewRaw' => lang('App.production_decision_view_raw'),
    'hideRaw' => lang('App.production_decision_hide_raw'),
    'noSelection' => lang('App.production_decision_no_selection'),
    'reasonSize' => lang('App.production_decision_reason_size'),
    'reasonAms' => lang('App.production_decision_reason_ams'),
    'reasonMaterial' => lang('App.production_decision_reason_material'),
    'reasonGeneric' => lang('App.production_decision_reason_generic'),
    'detailsEmpty' => lang('App.production_decision_details_empty'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<div class="modal modal-blur fade" id="dispatchJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="background: var(--exa-surface-1, #121a2a); border: 1px solid rgba(255, 255, 255, 0.08);">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title"><?= esc(lang('App.production_dispatch_modal_title')) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= esc(lang('App.actions_cancel')) ?>"></button>
            </div>
            <div class="modal-body">
                <form id="dispatch-job-form" method="post" action="#">
                    <dl class="row mb-3 small mb-lg-4">
                        <dt class="col-sm-4 text-secondary"><?= esc(lang('App.production_job_id')) ?></dt>
                        <dd class="col-sm-8 mb-0 job-metrics text-white" id="dispatch-modal-job-id">—</dd>
                        <dt class="col-sm-4 text-secondary"><?= esc(lang('App.production_dispatch_product')) ?></dt>
                        <dd class="col-sm-8 mb-0 text-white" id="dispatch-modal-product">—</dd>
                        <dt class="col-sm-4 text-secondary"><?= esc(lang('App.production_dispatch_printer')) ?></dt>
                        <dd class="col-sm-8 mb-0 text-white" id="dispatch-modal-printer">—</dd>
                    </dl>
                    <div id="dispatch-modal-error" class="alert alert-danger d-none" role="alert"></div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="dispatch-bed-verified" name="bed_verified">
                        <label class="form-check-label" for="dispatch-bed-verified"><?= esc(lang('App.production_dispatch_bed_checkbox')) ?></label>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= esc(lang('App.actions_cancel')) ?></button>
                        <button type="submit" class="btn btn-success" id="dispatch-submit-btn" disabled>
                            <?= esc(lang('App.production_dispatch_send')) ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="jobDecisionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content" style="background: var(--exa-surface-1, #121a2a); border: 1px solid rgba(255, 255, 255, 0.08);">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title"><?= esc(lang('App.production_decision_modal_title')) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= esc(lang('App.actions_cancel')) ?>"></button>
            </div>
            <div class="modal-body">
                <div id="job-decision-loading" class="text-secondary py-2 d-none"><?= esc(lang('App.production_decision_loading')) ?></div>
                <div id="job-decision-error" class="alert alert-danger d-none" role="alert"></div>
                <div id="job-decision-body" class="d-none">
                    <p class="text-secondary small mb-3" id="job-decision-context"></p>
                    <h6 class="text-uppercase text-secondary small mb-2" style="letter-spacing: 0.04em;"><?= esc(lang('App.production_decision_summary_heading')) ?></h6>
                    <div id="job-decision-summary" class="mb-4"></div>
                    <h6 class="text-uppercase text-secondary small mb-2" style="letter-spacing: 0.04em;"><?= esc(lang('App.production_decision_details_heading')) ?></h6>
                    <div id="job-decision-details" class="mb-2"></div>
                    <p class="text-secondary small mt-3 mb-0" id="job-decision-stored-note"></p>
                    <button type="button" class="btn btn-outline-secondary btn-sm mt-4" id="job-decision-raw-toggle" aria-expanded="false" aria-controls="job-decision-raw-wrap">
                        <?= esc(lang('App.production_decision_view_raw')) ?>
                    </button>
                    <div id="job-decision-raw-wrap" class="d-none mt-3" aria-hidden="true">
                        <pre class="mb-0 rounded p-3 job-metrics small" style="background: #0f1726; border: 1px solid rgba(255, 255, 255, 0.08); max-height: 280px; overflow: auto;"><code id="job-decision-raw-code"></code></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var dispatchModalEl = document.getElementById('dispatchJobModal');
    var dispatchModal = dispatchModalEl && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(dispatchModalEl) : null;
    var dispatchForm = document.getElementById('dispatch-job-form');
    var dispatchJobIdEl = document.getElementById('dispatch-modal-job-id');
    var dispatchProductEl = document.getElementById('dispatch-modal-product');
    var dispatchPrinterEl = document.getElementById('dispatch-modal-printer');
    var dispatchBed = document.getElementById('dispatch-bed-verified');
    var dispatchSubmit = document.getElementById('dispatch-submit-btn');
    var dispatchErr = document.getElementById('dispatch-modal-error');
    var dispatchI18n = {};
    try {
        var dispatchI18nRaw = document.getElementById('dispatch-modal-i18n');
        dispatchI18n = dispatchI18nRaw ? JSON.parse(dispatchI18nRaw.textContent || '{}') : {};
    } catch (dI18nErr) {
        dispatchI18n = {};
    }

    function resetDispatchModal() {
        if (dispatchForm) {
            dispatchForm.removeAttribute('data-job-id');
        }
        if (dispatchBed) {
            dispatchBed.checked = false;
        }
        if (dispatchSubmit) {
            dispatchSubmit.disabled = true;
        }
        if (dispatchErr) {
            dispatchErr.classList.add('d-none');
            dispatchErr.textContent = '';
        }
    }

    if (dispatchModalEl) {
        dispatchModalEl.addEventListener('hidden.bs.modal', resetDispatchModal);
    }

    if (dispatchBed && dispatchSubmit) {
        dispatchBed.addEventListener('change', function () {
            dispatchSubmit.disabled = !dispatchBed.checked;
        });
    }

    if (dispatchForm && dispatchSubmit && dispatchModal) {
        dispatchForm.addEventListener('submit', async function (ev) {
            ev.preventDefault();
            var jobId = dispatchForm.getAttribute('data-job-id');
            var base = String(dispatchI18n.dispatchBase || '');
            if (!jobId || !base) {
                return;
            }
            if (dispatchErr) {
                dispatchErr.classList.add('d-none');
                dispatchErr.textContent = '';
            }
            var sendLabel = String(dispatchI18n.send || '');
            var sendingLabel = String(dispatchI18n.sending || '');
            var originalHtml = dispatchSubmit.innerHTML;
            dispatchSubmit.disabled = true;
            dispatchSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>' +
                escapeHtml(sendingLabel);

            var body = new FormData();
            body.append('bed_verified', '1');

            try {
                var resp = await fetch(base + jobId, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: body,
                });
                var payload = {};
                try {
                    payload = await resp.json();
                } catch (parseErr) {
                    payload = {};
                }
                if (!resp.ok || !payload.success) {
                    var msg = (payload && payload.message) ? String(payload.message) : ('HTTP ' + String(resp.status));
                    if (dispatchErr) {
                        dispatchErr.textContent = msg;
                        dispatchErr.classList.remove('d-none');
                    }
                    dispatchSubmit.disabled = !dispatchBed || !dispatchBed.checked;
                    dispatchSubmit.innerHTML = originalHtml;

                    return;
                }
                dispatchModal.hide();
                window.location.reload();
            } catch (err) {
                if (dispatchErr) {
                    dispatchErr.textContent = err.message || 'Network error';
                    dispatchErr.classList.remove('d-none');
                }
                dispatchSubmit.disabled = !dispatchBed || !dispatchBed.checked;
                dispatchSubmit.innerHTML = originalHtml;
            }
        });
    }

    document.addEventListener('click', function (ev) {
        var startBtn = ev.target.closest('.js-start-print');
        if (!startBtn || !dispatchModal) {
            return;
        }
        ev.preventDefault();
        var jid = startBtn.getAttribute('data-job-id');
        var prod = startBtn.getAttribute('data-product-name') || '—';
        var pnm = startBtn.getAttribute('data-printer-name') || '—';
        if (!jid) {
            return;
        }
        resetDispatchModal();
        if (dispatchForm) {
            dispatchForm.setAttribute('data-job-id', jid);
        }
        if (dispatchJobIdEl) {
            dispatchJobIdEl.textContent = '#' + jid;
        }
        if (dispatchProductEl) {
            dispatchProductEl.textContent = prod;
        }
        if (dispatchPrinterEl) {
            dispatchPrinterEl.textContent = pnm;
        }
        dispatchModal.show();
    });

    var modalEl = document.getElementById('jobDecisionModal');
    var modal = modalEl && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(modalEl) : null;
    var loadingEl = document.getElementById('job-decision-loading');
    var errorEl = document.getElementById('job-decision-error');
    var bodyEl = document.getElementById('job-decision-body');
    var contextEl = document.getElementById('job-decision-context');
    var summaryEl = document.getElementById('job-decision-summary');
    var detailsEl = document.getElementById('job-decision-details');
    var storedNoteEl = document.getElementById('job-decision-stored-note');
    var rawWrap = document.getElementById('job-decision-raw-wrap');
    var rawCode = document.getElementById('job-decision-raw-code');
    var rawToggle = document.getElementById('job-decision-raw-toggle');
    var rationalesRaw = document.getElementById('job-rationales-data');
    var rationales = {};
    try {
        rationales = rationalesRaw ? JSON.parse(rationalesRaw.textContent || '{}') : {};
    } catch (e) {
        rationales = {};
    }

    var decisionI18n = {};
    try {
        var decisionI18nEl = document.getElementById('decision-modal-i18n');
        decisionI18n = decisionI18nEl ? JSON.parse(decisionI18nEl.textContent || '{}') : {};
    } catch (i18nErr) {
        decisionI18n = {};
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value;

        return div.innerHTML;
    }

    function fillTemplate(template, vars) {
        var s = String(template);
        Object.keys(vars).forEach(function (key) {
            var token = '{' + key + '}';
            var parts = s.split(token);
            s = parts.join(vars[key]);
        });

        return s;
    }

    function reasonDetailPhrase(reasonCode) {
        var r = String(reasonCode || '').trim();
        if (r === 'Size') {
            return escapeHtml(String(decisionI18n.reasonSize || ''));
        }
        if (r === 'AMS') {
            return escapeHtml(String(decisionI18n.reasonAms || ''));
        }
        if (r === 'Material') {
            return escapeHtml(String(decisionI18n.reasonMaterial || ''));
        }
        if (r !== '') {
            return escapeHtml(r);
        }

        return escapeHtml(String(decisionI18n.reasonGeneric || ''));
    }

    function renderRationale(rationale, jobLabel) {
        var scores = Array.isArray(rationale.scores) ? rationale.scores : [];
        var winnerId = rationale.chosen_printer_id;

        if (rawCode) {
            rawCode.textContent = JSON.stringify(rationale, null, 2);
        }
        if (rawWrap) {
            rawWrap.classList.add('d-none');
            rawWrap.setAttribute('aria-hidden', 'true');
        }
        if (rawToggle) {
            rawToggle.textContent = String(decisionI18n.viewRaw || '');
            rawToggle.setAttribute('aria-expanded', 'false');
        }

        if (contextEl) {
            contextEl.textContent = fillTemplate(String(decisionI18n.context || ''), { job_label: jobLabel });
        }

        var winnerRow = null;
        scores.forEach(function (row) {
            if (winnerId && Number(row.printer_id) === Number(winnerId)) {
                winnerRow = row;
            }
        });

        if (summaryEl) {
            if (winnerRow && winnerRow.compatible && winnerId) {
                var wName = String(winnerRow.printer || '');
                var wAp = Math.round(Number(winnerRow.a_p) || 0);
                var wTj = Math.round(Number(winnerRow.t_j) || 0);
                var winPieces = String(decisionI18n.winnerNl || '')
                    .split('{printer_name}').join('<strong>' + escapeHtml(wName) + '</strong>')
                    .split('{a_p}').join('<strong class="job-metrics">' + String(wAp) + '</strong>')
                    .split('{t_j}').join('<strong class="job-metrics">' + String(wTj) + '</strong>');
                summaryEl.innerHTML = '<div class="alert border-0 mb-0 decision-nl-winner" role="status"><p class="mb-0">' + winPieces + '</p></div>';
            } else {
                summaryEl.innerHTML = '<div class="alert border-0 mb-0 decision-nl-muted" role="status"><p class="mb-0 text-secondary">' +
                    escapeHtml(String(decisionI18n.noSelection || '')) + '</p></div>';
            }
        }

        var detailBlocks = [];
        scores.forEach(function (row) {
            var pid = Number(row.printer_id);
            var isWinner = winnerId && pid === Number(winnerId);
            var pName = String(row.printer || '');
            var apR = Math.round(Number(row.a_p) || 0);
            if (!row.compatible) {
                var detailHtml = String(decisionI18n.incompatibleNl || '')
                    .split('{printer_name}').join('<strong>' + escapeHtml(pName) + '</strong>')
                    .split('{reason_detail}').join('<strong>' + reasonDetailPhrase(row.reason) + '</strong>');
                detailBlocks.push('<div class="decision-nl-item decision-nl-item--excluded"><p class="mb-0 small">' + detailHtml + '</p></div>');
            } else if (!isWinner) {
                var subHtml = String(decisionI18n.suboptimalNl || '')
                    .split('{printer_name}').join('<strong>' + escapeHtml(pName) + '</strong>')
                    .split('{a_p}').join('<strong class="job-metrics">' + String(apR) + '</strong>');
                detailBlocks.push('<div class="decision-nl-item decision-nl-item--suboptimal"><p class="mb-0 small">' + subHtml + '</p></div>');
            }
        });

        if (detailsEl) {
            detailsEl.innerHTML = detailBlocks.length
                ? detailBlocks.join('')
                : '<p class="text-secondary small mb-0">' + escapeHtml(String(decisionI18n.detailsEmpty || '')) + '</p>';
        }

        loadingEl.classList.add('d-none');
        errorEl.classList.add('d-none');
        bodyEl.classList.remove('d-none');
    }

    if (rawToggle && rawWrap) {
        rawToggle.addEventListener('click', function () {
            rawWrap.classList.toggle('d-none');
            var hidden = rawWrap.classList.contains('d-none');
            rawWrap.setAttribute('aria-hidden', hidden ? 'true' : 'false');
            rawToggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
            rawToggle.textContent = hidden ? String(decisionI18n.viewRaw || '') : String(decisionI18n.hideRaw || '');
        });
    }

    var statusPollUrl = <?= json_encode(base_url('api/internal/orders/status')) ?>;
    var workloadL10n = {};
    try {
        var wlRaw = document.getElementById('workload-i18n');
        workloadL10n = wlRaw ? JSON.parse(wlRaw.textContent || '{}') : {};
    } catch (wlErr) {
        workloadL10n = {};
    }

    function renderPrinterWorkloadCards(rows) {
        var mount = document.getElementById('printer-workload-cards');
        if (!mount) {
            return;
        }

        var list = Array.isArray(rows) ? rows : [];
        if (!list.length) {
            mount.innerHTML = '<div class="col-12"><div class="text-secondary small job-metrics">' + escapeHtml(workloadL10n.emptyQueue || '') + '</div></div>';

            return;
        }

        mount.innerHTML = list.map(function (printer) {
            var pid = Number(printer.printer_id || 0);
            var pname = escapeHtml(String(printer.name || ''));
            var online = !!printer.is_online;
            var badgeClass = online ? 'bg-success-lt text-success' : 'bg-secondary-lt text-secondary';
            var badgeText = escapeHtml(online ? (workloadL10n.online || '') : (workloadL10n.offline || ''));
            var total = Math.max(0, parseInt(printer.total_a_p_minutes, 10) || 0);
            var queue = Array.isArray(printer.queue) ? printer.queue : [];
            var progressPct = Math.max(0, Math.min(100, parseInt(printer.current_print_progress, 10) || 0));
            var progressTpl = String(workloadL10n.progressAndQueue || '');
            var progressLine = progressTpl
                .split('{progress}').join(String(progressPct))
                .split('{minutes}').join(String(total));

            var qHeading = escapeHtml(workloadL10n.queueHeading || '');
            var apLab = escapeHtml(workloadL10n.apLabel || '');
            var decLabel = escapeHtml(workloadL10n.decision || '');
            var jobPref = workloadL10n.jobPrefix || '';
            var minU = escapeHtml(workloadL10n.minutesUnit || '');
            var evalP = String(workloadL10n.evalPrefix || '');

            var queueHtml = queue.length
                ? '<ul class="list-unstyled mb-0">' + queue.map(function (job) {
                    var jid = Number(job.job_id || 0);
                    var isPrint = String(job.status || '').toUpperCase() === 'PRINTING';
                    var rowClass = 'workload-queue-item d-flex align-items-start justify-content-between gap-2' + (isPrint ? ' workload-queue-item--printing' : '');
                    var oid = escapeHtml(String(job.order_internal_id || '—'));
                    var tj = Math.max(0, parseInt(job.t_j, 10) || 0);
                    var evalUrl = evalP + String(jid) + '/evaluation';
                    var line = '[' + escapeHtml(String(jobPref)) + ' #' + String(jid) + '] — ' + oid + ' (' + String(tj) + ' ' + minU + ')';
                    return '<li class="' + rowClass + ' px-2 py-2 mb-1 rounded">' +
                        '<span class="text-white flex-grow-1">' + line + '</span>' +
                        '<button type="button" class="btn btn-outline-secondary btn-icon btn-sm py-0 px-1 flex-shrink-0 js-job-decision" data-job-id="' + String(jid) + '" data-evaluation-url="' + escapeHtml(evalUrl) + '" title="' + decLabel + '" aria-label="' + decLabel + '"><i class="ti ti-info-circle"></i></button>' +
                        '</li>';
                }).join('') + '</ul>'
                : '<p class="text-secondary small job-metrics mb-0">' + escapeHtml(workloadL10n.emptyQueue || '') + '</p>';

            return '<div class="col-12 col-md-6 col-lg-4"><div class="workload-card card h-100 shadow-none" data-printer-id="' + String(pid) + '">' +
                '<div class="card-body p-3">' +
                '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                '<div class="fw-semibold text-white">' + pname + '</div>' +
                '<span class="badge ' + badgeClass + ' flex-shrink-0">' + badgeText + '</span>' +
                '</div>' +
                '<div class="job-metrics small text-secondary mb-1">' + apLab + '</div>' +
                '<div class="job-metrics text-white mb-2">' + escapeHtml(progressLine) + '</div>' +
                '<div class="progress mb-3" style="height:10px;" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + String(progressPct) + '" aria-label="' + escapeHtml(progressLine) + '">' +
                '<div class="progress-bar workload-seg-printing" style="width:' + String(progressPct) + '%;"></div>' +
                '</div>' +
                '<div class="text-uppercase text-secondary small mb-2" style="letter-spacing:0.04em;">' + qHeading + '</div>' +
                queueHtml +
                '</div></div></div>';
        }).join('');
    }

    function pollPrinterWorkloads() {
        fetch(statusPollUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (data && data.success && Array.isArray(data.printer_workloads)) {
                renderPrinterWorkloadCards(data.printer_workloads);
            }
        }).catch(function () { /* keep last rendered state */ });
    }

    try {
        var initWl = document.getElementById('printer-workloads-initial');
        renderPrinterWorkloadCards(initWl ? JSON.parse(initWl.textContent || '[]') : []);
    } catch (initErr) {
        renderPrinterWorkloadCards([]);
    }

    pollPrinterWorkloads();
    setInterval(pollPrinterWorkloads, 10000);

    var jobsFilterDebounce = null;
    var jobsSearchEl = document.getElementById('jobs-search-filter');
    var jobsPrinterEl = document.getElementById('jobs-printer-filter');
    var jobsStatusEl = document.getElementById('jobs-status-filter');
    var jobsResetBtn = document.getElementById('jobs-filter-reset');
    var jobsTableBody = document.getElementById('jobs-table-body');
    var jobsFilterEmptyEl = document.getElementById('jobs-filter-empty');
    var jobsTableCard = document.getElementById('jobs-table-card');
    var jobsSortHeaders = document.querySelectorAll('.js-jobs-sort-header');

    if (jobsTableBody) {
        var STATUS_RANK = {
            PENDING: 0,
            WAITING_FOR_RESOURCES: 1,
            ASSIGNED: 2,
            PRINTING: 3,
            FAILED: 4,
            CANCELLED: 5,
            DONE: 6,
        };

        var jobsSortState = {
            sortBy: 'job_id',
            direction: 'desc',
        };

        function statusRankForSort(s) {
            var u = String(s || '').toUpperCase();

            return Object.prototype.hasOwnProperty.call(STATUS_RANK, u) ? STATUS_RANK[u] : 100;
        }

        function tieBreakJobIdDesc(a, b) {
            var ja = parseInt(a.getAttribute('data-job-id') || '0', 10) || 0;
            var jb = parseInt(b.getAttribute('data-job-id') || '0', 10) || 0;

            return jb - ja;
        }

        function renderJobsSortIcons() {
            jobsSortHeaders.forEach(function (header) {
                var icon = header.querySelector('.js-jobs-sort-icon');
                if (! icon) {
                    return;
                }
                var col = header.getAttribute('data-sort-by') || '';
                if (col === jobsSortState.sortBy) {
                    icon.textContent = jobsSortState.direction === 'asc' ? '↑' : '↓';
                } else {
                    icon.textContent = '';
                }
            });
        }

        function compareRowsBySortState(a, b) {
            var m = jobsSortState.direction === 'asc' ? 1 : -1;
            var col = jobsSortState.sortBy;
            var ja = parseInt(a.getAttribute('data-job-id') || '0', 10) || 0;
            var jb = parseInt(b.getAttribute('data-job-id') || '0', 10) || 0;

            if (col === 'job_id') {
                if (ja !== jb) {
                    return m * (ja - jb);
                }

                return 0;
            }
            if (col === 'order_id') {
                var oa = parseInt(a.getAttribute('data-order-id') || '0', 10) || 0;
                var ob = parseInt(b.getAttribute('data-order-id') || '0', 10) || 0;
                if (oa !== ob) {
                    return m * (oa - ob);
                }

                return tieBreakJobIdDesc(a, b);
            }
            if (col === 'customer') {
                var ca = String(a.getAttribute('data-customer-sort') || '');
                var cb = String(b.getAttribute('data-customer-sort') || '');
                var c = ca.localeCompare(cb);
                if (c !== 0) {
                    return m * c;
                }

                return tieBreakJobIdDesc(a, b);
            }
            if (col === 'printer') {
                var pa = String(a.getAttribute('data-printer-sort') || '');
                var pb = String(b.getAttribute('data-printer-sort') || '');
                var p = pa.localeCompare(pb);
                if (p !== 0) {
                    return m * p;
                }

                return tieBreakJobIdDesc(a, b);
            }
            if (col === 'estimated_minutes') {
                var ea = parseInt(a.getAttribute('data-estimated-minutes') || '0', 10) || 0;
                var eb = parseInt(b.getAttribute('data-estimated-minutes') || '0', 10) || 0;
                if (ea !== eb) {
                    return m * (ea - eb);
                }

                return tieBreakJobIdDesc(a, b);
            }
            if (col === 'status') {
                var sa = statusRankForSort(a.getAttribute('data-status'));
                var sb = statusRankForSort(b.getAttribute('data-status'));
                if (sa !== sb) {
                    return m * (sa - sb);
                }

                return tieBreakJobIdDesc(a, b);
            }

            return tieBreakJobIdDesc(a, b);
        }

        function sortJobsTableDom() {
            var rows = Array.prototype.slice.call(jobsTableBody.querySelectorAll('tr.js-job-row'));
            rows.sort(compareRowsBySortState);
            rows.forEach(function (r) {
                jobsTableBody.appendChild(r);
            });
            renderJobsSortIcons();
        }

        function applyJobsListFilterVisibility() {
            var q = jobsSearchEl ? String(jobsSearchEl.value || '').trim().toLowerCase() : '';
            var psel = jobsPrinterEl ? String(jobsPrinterEl.value || '') : '';
            var ssel = jobsStatusEl ? String(jobsStatusEl.value || '').toUpperCase() : '';
            var rows = jobsTableBody.querySelectorAll('tr.js-job-row');
            var anyVisible = false;

            rows.forEach(function (row) {
                var match = true;
                if (q !== '') {
                    var hay = String(row.getAttribute('data-search') || '').toLowerCase();
                    if (hay.indexOf(q) === -1) {
                        match = false;
                    }
                }
                if (match && psel !== '') {
                    if (String(row.getAttribute('data-printer-id') || '') !== psel) {
                        match = false;
                    }
                }
                if (match && ssel !== '') {
                    if (String(row.getAttribute('data-status') || '').toUpperCase() !== ssel) {
                        match = false;
                    }
                }
                if (match) {
                    row.classList.remove('d-none');
                    anyVisible = true;
                } else {
                    row.classList.add('d-none');
                }
            });

            if (jobsFilterEmptyEl && jobsTableCard) {
                if (anyVisible) {
                    jobsFilterEmptyEl.classList.add('d-none');
                    jobsTableCard.classList.remove('d-none');
                } else {
                    jobsFilterEmptyEl.classList.remove('d-none');
                    jobsTableCard.classList.add('d-none');
                }
            }
        }

        function applyJobsSortThenFilter() {
            sortJobsTableDom();
            applyJobsListFilterVisibility();
        }

        function scheduleJobsListFilterOnly() {
            if (jobsFilterDebounce) {
                clearTimeout(jobsFilterDebounce);
            }
            jobsFilterDebounce = setTimeout(applyJobsListFilterVisibility, 200);
        }

        jobsSortHeaders.forEach(function (header) {
            header.addEventListener('click', function () {
                var next = header.getAttribute('data-sort-by') || '';
                if (next === '') {
                    return;
                }
                if (jobsSortState.sortBy === next) {
                    jobsSortState.direction = jobsSortState.direction === 'asc' ? 'desc' : 'asc';
                } else {
                    jobsSortState.sortBy = next;
                    jobsSortState.direction = 'asc';
                }
                applyJobsSortThenFilter();
            });
        });

        if (jobsSearchEl) {
            jobsSearchEl.addEventListener('input', scheduleJobsListFilterOnly);
        }
        if (jobsPrinterEl) {
            jobsPrinterEl.addEventListener('change', applyJobsListFilterVisibility);
        }
        if (jobsStatusEl) {
            jobsStatusEl.addEventListener('change', applyJobsListFilterVisibility);
        }
        if (jobsResetBtn) {
            jobsResetBtn.addEventListener('click', function () {
                if (jobsSearchEl) {
                    jobsSearchEl.value = '';
                }
                if (jobsPrinterEl) {
                    jobsPrinterEl.value = '';
                }
                if (jobsStatusEl) {
                    jobsStatusEl.value = '';
                }
                jobsSortState.sortBy = 'job_id';
                jobsSortState.direction = 'desc';
                applyJobsSortThenFilter();
            });
        }

        applyJobsSortThenFilter();
    }

    async function openJobDecisionModal(jobId, url) {
        if (!modal) {
            return;
        }

        loadingEl.classList.remove('d-none');
        errorEl.classList.add('d-none');
        bodyEl.classList.add('d-none');
        if (contextEl) {
            contextEl.textContent = '';
        }
        if (summaryEl) {
            summaryEl.innerHTML = '';
        }
        if (detailsEl) {
            detailsEl.innerHTML = '';
        }
        if (rawCode) {
            rawCode.textContent = '';
        }
        if (rawWrap) {
            rawWrap.classList.add('d-none');
            rawWrap.setAttribute('aria-hidden', 'true');
        }
        if (rawToggle) {
            rawToggle.textContent = String(decisionI18n.viewRaw || '');
            rawToggle.setAttribute('aria-expanded', 'false');
        }
        storedNoteEl.textContent = '';
        modal.show();

        var cached = rationales[jobId];
        var jobLabel = <?= json_encode(lang('App.production_job_id')) ?> + ' #' + jobId;

        try {
            var response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            var payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Request failed');
            }

            var evaluation = payload.evaluation || {};
            var rationale = evaluation.rationale || {};
            if (!rationale.scores || !rationale.scores.length) {
                if (cached && cached.scores && cached.scores.length) {
                    rationale = cached;
                    storedNoteEl.textContent = <?= json_encode(lang('App.production_decision_fallback_cached')) ?>;
                }
            } else {
                storedNoteEl.textContent = <?= json_encode(lang('App.production_decision_live_eval')) ?>;
            }

            if (!rationale.scores || !rationale.scores.length) {
                throw new Error(<?= json_encode(lang('App.production_decision_no_scores')) ?>);
            }

            renderRationale(rationale, jobLabel);
        } catch (err) {
            if (cached && cached.scores && cached.scores.length) {
                renderRationale(cached, jobLabel);
                storedNoteEl.textContent = <?= json_encode(lang('App.production_decision_fallback_cached')) ?>;
            } else {
                loadingEl.classList.add('d-none');
                bodyEl.classList.add('d-none');
                errorEl.textContent = err.message || 'Error';
                errorEl.classList.remove('d-none');
            }
        }
    }

    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.js-job-decision');
        if (!btn) {
            return;
        }
        ev.preventDefault();
        var jobId = btn.getAttribute('data-job-id');
        var url = btn.getAttribute('data-evaluation-url');
        if (!jobId || !url) {
            return;
        }
        openJobDecisionModal(jobId, url);
    });
});
</script>
<?= $this->endSection() ?>
