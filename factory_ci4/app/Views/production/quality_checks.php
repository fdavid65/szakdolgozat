<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.quality_checks_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0" style="font-family: 'Poppins', sans-serif;"><?= lang('App.quality_awaiting_title') ?></h3>
            </div>
            <?php $pending = $pendingItems ?? []; ?>
            <?php if (empty($pending)): ?>
                <div class="card-body">
                    <div class="alert alert-info mb-0" role="alert">
                        <?= lang('App.quality_no_pending') ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th><?= lang('App.production_job_id') ?></th>
                                <th><?= lang('App.quality_item_name') ?></th>
                                <th><?= lang('App.orders_item_qty') ?></th>
                                <th class="w-1"><?= lang('App.quality_action') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending as $item): ?>
                                <?php
                                $productionJobItemId = (int) ($item['id'] ?? 0);
                                $itemId = $productionJobItemId;
                                $jobId = (int) ($item['job_id'] ?? 0);
                                $orderId = (int) ($item['order_id'] ?? 0);
                                $productName = (string) ($item['product_name'] ?? lang('App.quality_item'));
                                $qty = (int) ($item['quantity'] ?? 1);
                                $modalId = 'qcInspectModal' . $itemId;
                                ?>
                                <tr>
                                    <td><span class="text-muted">#</span><?= $jobId ?></td>
                                    <td>
                                        <div class="fw-medium"><?= esc($productName) ?></div>
                                        <?php if ($orderId > 0): ?>
                                            <div class="text-secondary small"><?= lang('App.quality_order') ?> #<?= $orderId ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $qty ?></td>
                                    <td>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#<?= esc($modalId, 'attr') ?>"
                                        >
                                            <?= lang('App.quality_inspect') ?>
                                        </button>

                                        <div class="modal modal-blur fade" id="<?= esc($modalId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc($modalId, 'attr') ?>Label" aria-hidden="true">
                                            <div class="modal-dialog modal-md modal-dialog-centered" role="document">
                                                <div class="modal-content">
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="<?= esc($modalId, 'attr') ?>Label"><?= lang('App.quality_check_title') ?></h5>
                                                    </div>
                                                    <form method="post" action="<?= base_url('quality-checks/store') ?>">
                                                        <?php if (function_exists('csrf_field')): ?>
                                                            <?= csrf_field() ?>
                                                        <?php endif; ?>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="item_id" value="<?= $productionJobItemId ?>">
                                                            <dl class="row mb-3 small">
                                                                <dt class="col-5 text-secondary"><?= lang('App.production_job_id') ?></dt>
                                                                <dd class="col-7 mb-2">#<?= $jobId ?></dd>
                                                                <dt class="col-5 text-secondary"><?= lang('App.quality_order') ?></dt>
                                                                <dd class="col-7 mb-2"><?= $orderId > 0 ? '#' . $orderId : '—' ?></dd>
                                                                <dt class="col-5 text-secondary"><?= lang('App.quality_item_name') ?></dt>
                                                                <dd class="col-7 mb-2"><?= esc($productName) ?></dd>
                                                                <dt class="col-5 text-secondary"><?= lang('App.orders_item_qty') ?></dt>
                                                                <dd class="col-7 mb-0"><?= $qty ?></dd>
                                                            </dl>

                                                            <label class="form-label"><?= lang('App.quality_status') ?></label>
                                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                                <input type="radio" class="btn-check" name="qc_status" id="qcPass<?= $itemId ?>" value="PASSED" required autocomplete="off">
                                                                <label class="btn btn-outline-success" for="qcPass<?= $itemId ?>"><?= lang('App.quality_status_pass') ?></label>
                                                                <input type="radio" class="btn-check" name="qc_status" id="qcFail<?= $itemId ?>" value="FAILED" autocomplete="off">
                                                                <label class="btn btn-outline-danger" for="qcFail<?= $itemId ?>"><?= lang('App.quality_status_fail') ?></label>
                                                            </div>

                                                            <div class="mb-0">
                                                                <label class="form-label" for="qcNotes<?= $itemId ?>"><?= lang('App.quality_notes_optional') ?></label>
                                                                <textarea id="qcNotes<?= $itemId ?>" name="qc_notes" class="form-control" rows="3" placeholder="<?= esc(lang('App.quality_notes_placeholder')) ?>"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal"><?= lang('App.actions_cancel') ?></button>
                                                            <button type="submit" class="btn btn-primary"><?= lang('App.quality_submit_inspection') ?></button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0" style="font-family: 'Poppins', sans-serif;"><?= lang('App.quality_history_title') ?></h3>
            </div>
            <div class="card-body border-bottom">
                <form method="get" action="<?= base_url('quality-checks') ?>" class="row g-2 align-items-end" data-auto-filter="true" data-auto-filter-debounce="300">
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="qc-status-filter"><?= lang('App.quality_filter_status') ?></label>
                        <select id="qc-status-filter" name="status" class="form-select">
                            <?php foreach ($statusOptions ?? [] as $value => $label): ?>
                                <option value="<?= esc($value) ?>" <?= (string) ($filters['status'] ?? '') === (string) $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="qc-q-filter"><?= lang('App.quality_filter_search') ?></label>
                        <input type="text" id="qc-q-filter" name="q" value="<?= esc((string) ($filters['q'] ?? '')) ?>" class="form-control" placeholder="<?= esc(lang('App.quality_filter_search')) ?>">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="qc-checked-by-filter"><?= lang('App.quality_filter_checked_by') ?></label>
                        <select id="qc-checked-by-filter" name="checked_by" class="form-select">
                            <?php foreach ($checkedByOptions ?? [] as $value => $label): ?>
                                <option value="<?= esc($value) ?>" <?= (string) ($filters['checked_by'] ?? '') === (string) $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="qc-from-filter"><?= lang('App.quality_filter_from') ?></label>
                        <input type="date" id="qc-from-filter" name="from" value="<?= esc((string) ($filters['from'] ?? '')) ?>" class="form-control">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="qc-to-filter"><?= lang('App.quality_filter_to') ?></label>
                        <input type="date" id="qc-to-filter" name="to" value="<?= esc((string) ($filters['to'] ?? '')) ?>" class="form-control">
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label" for="qc-sort-filter"><?= lang('App.quality_filter_sort') ?></label>
                        <select id="qc-sort-filter" name="sort" class="form-select">
                            <?php foreach ($sortOptions ?? [] as $value => $label): ?>
                                <option value="<?= esc($value) ?>" <?= (string) ($filters['sort'] ?? 'newest') === (string) $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-auto">
                        <a href="<?= base_url('quality-checks') ?>" class="btn btn-outline-secondary"><?= lang('App.orders_filter_reset') ?></a>
                    </div>
                </form>
            </div>
            <?php if (! empty($history)): ?>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th><?= lang('App.quality_order') ?></th>
                            <th><?= lang('App.quality_customer') ?></th>
                            <th><?= lang('App.quality_item_name') ?></th>
                            <th><?= lang('App.quality_result') ?></th>
                            <th><?= lang('App.quality_checked_by') ?></th>
                            <th><?= lang('App.quality_checked_at') ?></th>
                            <th><?= lang('App.quality_notes') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $item): ?>
                            <tr>
                                <td>#<?= (int) ($item['order_id'] ?? 0) ?></td>
                                <td><?= esc((string) ($item['customer_name'] ?? '-')) ?></td>
                                <td>
                                    <span class="text-truncate">
                                        <?= esc((string) ($item['product_name'] ?? 'Item')) ?> (<?= esc((string) ($item['material_type'] ?? '-')) ?>)
                                    </span>
                                </td>
                                <td>
                                    <?php $qcStatus = strtoupper((string) ($item['qc_status'] ?? '')); ?>
                                    <span class="badge <?= $qcStatus === 'PASSED' ? 'bg-green-lt text-green' : 'bg-red-lt text-red' ?>">
                                        <?= esc($qcStatus) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $checkedBy = trim((string) ($item['checked_user_name'] ?? ''));
                                    if ($checkedBy === '') {
                                        $checkedBy = trim((string) ($item['checked_user_email'] ?? ''));
                                    }
                                    if ($checkedBy === '') {
                                        $checkedBy = trim((string) ($item['qc_checked_by_name'] ?? ''));
                                    }
                                    ?>
                                    <?= esc($checkedBy !== '' ? $checkedBy : '-') ?>
                                </td>
                                <td>
                                    <?php if ($item['qc_checked_at'] ?? null): ?>
                                        <?= date('Y-m-d H:i', strtotime((string) $item['qc_checked_at'])) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?= esc((string) ($item['qc_notes'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="card-body">
                <p class="text-center text-secondary py-4 mb-0"><?= lang('App.quality_no_history') ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/js/auto-filter.js') ?>"></script>
<?= $this->endSection() ?>
