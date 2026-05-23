<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.users_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$roleBadge = [
    'admin' => 'bg-red-lt text-red',
    'operator' => 'bg-blue-lt text-blue',
    'warehouse' => 'bg-green-lt text-green',
];
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('warning')): ?>
    <div class="alert alert-warning" role="alert"><?= esc(session()->getFlashdata('warning')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= lang('App.users_list') ?></h3>
        <a href="<?= base_url('users/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-user-plus me-1"></i><?= lang('App.users_add_new') ?>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th><?= lang('App.users_user') ?></th>
                    <th><?= lang('App.users_role') ?></th>
                    <th><?= lang('App.users_status') ?></th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $name = trim((string) ($user['name'] ?? ''));
                    $displayName = $name !== '' ? $name : 'User';
                    $label = $name !== '' ? $name : (strstr((string) $user['email'], '@', true) ?: (string) $user['email']);
                    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($label) . '&background=1f2937&color=ffffff&rounded=true';
                    $role = (string) ($user['role'] ?? 'operator');
                    $isSystemAdmin = (int) ($user['id'] ?? 0) === 1;
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex py-1 align-items-center">
                                <span class="avatar me-2" style="background-image: url('<?= esc($avatarUrl) ?>')"></span>
                                <div class="flex-fill">
                                    <div class="font-weight-medium"><?= esc($displayName) ?></div>
                                    <div class="text-secondary"><?= esc($user['email']) ?></div>
                                    <div class="text-secondary"><?= lang('App.users_id') ?>: #<?= esc((string) $user['id']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= esc($roleBadge[$role] ?? 'bg-secondary-lt text-secondary') ?>">
                                <?= esc(lang('App.users_role_' . $role)) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($user['is_active'])): ?>
                                <span class="badge bg-green-lt text-green"><?= lang('App.users_active') ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary-lt text-secondary"><?= lang('App.users_inactive') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="<?= base_url('users/edit/' . $user['id']) ?>" class="btn btn-outline-secondary btn-icon btn-sm" title="<?= esc(lang('App.actions_edit'), 'attr') ?>" aria-label="<?= esc(lang('App.actions_edit'), 'attr') ?>"><i class="ti ti-pencil"></i></a>
                                <?php if ($isSystemAdmin): ?>
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-icon btn-sm opacity-50"
                                        title="System Admin cannot be deleted"
                                        disabled
                                        aria-disabled="true"
                                    >
                                        <i class="ti ti-lock"></i>
                                    </button>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger btn-icon btn-sm js-delete-user"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteUserModal"
                                        data-delete-url="<?= esc(base_url('users/delete/' . $user['id'])) ?>"
                                        data-user-email="<?= esc($user['email']) ?>"
                                        title="<?= esc(lang('App.actions_delete'), 'attr') ?>"
                                        aria-label="<?= esc(lang('App.actions_delete'), 'attr') ?>"
                                    >
                                        <i class="ti ti-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal modal-blur fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= lang('App.users_delete_confirm_title') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary mb-2"><?= lang('App.users_delete_confirm_text') ?></p>
                <p class="mb-0"><strong id="delete-user-email">-</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= lang('App.actions_cancel') ?></button>
                <a href="#" id="delete-user-link" class="btn btn-danger"><?= lang('App.actions_delete') ?></a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('deleteUserModal');
    if (!modal) return;

    const emailTarget = document.getElementById('delete-user-email');
    const deleteLink = document.getElementById('delete-user-link');

    document.querySelectorAll('.js-delete-user').forEach(function (button) {
        button.addEventListener('click', function () {
            emailTarget.textContent = button.getAttribute('data-user-email') || '-';
            deleteLink.setAttribute('href', button.getAttribute('data-delete-url') || '#');
        });
    });
});
</script>
<?= $this->endSection() ?>
