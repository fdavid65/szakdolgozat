<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.profile_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form method="post" action="<?= base_url('profile') ?>">
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title"><?= lang('App.profile_settings') ?></h3>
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
                                <input type="email" id="email" class="form-control" placeholder=" " value="<?= esc($user['email']) ?>" disabled>
                                <label for="email"><?= lang('App.users_email') ?></label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label"><?= lang('App.users_role') ?></label>
                            <input type="text" class="form-control" value="<?= esc(lang('App.users_role_' . ($user['role'] ?? 'operator'))) ?>" disabled>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title"><?= lang('App.profile_password_change') ?></h3>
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
                <a href="<?= base_url('dashboard') ?>" class="btn btn-outline-secondary"><?= lang('App.actions_cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= lang('App.profile_save') ?></button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
