<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.orders_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$statusOptions = [
    '' => 'Összes',
    'pending' => 'Pending',
    'processing' => 'Processing',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'on-hold' => 'On Hold',
    'failed' => 'Failed',
    'refunded' => 'Refunded',
];
?>
<div class="d-flex align-items-start justify-content-between mb-3">
    <div>
        <h2 class="mb-1"><?= lang('App.orders_title') ?></h2>
        <div class="text-secondary small">
            Last data received: <span id="last-sync-time"><?= esc($lastSync ?? 'Loading...') ?></span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" id="orders-sync-btn" class="btn btn-primary">
            <i class="ti ti-refresh me-1"></i>Sync Orders
        </button>
        <button type="button" id="orders-refresh-btn" class="btn btn-blue">
            <i class="ti ti-reload me-1"></i>Sync
        </button>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label" for="orders-search-filter">Kereses (Vasarlo / Order ID)</label>
                <input type="text" id="orders-search-filter" class="form-control" placeholder="Pl. Kovacs vagy #12345">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="orders-status-filter">Statusz</label>
                <select id="orders-status-filter" class="form-select">
                    <?php foreach ($statusOptions as $statusValue => $statusLabel): ?>
                        <option value="<?= esc($statusValue) ?>"><?= esc($statusLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="orders-date-from-filter">Datum tol</label>
                <input type="date" id="orders-date-from-filter" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="orders-date-to-filter">Datum ig</label>
                <input type="date" id="orders-date-to-filter" class="form-control">
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="orders-filter-reset" class="btn btn-outline-secondary">Alaphelyzet</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th class="cursor-pointer orders-sortable-header js-sort-header" data-sort-by="external_order_id">WooCommerce ID <span class="js-sort-icon"></span></th>
                    <th class="cursor-pointer orders-sortable-header js-sort-header" data-sort-by="internal_id">Internal ID <span class="js-sort-icon"></span></th>
                    <th class="cursor-pointer orders-sortable-header js-sort-header" data-sort-by="customer_name">Customer <span class="js-sort-icon"></span></th>
                    <th class="cursor-pointer orders-sortable-header js-sort-header" data-sort-by="total_amount">Total <span class="js-sort-icon"></span></th>
                    <th class="cursor-pointer orders-sortable-header js-sort-header" data-sort-by="status">Status <span class="js-sort-icon"></span></th>
                    <th class="cursor-pointer orders-sortable-header js-sort-header" data-sort-by="created_at">Created At <span class="js-sort-icon"></span></th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="orders-table-body">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">No orders received yet.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $status = strtolower((string) ($order['status'] ?? 'pending'));
                    $statusClass = $status === 'completed'
                        ? 'bg-success-lt text-success'
                        : ($status === 'cancelled'
                            ? 'bg-danger-lt text-danger'
                            : 'bg-secondary-lt text-secondary');
                    $externalOrderId = (string) ($order['external_order_id'] ?? '-');
                    $internalId = (string) ($order['internal_id'] ?? '');
                    $customerName = (string) ($order['customer_name'] ?? '-');
                    $wooOrderUrl = 'https://exkluziv3d.hu/wp-admin/admin.php?page=wc-orders&action=edit&id=' . rawurlencode($externalOrderId);
                    ?>
                    <tr class="js-order-row" data-order-status="<?= esc($status) ?>" data-order-search="<?= esc(strtolower($externalOrderId . ' ' . $internalId . ' ' . $customerName)) ?>">
                        <td>
                            <a href="<?= esc($wooOrderUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-info text-decoration-none">
                                #<?= esc($externalOrderId) ?>
                            </a>
                        </td>
                        <td style="font-family: 'Courier New', Courier, monospace;"><?= esc($internalId !== '' ? $internalId : '-') ?></td>
                        <td><?= esc($customerName) ?></td>
                        <td><?= esc(number_format((float) ($order['total_amount'] ?? 0), 0, '', ' ')) ?> HUF</td>
                        <td><span class="badge <?= $statusClass ?>"><?= esc(strtoupper($status)) ?></span></td>
                        <td><?= esc((string) ($order['created_at'] ?? '-')) ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                <button type="button" class="btn btn-outline-info btn-sm js-order-details" data-order-id="<?= (int) ($order['id'] ?? 0) ?>">
                                    <i class="ti ti-search me-1"></i><?= esc(lang('App.orders_details')) ?>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm js-order-create-job" data-order-id="<?= (int) ($order['id'] ?? 0) ?>">
                                    <i class="ti ti-printer me-1"></i><?= esc(lang('App.orders_create_job')) ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal modal-blur fade" id="orderDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rendeles reszletei</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="order-details-loading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <div id="order-details-error" class="alert alert-danger d-none" role="alert"></div>
                <div id="order-details-content" class="d-none">
                    <div class="mb-3">
                        <div class="small text-secondary">Order ID</div>
                        <div id="detail-order-id" class="fw-semibold"></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-vcenter">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Termek</th>
                                    <th>Mennyiseg</th>
                                    <th>Egysegar</th>
                                    <th>Reszosszeg</th>
                                </tr>
                            </thead>
                            <tbody id="order-details-items-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="orderCreateJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="background: #121a2a; border: 1px solid rgba(255, 255, 255, 0.08);">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title"><?= esc(lang('App.orders_create_job_modal_title')) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= esc(lang('App.orders_create_job_modal_cancel')) ?>"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary small mb-2"><?= esc(lang('App.orders_create_job_modal_intro')) ?></p>
                <div id="order-create-job-loading" class="text-secondary py-2 d-none"><?= esc(lang('App.orders_create_job_modal_loading')) ?></div>
                <div id="order-create-job-error" class="alert alert-danger d-none" role="alert"></div>
                <div id="order-create-job-summary" class="text-white" style="font-family: ui-monospace, monospace;"></div>
                <div id="order-create-job-result" class="alert alert-success d-none mt-3 mb-0" role="alert"></div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25">
                <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal"><?= esc(lang('App.orders_create_job_modal_cancel')) ?></button>
                <button type="button" class="btn btn-primary d-none" id="order-create-job-confirm"><?= esc(lang('App.orders_create_job_modal_confirm')) ?></button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const syncUrl = '<?= esc(base_url('orders/sync'), 'js') ?>';
    const statusUrl = '<?= esc(base_url('api/internal/orders/status'), 'js') ?>';
    const detailsBaseUrl = '<?= esc(base_url('api/internal/orders/details/'), 'js') ?>';
    const ordersBaseUrl = '<?= esc(rtrim(base_url('orders'), '/'), 'js') ?>';
    const jobsPageUrl = '<?= esc(base_url('jobs'), 'js') ?>';
    const labelDetails = <?= json_encode(lang('App.orders_details')) ?>;
    const labelCreateJob = <?= json_encode(lang('App.orders_create_job')) ?>;
    const tableBody = document.getElementById('orders-table-body');
    const lastSyncTime = document.getElementById('last-sync-time');
    const syncButton = document.getElementById('orders-sync-btn');
    const refreshButton = document.getElementById('orders-refresh-btn');
    const searchFilterInput = document.getElementById('orders-search-filter');
    const statusFilterSelect = document.getElementById('orders-status-filter');
    const dateFromFilterInput = document.getElementById('orders-date-from-filter');
    const dateToFilterInput = document.getElementById('orders-date-to-filter');
    const resetFiltersButton = document.getElementById('orders-filter-reset');
    const sortHeaders = document.querySelectorAll('.js-sort-header');
    const detailsModalElement = document.getElementById('orderDetailsModal');
    const detailsModal = detailsModalElement && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(detailsModalElement)
        : null;
    const createJobModalElement = document.getElementById('orderCreateJobModal');
    const createJobModal = createJobModalElement && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(createJobModalElement)
        : null;
    const createJobLoading = document.getElementById('order-create-job-loading');
    const createJobError = document.getElementById('order-create-job-error');
    const createJobSummary = document.getElementById('order-create-job-summary');
    const createJobResult = document.getElementById('order-create-job-result');
    const createJobConfirm = document.getElementById('order-create-job-confirm');
    let createJobPendingId = 0;
    const detailsLoading = document.getElementById('order-details-loading');
    const detailsError = document.getElementById('order-details-error');
    const detailsContent = document.getElementById('order-details-content');
    const detailsOrderId = document.getElementById('detail-order-id');
    const detailsItemsBody = document.getElementById('order-details-items-body');
    const pollIntervalMs = 10000;
    const sortState = {
        sortBy: '',
        direction: 'desc',
    };

    const getStatusClass = function (status) {
        const normalized = String(status || '').toLowerCase();
        if (normalized === 'completed') {
            return 'bg-success-lt text-success';
        }

        if (normalized === 'cancelled') {
            return 'bg-danger-lt text-danger';
        }

        return 'bg-secondary-lt text-secondary';
    };

    const escapeHtml = function (value) {
        const div = document.createElement('div');
        div.textContent = value;

        return div.innerHTML;
    };

    const formatHuf = function (value) {
        const raw = Number(value || 0);
        const normalized = Number.isFinite(raw) ? raw : 0;
        const integerValue = Math.floor(normalized);

        return new Intl.NumberFormat('hu-HU', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(integerValue) + ' HUF';
    };

    const getNormalizedFilters = function () {
        return {
            search: String(searchFilterInput ? searchFilterInput.value : '').toLowerCase().trim(),
            status: String(statusFilterSelect ? statusFilterSelect.value : '').toLowerCase().trim(),
            date_from: String(dateFromFilterInput ? dateFromFilterInput.value : '').trim(),
            date_to: String(dateToFilterInput ? dateToFilterInput.value : '').trim(),
            sort_by: sortState.sortBy,
            direction: sortState.direction,
        };
    };

    const renderSortIcons = function () {
        sortHeaders.forEach(function (header) {
            const icon = header.querySelector('.js-sort-icon');
            if (!icon) {
                return;
            }

            const column = header.getAttribute('data-sort-by') || '';
            if (column === sortState.sortBy) {
                icon.textContent = sortState.direction === 'asc' ? '↑' : '↓';
            } else {
                icon.textContent = '';
            }
        });
    };

    const renderRows = function (orders) {
        tableBody.innerHTML = '';

        if (!Array.isArray(orders) || orders.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-secondary py-4">No orders received yet.</td></tr>';
            return;
        }

        tableBody.innerHTML = orders.map(function (order) {
            const status = String(order.status || 'pending').toUpperCase();
            const statusClass = getStatusClass(status);
            const total = formatHuf(order.total_amount);
            const orderId = Number(order.id || 0);
            const externalOrderId = String(order.external_order_id || '-');
            const internalId = String(order.internal_id || '');
            const customerName = String(order.customer_name || '-');
            const createdAt = String(order.created_at || '-');
            const wooOrderUrl = 'https://exkluziv3d.hu/wp-admin/admin.php?page=wc-orders&action=edit&id=' + encodeURIComponent(externalOrderId);

            return '<tr class="js-order-row">' +
                '<td><a href="' + escapeHtml(wooOrderUrl) + '" target="_blank" rel="noopener noreferrer" class="text-info text-decoration-none">#' + escapeHtml(externalOrderId) + '</a></td>' +
                '<td style="font-family: \'Courier New\', Courier, monospace;">' + escapeHtml(internalId !== '' ? internalId : '-') + '</td>' +
                '<td>' + escapeHtml(customerName) + '</td>' +
                '<td>' + escapeHtml(total) + '</td>' +
                '<td><span class="badge ' + statusClass + '">' + escapeHtml(status) + '</span></td>' +
                '<td>' + escapeHtml(createdAt) + '</td>' +
                '<td class="text-end">' +
                    '<div class="d-inline-flex flex-wrap gap-1 justify-content-end">' +
                    '<button type="button" class="btn btn-outline-info btn-sm js-order-details" data-order-id="' + String(orderId) + '">' +
                        '<i class="ti ti-search me-1"></i>' + escapeHtml(labelDetails) +
                    '</button>' +
                    '<button type="button" class="btn btn-outline-primary btn-sm js-order-create-job" data-order-id="' + String(orderId) + '">' +
                        '<i class="ti ti-printer me-1"></i>' + escapeHtml(labelCreateJob) +
                    '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        }).join('');

        bindDetailsButtons();
        bindCreateJobButtons();
        renderSortIcons();
    };

    const showDetailsLoading = function () {
        detailsLoading.classList.remove('d-none');
        detailsError.classList.add('d-none');
        detailsContent.classList.add('d-none');
        detailsItemsBody.innerHTML = '';
        detailsOrderId.textContent = '';
    };

    const showDetailsError = function (message) {
        detailsLoading.classList.add('d-none');
        detailsContent.classList.add('d-none');
        detailsError.textContent = message;
        detailsError.classList.remove('d-none');
    };

    const renderDetails = function (payload) {
        const order = payload && payload.order ? payload.order : {};
        const items = Array.isArray(payload && payload.items ? payload.items : []) ? payload.items : [];

        detailsOrderId.textContent = '#' + String(order.external_order_id || '-');

        if (items.length === 0) {
            detailsItemsBody.innerHTML = '<tr><td colspan="5" class="text-center text-secondary py-3">Nincs tetel ehhez a rendeleshez.</td></tr>';
        } else {
            detailsItemsBody.innerHTML = items.map(function (item) {
                return '<tr>' +
                    '<td>' + escapeHtml(String(item.sku || '-')) + '</td>' +
                    '<td>' + escapeHtml(String(item.product_name || '-')) + '</td>' +
                    '<td>' + escapeHtml(String(item.quantity || 0)) + '</td>' +
                    '<td>' + escapeHtml(formatHuf(item.unit_price)) + '</td>' +
                    '<td>' + escapeHtml(formatHuf(item.subtotal)) + '</td>' +
                '</tr>';
            }).join('');
        }

        detailsLoading.classList.add('d-none');
        detailsError.classList.add('d-none');
        detailsContent.classList.remove('d-none');
    };

    const handleDetailsClick = async function (orderId) {
        if (!detailsModal) {
            return;
        }

        showDetailsLoading();
        detailsModal.show();

        try {
            const response = await fetch(detailsBaseUrl + String(orderId), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload && payload.message ? String(payload.message) : 'Nem sikerult betolteni a rendelest.');
            }

            renderDetails(payload);
        } catch (error) {
            showDetailsError(error instanceof Error ? error.message : 'Nem sikerult betolteni a rendelest.');
        }
    };

    const bindDetailsButtons = function () {
        tableBody.querySelectorAll('.js-order-details').forEach(function (button) {
            button.addEventListener('click', function () {
                const orderId = Number(button.getAttribute('data-order-id') || 0);
                if (orderId > 0) {
                    void handleDetailsClick(orderId);
                }
            });
        });
    };

    const resetCreateJobModal = function () {
        createJobPendingId = 0;
        if (createJobLoading) {
            createJobLoading.classList.add('d-none');
        }
        if (createJobError) {
            createJobError.classList.add('d-none');
            createJobError.textContent = '';
        }
        if (createJobSummary) {
            createJobSummary.textContent = '';
        }
        if (createJobResult) {
            createJobResult.classList.add('d-none');
            createJobResult.innerHTML = '';
        }
        if (createJobConfirm) {
            createJobConfirm.classList.add('d-none');
            createJobConfirm.disabled = false;
        }
    };

    const openCreateJobModal = async function (orderId) {
        if (!createJobModal || orderId <= 0) {
            return;
        }

        resetCreateJobModal();
        createJobPendingId = orderId;
        if (createJobLoading) {
            createJobLoading.classList.remove('d-none');
        }
        createJobModal.show();

        try {
            const response = await fetch(ordersBaseUrl + '/' + String(orderId) + '/production-job-preview', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload && payload.message ? String(payload.message) : 'Preview failed');
            }

            const msg = payload.user_message ? String(payload.user_message) : '';
            const preview = payload.preview || {};
            if (createJobSummary) {
                createJobSummary.textContent = msg;
            }
            if (createJobLoading) {
                createJobLoading.classList.add('d-none');
            }

            if (preview.can_create && createJobConfirm) {
                createJobConfirm.classList.remove('d-none');
            }
        } catch (error) {
            if (createJobLoading) {
                createJobLoading.classList.add('d-none');
            }
            if (createJobError) {
                createJobError.textContent = error instanceof Error ? error.message : 'Error';
                createJobError.classList.remove('d-none');
            }
        }
    };

    const bindCreateJobButtons = function () {
        tableBody.querySelectorAll('.js-order-create-job').forEach(function (button) {
            button.addEventListener('click', function () {
                const orderId = Number(button.getAttribute('data-order-id') || 0);
                if (orderId > 0) {
                    void openCreateJobModal(orderId);
                }
            });
        });
    };

    if (createJobConfirm) {
        createJobConfirm.addEventListener('click', async function () {
            const orderId = createJobPendingId;
            if (orderId <= 0) {
                return;
            }

            createJobConfirm.disabled = true;
            if (createJobError) {
                createJobError.classList.add('d-none');
            }
            if (createJobResult) {
                createJobResult.classList.add('d-none');
            }

            try {
                const response = await fetch(ordersBaseUrl + '/' + String(orderId) + '/production-job', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                const payload = await response.json();
                if (!response.ok || !payload.success) {
                    throw new Error(payload && payload.message ? String(payload.message) : 'Create failed');
                }

                const jobsList = Array.isArray(payload.jobs) ? payload.jobs : [];
                const job = payload.job || jobsList[0] || {};
                const note = payload.assignment_note ? String(payload.assignment_note) : '';
                const jobId = Number(job.id || 0);
                const jobLines = jobsList.map(function (j) {
                    const jid = Number(j.id || 0);
                    const st = j.status ? String(j.status) : '';
                    if (jid <= 0) {
                        return '';
                    }
                    return 'Job #' + String(jid) + (st ? (' · ' + escapeHtml(st)) : '');
                }).filter(Boolean);
                const lines = [
                    escapeHtml(String(payload.message || '')),
                    jobLines.length > 0 ? jobLines.join('<br>') : (jobId > 0 ? ('Job #' + String(jobId)) : ''),
                    note ? escapeHtml(note) : '',
                    '<a class="alert-link" href="' + escapeHtml(jobsPageUrl) + '">' + escapeHtml(jobsPageUrl) + '</a>',
                ].filter(Boolean).join('<br>');

                if (createJobResult) {
                    createJobResult.innerHTML = lines;
                    createJobResult.classList.remove('d-none');
                }
                createJobConfirm.classList.add('d-none');
            } catch (error) {
                if (createJobError) {
                    createJobError.textContent = error instanceof Error ? error.message : 'Error';
                    createJobError.classList.remove('d-none');
                }
                createJobConfirm.disabled = false;
            }
        });
    }

    if (createJobModalElement) {
        createJobModalElement.addEventListener('hidden.bs.modal', function () {
            resetCreateJobModal();
        });
    }

    const buildQueryString = function () {
        const filters = getNormalizedFilters();
        const params = new URLSearchParams();

        Object.keys(filters).forEach(function (key) {
            const value = String(filters[key] || '').trim();
            if (value !== '') {
                params.set(key, value);
            }
        });

        return params.toString();
    };

    const refreshOrders = async function (requestUrl) {
        const queryString = buildQueryString();
        const response = await fetch(requestUrl + (queryString !== '' ? ('?' + queryString) : ''), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            cache: 'no-store',
        });

        if (!response.ok) {
            return;
        }

        const payload = await response.json();
        renderRows(payload.orders || []);
        lastSyncTime.textContent = payload.last_received_at || 'No data yet';
    };

    const handleSyncClick = async function () {
        try {
            await refreshOrders(syncUrl);
        } catch (error) {
            // Keep current UI state when sync fails.
        }
    };

    const handlePolling = async function () {
        try {
            await refreshOrders(statusUrl);
        } catch (error) {
            // Keep current UI state when polling fails.
        }
    };

    const handleFilterChange = function () {
        void refreshOrders(statusUrl);
    };

    if (syncButton) {
        syncButton.addEventListener('click', handleSyncClick);
    }
    if (refreshButton) {
        refreshButton.addEventListener('click', handleSyncClick);
    }
    if (searchFilterInput) {
        searchFilterInput.addEventListener('input', handleFilterChange);
    }
    if (statusFilterSelect) {
        statusFilterSelect.addEventListener('change', handleFilterChange);
    }
    if (dateFromFilterInput) {
        dateFromFilterInput.addEventListener('change', handleFilterChange);
    }
    if (dateToFilterInput) {
        dateToFilterInput.addEventListener('change', handleFilterChange);
    }
    if (resetFiltersButton) {
        resetFiltersButton.addEventListener('click', function () {
            if (searchFilterInput) {
                searchFilterInput.value = '';
            }
            if (statusFilterSelect) {
                statusFilterSelect.value = '';
            }
            if (dateFromFilterInput) {
                dateFromFilterInput.value = '';
            }
            if (dateToFilterInput) {
                dateToFilterInput.value = '';
            }
            sortState.sortBy = '';
            sortState.direction = 'desc';
            renderSortIcons();
            void refreshOrders(statusUrl);
        });
    }

    sortHeaders.forEach(function (header) {
        header.addEventListener('click', function () {
            const nextSortBy = header.getAttribute('data-sort-by') || '';
            if (nextSortBy === '') {
                return;
            }

            if (sortState.sortBy === nextSortBy) {
                sortState.direction = sortState.direction === 'asc' ? 'desc' : 'asc';
            } else {
                sortState.sortBy = nextSortBy;
                sortState.direction = 'asc';
            }

            renderSortIcons();
            void refreshOrders(statusUrl);
        });
    });

    handlePolling();
    renderSortIcons();
    bindDetailsButtons();
    bindCreateJobButtons();
    window.setInterval(handlePolling, pollIntervalMs);
});
</script>
<?= $this->endSection() ?>
