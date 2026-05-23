<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.users_edit_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form method="post" action="<?= base_url('users/update/' . $user['id']) ?>">
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title"><?= lang('App.users_card_account') ?></h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" id="name" name="name" class="form-control" placeholder=" " value="<?= esc(old('name', $user['name'] ?? '')) ?>" required>
                                <label for="name"><?= lang('App.users_full_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="email" id="email" name="email" class="form-control" placeholder=" " value="<?= esc(old('email', $user['email'])) ?>" required>
                                <label for="email"><?= lang('App.users_email') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="role" class="form-label"><?= lang('App.users_role') ?></label>
                            <select id="role" name="role" class="form-select" required>
                                <?php $selectedRole = old('role', $user['role']); ?>
                                <option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>><?= lang('App.users_role_admin') ?></option>
                                <option value="operator" <?= $selectedRole === 'operator' ? 'selected' : '' ?>><?= lang('App.users_role_operator') ?></option>
                                <option value="warehouse" <?= $selectedRole === 'warehouse' ? 'selected' : '' ?>><?= lang('App.users_role_warehouse') ?></option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-check form-switch">
                                <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" <?= old('is_active', (string) $user['is_active']) ? 'checked' : '' ?>>
                                <span class="form-check-label"><?= lang('App.users_is_active') ?></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title"><?= lang('App.users_card_security') ?></h3>
                </div>
                <div class="card-body">
                    <div class="form-floating mb-3">
                        <input type="password" id="new_password" name="new_password" class="form-control" placeholder=" ">
                        <label for="new_password"><?= lang('App.users_new_password') ?></label>
                    </div>
                    <p class="text-secondary mb-0"><?= lang('App.users_password_hint') ?></p>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex gap-2 justify-content-end">
                <a href="<?= base_url('users') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.actions_update') ?></button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
