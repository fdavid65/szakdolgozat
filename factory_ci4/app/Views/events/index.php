<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.events_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= base_url('events') ?>" class="row g-2 align-items-end" data-auto-filter="true" data-auto-filter-debounce="300">
            <div class="col-12 col-md-3">
                <label class="form-label" for="type-filter"><?= lang('App.events_filter_type') ?></label>
                <select id="type-filter" name="type" class="form-select">
                    <option value=""><?= lang('App.events_filter_all') ?></option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= esc($type) ?>" <?= $selectedType === $type ? 'selected' : '' ?>><?= esc(strtoupper($type)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="level-filter"><?= lang('App.events_filter_level') ?></label>
                <select id="level-filter" name="level" class="form-select">
                    <option value=""><?= lang('App.events_filter_all') ?></option>
                    <?php foreach ($levels as $lvl): ?>
                        <option value="<?= esc($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>><?= esc($lvl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="q-filter"><?= lang('App.events_filter_search') ?></label>
                <input
                    type="text"
                    id="q-filter"
                    name="q"
                    value="<?= esc((string) ($searchTerm ?? '')) ?>"
                    class="form-control"
                    placeholder="<?= esc(lang('App.events_filter_search')) ?>"
                >
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="from-filter"><?= lang('App.events_filter_from') ?></label>
                <input
                    type="date"
                    id="from-filter"
                    name="from"
                    value="<?= esc((string) ($fromDate ?? '')) ?>"
                    class="form-control"
                >
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="to-filter"><?= lang('App.events_filter_to') ?></label>
                <input
                    type="date"
                    id="to-filter"
                    name="to"
                    value="<?= esc((string) ($toDate ?? '')) ?>"
                    class="form-control"
                >
            </div>
            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-primary me-2"><?= lang('App.events_filter_apply') ?></button>
                <a href="<?= base_url('events') ?>" class="btn btn-outline-secondary"><?= lang('App.events_filter_reset') ?></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th><?= lang('App.events_col_time') ?></th>
                    <th><?= lang('App.events_col_level') ?></th>
                    <th><?= lang('App.events_col_type') ?></th>
                    <th><?= lang('App.events_col_operation_code') ?></th>
                    <th><?= lang('App.events_col_message') ?></th>
                    <th><?= lang('App.events_col_user') ?></th>
                    <th class="w-1"><?= lang('App.events_col_payload') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4"><?= lang('App.events_empty') ?></td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($events as $event): ?>
                    <?php
                    $level = strtoupper((string) ($event['level'] ?? 'INFO'));
                    $badgeClass = 'bg-blue-lt text-blue';
                    if ($level === 'WARN') {
                        $badgeClass = 'bg-orange-lt text-orange';
                    } elseif ($level === 'ERROR') {
                        $badgeClass = 'bg-red-lt text-red';
                    }

                    $payload = (string) ($event['payload_json'] ?? '');
                    $payloadPretty = '';
                    if ($payload !== '') {
                        $decoded = json_decode($payload, true);
                        $payloadPretty = $decoded !== null
                            ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                            : $payload;
                    }

                    $userLabel = trim((string) ($event['actor_name'] ?? ''));
                    if ($userLabel === '') {
                        $userLabel = (string) ($event['actor_email'] ?? '-');
                    }
                    if ($userLabel === '') {
                        $userLabel = '-';
                    }
                    ?>
                    <tr>
                        <td><?= esc((string) ($event['created_at'] ?? '-')) ?></td>
                        <td><span class="badge <?= esc($badgeClass) ?>"><?= esc($level) ?></span></td>
                        <td><?= esc((string) ($event['entity_type'] ?? '-')) ?></td>
                        <td><code><?= esc((string) ($event['code'] ?? '-')) ?></code></td>
                        <td><?= esc((string) ($event['message'] ?? '-')) ?></td>
                        <td><?= esc($userLabel) ?></td>
                        <td>
                            <?php if ($payloadPretty !== ''): ?>
                                <?php $modalId = 'payload-' . (int) ($event['id'] ?? 0) . '-' . uniqid(); ?>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#<?= esc($modalId) ?>">
                                    <?= lang('App.events_view_payload') ?>
                                </button>

                                <div class="modal modal-blur fade" id="<?= esc($modalId) ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= lang('App.events_payload_title') ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <pre class="mb-0" style="white-space: pre-wrap;"><code><?= esc($payloadPretty) ?></code></pre>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <span class="text-secondary">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="<?= base_url('assets/js/auto-filter.js') ?>"></script>
<?= $this->endSection() ?>
