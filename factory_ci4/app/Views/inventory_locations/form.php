<?= $this->extend('layout/main') ?>

<?php
$isEdit = (bool) ($isEdit ?? false);
$location = is_array($location ?? null) ? $location : [];
$authUserId = (int) ($authUserId ?? 0);
$formTitle = $isEdit ? (lang('App.inventory_location_edit_title') ?: 'Edit Location') : (lang('App.inventory_location_create_title') ?: 'Create Location');
$formAction = $isEdit
    ? base_url('inventory-locations/update/' . (int) ($location['id'] ?? 0))
    : base_url('inventory-locations/store');
?>

<?= $this->section('page_title') ?><?= esc($formTitle) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= esc($formAction) ?>">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= esc($formTitle) ?></h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-12">
                    <div class="form-floating">
                        <input
                            type="text"
                            class="form-control"
                            id="name"
                            name="name"
                            placeholder=" "
                            value="<?= esc(old('name', (string) ($location['name'] ?? ''))) ?>"
                            required
                        >
                        <label for="name">Name</label>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-floating">
                        <input
                            type="text"
                            class="form-control"
                            id="address"
                            name="address"
                            placeholder=" "
                            value="<?= esc(old('address', (string) ($location['address'] ?? ''))) ?>"
                        >
                        <label for="address">Address</label>
                    </div>
                </div>
                <div class="col-md-12">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea
                        class="form-control"
                        id="notes"
                        name="notes"
                        rows="4"
                        placeholder="Optional notes"
                    ><?= esc(old('notes', (string) ($location['notes'] ?? ''))) ?></textarea>
                </div>
                <div class="col-md-12">
                    <label for="user_id" class="form-label">Responsible User</label>
                    <?php $selectedUserId = (int) old('user_id', (int) ($location['user_id'] ?? ($isEdit ? 0 : $authUserId))); ?>
                    <select id="user_id" name="user_id" class="form-select">
                        <option value="">Select responsible user</option>
                        <?php foreach (($users ?? []) as $user): ?>
                            <?php $userId = (int) ($user['id'] ?? 0); ?>
                            <?php if ($userId <= 0) {
                                continue;
                            } ?>
                            <?php $userName = trim((string) ($user['name'] ?? '')); ?>
                            <option value="<?= $userId ?>" <?= $selectedUserId === $userId ? 'selected' : '' ?>>
                                <?= esc($userName !== '' ? $userName : ('User #' . $userId)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= base_url('inventory-locations') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? lang('App.actions_update') : lang('App.actions_save') ?>
            </button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
