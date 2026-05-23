<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?>Materials<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert"><?= esc((string) session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc((string) session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="font-family: 'Poppins', sans-serif;">Materials</h3>
        <a href="<?= base_url('materials/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-plus me-1"></i>New Material
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Brand</th>
                    <th>Product Name</th>
                    <th>Type</th>
                    <th>Weight (grams)</th>
                    <th>Color Name</th>
                    <th>Color Preview</th>
                    <th class="w-1">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($materials)): ?>
                    <?php foreach ($materials as $material): ?>
                        <?php
                        $hex = trim((string) ($material['color_hex'] ?? ''));
                        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
                            $hex = '#6b7280';
                        }
                        ?>
                        <tr>
                            <td><?= esc((string) ($material['brand'] ?? '')) ?></td>
                            <td><?= esc((string) ($material['product_name'] ?? '')) ?></td>
                            <td><span class="badge bg-azure-lt text-azure"><?= esc((string) ($material['type'] ?? '')) ?></span></td>
                            <td><?= esc((string) ($material['weight_grams'] ?? 0)) ?></td>
                            <td><?= esc((string) ($material['color_name'] ?? '-')) ?></td>
                            <td>
                                <span style="width:14px;height:14px;border-radius:50%;display:inline-block;background:<?= esc($hex) ?>;border:1px solid rgba(255,255,255,.2);" title="<?= esc($hex) ?>"></span>
                                <code class="ms-2"><?= esc($hex) ?></code>
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="<?= base_url('materials/edit/' . (int) ($material['id'] ?? 0)) ?>" class="btn btn-outline-secondary btn-icon btn-sm" title="Edit" aria-label="Edit"><i class="ti ti-pencil"></i></a>
                                    <form method="post" action="<?= base_url('materials/delete') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) ($material['id'] ?? 0) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-icon btn-sm" onclick="return confirm('Delete this material?');" title="Delete" aria-label="Delete"><i class="ti ti-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">No materials yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
