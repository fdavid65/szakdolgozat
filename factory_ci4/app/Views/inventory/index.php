<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.inventory_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="font-family: 'Poppins', sans-serif;"><?= lang('App.inventory_items_title') ?></h3>
        <a href="<?= base_url('inventory/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-plus me-1"></i><?= lang('App.inventory_add_item') ?>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th><?= lang('App.inventory_sku') ?></th>
                    <th><?= lang('App.inventory_item_name') ?></th>
                    <th><?= lang('App.inventory_category') ?></th>
                    <th><?= lang('App.inventory_stock_total') ?></th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (! empty($items)): ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><code><?= esc((string) ($item['sku'] ?? '')) ?></code></td>
                            <td><?= esc((string) ($item['name'] ?? '')) ?></td>
                            <td><span class="badge bg-azure-lt text-azure"><?= esc((string) ($item['category'] ?? '-')) ?></span></td>
                            <td><?= number_format((float) ($item['total_quantity'] ?? 0), 2, ',', ' ') ?></td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="<?= base_url('inventory/edit/' . (int) $item['id']) ?>" class="btn btn-outline-secondary btn-sm"><?= lang('App.actions_edit') ?></a>
                                    <a href="<?= base_url('inventory/delete/' . (int) $item['id']) ?>" class="btn btn-outline-danger btn-sm"><?= lang('App.actions_delete') ?></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4"><?= lang('App.inventory_empty') ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
