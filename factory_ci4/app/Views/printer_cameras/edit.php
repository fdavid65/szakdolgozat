<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.cameras_edit_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<form method="post" action="<?= base_url('cameras/update/' . (int) $camera['id']) ?>">
    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.card_basic_data') ?></h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="name" name="name" class="form-control" placeholder=" " value="<?= esc(old('name', $camera['name'] ?? '')) ?>" required>
                                <label for="name">Camera Name</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="printer_id"><?= lang('App.cameras_related_printer') ?></label>
                            <select id="printer_id" name="printer_id" class="form-select">
                                <option value="">No related printer</option>
                                <?php foreach ($printers as $printer): ?>
                                    <option value="<?= (int) $printer['id'] ?>" <?= (int) old('printer_id', $camera['printer_id'] ?? 0) === (int) $printer['id'] ? 'selected' : '' ?>>
                                        <?= esc((string) $printer['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="camera_type" name="camera_type" class="form-control" placeholder=" " value="<?= esc(old('camera_type', $camera['camera_type'] ?? 'External')) ?>">
                                <label for="camera_type"><?= lang('App.cameras_type') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="serial" name="serial" class="form-control" placeholder=" " value="<?= esc(old('serial', $camera['serial'] ?? '')) ?>">
                                <label for="serial">Serial (optional)</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="ip" name="ip" class="form-control" placeholder=" " value="<?= esc(old('ip', $camera['ip'] ?? '')) ?>" required>
                                <label for="ip">Camera IP Address</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="username" name="username" class="form-control" placeholder=" " value="<?= esc(old('username', $camera['username'] ?? '')) ?>" required>
                                <label for="username">Username</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="password" id="password" name="password" class="form-control" placeholder=" " value="<?= esc(old('password', $camera['password'] ?? '')) ?>" required>
                                <label for="password">Password</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-check form-switch">
                                <input type="checkbox" id="is_enabled" name="is_enabled" value="1" class="form-check-input" <?= old('is_enabled', $camera['is_enabled'] ?? 0) ? 'checked' : '' ?>>
                                <span class="form-check-label" for="is_enabled"><?= lang('App.cameras_status') ?></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex gap-2 justify-content-end">
                <a href="<?= base_url('cameras') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.actions_update') ?></button>
            </div>
        </div>
    </div>
</form>

<?= $this->endSection() ?>
