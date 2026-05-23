<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.users_create_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form method="post" action="<?= base_url('users/store') ?>">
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
                                <input type="text" id="name" name="name" class="form-control" placeholder=" " value="<?= esc(old('name')) ?>" required>
                                <label for="name"><?= lang('App.users_full_name') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="email" id="email" name="email" class="form-control" placeholder=" " value="<?= esc(old('email')) ?>" required>
                                <label for="email"><?= lang('App.users_email') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="role" class="form-label"><?= lang('App.users_role') ?></label>
                            <select id="role" name="role" class="form-select" required>
                                <option value="admin" <?= old('role') === 'admin' ? 'selected' : '' ?>><?= lang('App.users_role_admin') ?></option>
                                <option value="operator" <?= old('role') === 'operator' ? 'selected' : '' ?>><?= lang('App.users_role_operator') ?></option>
                                <option value="warehouse" <?= old('role') === 'warehouse' ? 'selected' : '' ?>><?= lang('App.users_role_warehouse') ?></option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-check form-switch">
                                <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" <?= old('is_active') ? 'checked' : '' ?>>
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
                    <h3 class="card-title"><?= lang('App.users_card_notification') ?></h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-3" role="alert">
                        <div class="d-flex">
                            <div><i class="ti ti-mail"></i></div>
                            <div class="ms-2"><?= lang('App.users_email_notice') ?></div>
                        </div>
                    </div>
                    <p class="text-secondary mb-0"><?= lang('App.users_email_sending') ?></p>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex gap-2 justify-content-end">
                <a href="<?= base_url('users') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.actions_save') ?></button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
