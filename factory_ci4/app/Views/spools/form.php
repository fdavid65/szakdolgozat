<?= $this->extend('layout/main') ?>

<?php
$isEdit = is_array($spool ?? null);
$pageTitle = $isEdit ? 'Edit Spool' : 'New Spool';
$submitAction = $isEdit
    ? base_url('spools/update/' . (int) ($spool['id'] ?? 0))
    : base_url('spools/store');
?>

<?= $this->section('page_title') ?><?= esc($pageTitle) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc((string) session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form method="post" action="<?= esc($submitAction) ?>">
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= esc($pageTitle) ?></h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="material_id">Material</label>
                    <select class="form-select" id="material_id" name="material_id" required>
                        <option value="">Select material</option>
                        <?php foreach (($materials ?? []) as $material): ?>
                            <?php
                            $materialId = (int) ($material['id'] ?? 0);
                            $selectedMaterialId = (int) (old('material_id', (string) ($spool['material_id'] ?? 0)));
                            $materialLabel = trim((string) (($material['brand'] ?? '') . ' ' . ($material['product_name'] ?? '')));
                            ?>
                            <option value="<?= $materialId ?>" <?= $selectedMaterialId === $materialId ? 'selected' : '' ?>>
                                <?= esc($materialLabel !== '' ? $materialLabel : ('Material #' . $materialId)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="location_id">Location</label>
                    <select class="form-select" id="location_id" name="location_id" required>
                        <option value="">Select location</option>
                        <?php foreach (($locations ?? []) as $location): ?>
                            <?php
                            $locationId = (int) ($location['id'] ?? 0);
                            $selectedLocationId = (int) (old('location_id', (string) ($spool['location_id'] ?? 0)));
                            ?>
                            <option value="<?= $locationId ?>" <?= $selectedLocationId === $locationId ? 'selected' : '' ?>>
                                <?= esc((string) (($location['name'] ?? '') !== '' ? $location['name'] : ('Location #' . $locationId))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <?php foreach (($statusOptions ?? []) as $statusOption): ?>
                            <?php $selectedStatus = strtoupper((string) old('status', (string) ($spool['status'] ?? 'FULL'))); ?>
                            <option value="<?= esc((string) $statusOption) ?>" <?= $selectedStatus === $statusOption ? 'selected' : '' ?>>
                                <?= esc((string) $statusOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="4" placeholder="Optional notes"><?= esc((string) old('notes', (string) ($spool['notes'] ?? ''))) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= base_url('spools') ?>" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Spool</button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
