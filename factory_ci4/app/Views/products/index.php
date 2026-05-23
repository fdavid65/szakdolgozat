<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.products_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0" style="font-family: 'Poppins', sans-serif;">Products</h3>
        <div class="d-flex gap-2">
            <a href="<?= base_url('products') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="ti ti-package me-1"></i>Products
            </a>
            <button type="button" id="sync-catalog-btn" class="btn btn-primary btn-sm">
                <i class="ti ti-refresh me-1"></i>Sync Catalog
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label" for="product-search-filter">Search (Name/SKU)</label>
                <input type="text" id="product-search-filter" class="form-control" placeholder="Search by product name or SKU">
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" id="product-filter-reset" class="btn btn-outline-secondary">Reset</button>
            </div>
            <div class="col-12 col-md">
                <div id="product-sync-status" class="text-secondary small text-md-end"></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table w-100">
            <thead>
                <tr>
                    <th style="width: 70px;">Image</th>
                    <th>SKU</th>
                    <th>Product Name</th>
                    <th>Price</th>
                    <th>Specification</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="product-table-body">
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">No products in catalog.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $productId = (int) ($product['id'] ?? 0);
                        $productName = (string) ($product['name'] ?? '');
                        $productSku = (string) ($product['sku'] ?? '');
                        $imageUrl = trim((string) ($product['image_url'] ?? ''));
                        $hasSpec = ! empty($product['has_spec']);
                        $specId = (int) ($product['spec_id'] ?? 0);
                        $searchBlob = strtolower($productName . ' ' . $productSku);
                        ?>
                        <tr class="js-product-row" data-search="<?= esc($searchBlob) ?>">
                            <td>
                                <?php if ($imageUrl !== ''): ?>
                                    <button type="button" class="btn btn-link p-0 border-0 js-preview-image" data-image-url="<?= esc($imageUrl) ?>" data-product-name="<?= esc($productName, 'attr') ?>">
                                        <img src="<?= esc($imageUrl) ?>" alt="<?= esc($productName) ?>" width="50" height="50" class="rounded object-fit-cover">
                                    </button>
                                <?php else: ?>
                                    <span class="avatar avatar-sm bg-secondary-lt text-secondary"><i class="ti ti-photo"></i></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-family: 'Courier New', Courier, monospace;"><?= esc($productSku !== '' ? $productSku : '-') ?></td>
                            <td class="fw-semibold"><?= esc($productName) ?></td>
                            <td><?= esc(number_format((float) ($product['price'] ?? 0), 0, '', ' ')) ?> HUF</td>
                            <td>
                                <?php if ($hasSpec && $specId > 0): ?>
                                    <div class="d-inline-flex flex-nowrap gap-1">
                                        <a href="<?= base_url('production-specs/edit/' . $specId) ?>" class="btn btn-outline-primary btn-icon btn-sm" title="Edit Spec" aria-label="Edit Spec">
                                            <i class="ti ti-pencil"></i>
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-success btn-icon btn-sm js-open-print-modal"
                                            data-product-id="<?= $productId ?>"
                                            data-spec-id="<?= $specId ?>"
                                            data-product-name="<?= esc($productName, 'attr') ?>"
                                            title="Print"
                                            aria-label="Print"
                                        >
                                            <i class="ti ti-player-play"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <a href="<?= base_url('production-specs/create/' . $productId) ?>" class="btn btn-warning btn-icon btn-sm" title="Add Spec" aria-label="Add Spec">
                                        <i class="ti ti-alert-triangle"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-info btn-icon btn-sm js-product-details" data-product-id="<?= $productId ?>" title="Details" aria-label="Details">
                                    <i class="ti ti-info-circle"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal modal-blur fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imagePreviewTitle">Product Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="imagePreviewImg" src="" alt="" class="img-fluid rounded" style="max-height: 75vh; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="productDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Product Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="product-details-loading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                </div>
                <div id="product-details-error" class="alert alert-danger d-none" role="alert"></div>
                <div id="product-details-content" class="row g-3 d-none">
                    <div class="col-12 col-md-5">
                        <div class="border rounded p-2 text-center bg-dark">
                            <img id="details-product-image" src="" alt="" class="img-fluid rounded" style="max-height: 260px; object-fit: contain;">
                        </div>
                    </div>
                    <div class="col-12 col-md-7">
                        <h4 id="details-product-name" class="mb-3"></h4>
                        <div class="mb-2"><span class="text-secondary">SKU:</span> <span id="details-product-sku" style="font-family: 'Courier New', Courier, monospace;"></span></div>
                        <div class="mb-2"><span class="text-secondary">Price:</span> <span id="details-product-price"></span></div>
                        <div class="mb-3"><span class="text-secondary">Status:</span> <span id="details-product-status"></span></div>
                        <div>
                            <div class="text-secondary mb-1">Description</div>
                            <div id="details-product-description" class="small"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="preparePrintModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="preparePrintModalTitle">Prepare Print Job</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="print-eligibility-loading" class="text-center py-3 d-none">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                </div>
                <div id="print-eligibility-error" class="alert alert-danger d-none"></div>
                <div id="print-eligibility-content" class="d-none">
                    <div class="mb-3">
                        <label class="form-label" for="print-printer-select">Printer Selection</label>
                        <select id="print-printer-select" class="form-select">
                            <option value="">Select compatible printer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <div class="small text-secondary mb-1">Real-time Material Validation</div>
                        <div id="print-material-status" class="alert alert-secondary mb-0">Select a printer to validate loaded materials.</div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-secondary mb-2">Filament Selection</div>
                        <div id="print-filament-options" class="d-flex flex-wrap gap-2"></div>
                        <div id="print-filament-hint" class="small text-secondary mt-2">Select a filament slot to continue.</div>
                    </div>
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="print-safety-check">
                        <label class="form-check-label" for="print-safety-check">
                            I have verified that the printer bed is empty and clean.
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="dispatch-print-btn" class="btn btn-success" disabled>
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="dispatch-print-spinner" role="status" aria-hidden="true"></span>
                    Start Print
                </button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div id="print-toast" class="toast align-items-center border-0" role="status" aria-live="polite" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="print-toast-message"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('product-table-body');
    const searchInput = document.getElementById('product-search-filter');
    const resetButton = document.getElementById('product-filter-reset');
    const syncButton = document.getElementById('sync-catalog-btn');
    const syncStatus = document.getElementById('product-sync-status');
    const syncUrl = '<?= esc(base_url('products/sync'), 'js') ?>';
    const detailsBaseUrl = '<?= esc(base_url('products/details/'), 'js') ?>';
    const productsUrl = '<?= esc(base_url('products'), 'js') ?>';

    const imagePreviewModalElement = document.getElementById('imagePreviewModal');
    const imagePreviewModal = imagePreviewModalElement && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(imagePreviewModalElement) : null;
    const imagePreviewTitle = document.getElementById('imagePreviewTitle');
    const imagePreviewImg = document.getElementById('imagePreviewImg');

    const productDetailsModalElement = document.getElementById('productDetailsModal');
    const productDetailsModal = productDetailsModalElement && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(productDetailsModalElement) : null;
    const detailsLoading = document.getElementById('product-details-loading');
    const detailsError = document.getElementById('product-details-error');
    const detailsContent = document.getElementById('product-details-content');
    const detailsProductImage = document.getElementById('details-product-image');
    const detailsProductName = document.getElementById('details-product-name');
    const detailsProductSku = document.getElementById('details-product-sku');
    const detailsProductPrice = document.getElementById('details-product-price');
    const detailsProductStatus = document.getElementById('details-product-status');
    const detailsProductDescription = document.getElementById('details-product-description');
    const printModalElement = document.getElementById('preparePrintModal');
    const printModal = printModalElement && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(printModalElement) : null;
    const printModalTitle = document.getElementById('preparePrintModalTitle');
    const printEligibilityLoading = document.getElementById('print-eligibility-loading');
    const printEligibilityError = document.getElementById('print-eligibility-error');
    const printEligibilityContent = document.getElementById('print-eligibility-content');
    const printPrinterSelect = document.getElementById('print-printer-select');
    const printMaterialStatus = document.getElementById('print-material-status');
    const printFilamentOptions = document.getElementById('print-filament-options');
    const printFilamentHint = document.getElementById('print-filament-hint');
    const printSafetyCheck = document.getElementById('print-safety-check');
    const dispatchPrintBtn = document.getElementById('dispatch-print-btn');
    const dispatchSpinner = document.getElementById('dispatch-print-spinner');
    const printToastElement = document.getElementById('print-toast');
    const printToastMessage = document.getElementById('print-toast-message');
    const printToast = printToastElement && typeof bootstrap !== 'undefined' ? new bootstrap.Toast(printToastElement) : null;

    const escapeHtml = function (value) {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    };

    const formatPrice = function (value) {
        const amount = Number(value || 0);
        const integerAmount = Number.isFinite(amount) ? Math.floor(amount) : 0;

        return new Intl.NumberFormat('hu-HU', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(integerAmount) + ' HUF';
    };

    const eligibilityBaseUrl = '<?= esc(base_url('products/eligibility/'), 'js') ?>';
    const dispatchUrl = '<?= esc(base_url('products/dispatch-print'), 'js') ?>';
    const printerStateBaseUrl = '<?= esc(base_url('printer/state/'), 'js') ?>';
    const printState = {
        productId: 0,
        specId: 0,
        requiredMaterial: '',
        selectedSerial: '',
        materialMatch: false,
        selectedFilamentSlot: null,
        selectedPrinterOnline: false,
    };

    const showToast = function (message, isSuccess) {
        if (!printToast || !printToastElement || !printToastMessage) {
            return;
        }
        printToastMessage.textContent = message;
        printToastElement.classList.remove('bg-success', 'bg-danger', 'text-white');
        printToastElement.classList.add(isSuccess ? 'bg-success' : 'bg-danger', 'text-white');
        printToast.show();
    };

    const updateDispatchButtonState = function () {
        const canDispatch = printState.selectedSerial !== ''
            && printState.materialMatch
            && Number.isInteger(printState.selectedFilamentSlot)
            && !!(printSafetyCheck && printSafetyCheck.checked);
        dispatchPrintBtn.disabled = !canDispatch;
    };

    const normalizeHexColor = function (value) {
        let hex = String(value || '').trim();
        if (hex === '') {
            return '#6b7280';
        }
        if (hex.charAt(0) !== '#') {
            hex = '#' + hex;
        }

        return hex;
    };

    const getTextColor = function (hexColor) {
        const safeHex = normalizeHexColor(hexColor);
        if (safeHex.length !== 7) {
            return '#FFFFFF';
        }
        const r = parseInt(safeHex.substring(1, 3), 16);
        const g = parseInt(safeHex.substring(3, 5), 16);
        const b = parseInt(safeHex.substring(5, 7), 16);
        if (!Number.isFinite(r) || !Number.isFinite(g) || !Number.isFinite(b)) {
            return '#FFFFFF';
        }

        const brightness = (r * 299 + g * 587 + b * 114) / 1000;
        return brightness > 150 ? '#000000' : '#FFFFFF';
    };

    const extractSlotIndex = function (materialItem, fallbackIndex) {
        const candidates = [
            materialItem.slot,
            materialItem.slot_id,
            materialItem.tray,
            materialItem.index,
            fallbackIndex
        ];

        for (let i = 0; i < candidates.length; i++) {
            const value = Number(candidates[i]);
            if (Number.isInteger(value) && value >= 0) {
                return value;
            }
        }

        return null;
    };

    const renderFilamentOptions = function (materials) {
        printState.selectedFilamentSlot = null;
        if (!Array.isArray(materials) || materials.length === 0) {
            printFilamentOptions.innerHTML = '<span class="badge bg-secondary-lt text-secondary">No filament slots detected.</span>';
            printFilamentHint.textContent = 'No filament slots available on selected printer.';
            updateDispatchButtonState();
            return;
        }

        const requiredMaterial = String(printState.requiredMaterial || '').trim().toLowerCase();
        const options = [];

        materials.forEach(function (materialItem, index) {
            if (!materialItem || typeof materialItem !== 'object') {
                return;
            }
            const slotIndex = extractSlotIndex(materialItem, index);
            if (slotIndex === null) {
                return;
            }

            const type = String(materialItem.type || 'UNKNOWN').trim();
            const color = normalizeHexColor(materialItem.color || '');
            const textColor = getTextColor(color);
            const hasRequired = requiredMaterial === '' || type.toLowerCase().includes(requiredMaterial);

            options.push({
                slotIndex: slotIndex,
                type: type,
                color: color,
                textColor: textColor,
                hasRequired: hasRequired
            });
        });

        if (options.length === 0) {
            printFilamentOptions.innerHTML = '<span class="badge bg-secondary-lt text-secondary">No valid filament slots detected.</span>';
            printFilamentHint.textContent = 'No valid filament slots available on selected printer.';
            updateDispatchButtonState();
            return;
        }

        printFilamentOptions.innerHTML = options.map(function (option) {
            return '<button type="button" class="btn btn-sm js-filament-option ' + (option.hasRequired ? 'btn-outline-success' : 'btn-outline-secondary') + '"'
                + ' data-slot="' + String(option.slotIndex) + '"'
                + ' data-material-type="' + escapeHtml(option.type) + '"'
                + ' data-material-match="' + (option.hasRequired ? '1' : '0') + '"'
                + ' style="border-width: 2px;">'
                + '<span class="badge me-1" style="background-color:' + escapeHtml(option.color) + ';color:' + escapeHtml(option.textColor) + ';">'
                + escapeHtml(option.type)
                + '</span>'
                + 'Slot ' + String(option.slotIndex)
                + '</button>';
        }).join('');

        printFilamentHint.textContent = 'Select a filament slot to continue.';
        updateDispatchButtonState();
    };

    const validateMaterialForSelectedPrinter = async function () {
        const serial = String(printPrinterSelect ? printPrinterSelect.value : '').trim();
        printState.selectedSerial = serial;
        const selectedOption = printPrinterSelect ? printPrinterSelect.selectedOptions[0] : null;
        printState.selectedPrinterOnline = selectedOption ? selectedOption.getAttribute('data-online') === '1' : false;

        if (serial === '') {
            printState.materialMatch = false;
            printState.selectedPrinterOnline = false;
            printMaterialStatus.className = 'alert alert-secondary mb-0';
            printMaterialStatus.textContent = 'Select a printer to validate loaded materials.';
            renderFilamentOptions([]);
            updateDispatchButtonState();
            return;
        }

        if (!printState.selectedPrinterOnline) {
            printState.materialMatch = false;
            printMaterialStatus.className = 'alert alert-danger mb-0';
            printMaterialStatus.textContent = 'Selected printer is offline.';
            renderFilamentOptions([]);
            updateDispatchButtonState();
            return;
        }

        printMaterialStatus.className = 'alert alert-secondary mb-0';
        printMaterialStatus.textContent = 'Validating materials...';

        try {
            const response = await fetch(printerStateBaseUrl + encodeURIComponent(serial), {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error('Failed to fetch printer state.');
            }

            const requiredMaterial = String(printState.requiredMaterial || '').trim();
            const requiredNormalized = requiredMaterial.toLowerCase();

            if (requiredNormalized === '') {
                printState.materialMatch = true;
                printMaterialStatus.className = 'alert alert-success mb-0';
                printMaterialStatus.textContent = 'Material Match: OK';
                updateDispatchButtonState();
                return;
            }

            const materials = Array.isArray(payload && payload.materials) ? payload.materials : [];
            renderFilamentOptions(materials);
            const hasMatch = materials.some(function (materialItem) {
                if (!materialItem || typeof materialItem !== 'object') {
                    return false;
                }

                const materialType = String(materialItem.type || '').toLowerCase().trim();
                if (materialType === '') {
                    return false;
                }

                return materialType.includes(requiredNormalized);
            });

            printState.materialMatch = hasMatch;
            if (hasMatch) {
                printMaterialStatus.className = 'alert alert-success mb-0';
                printMaterialStatus.textContent = 'Material Match: ' + requiredMaterial + ' found on printer.';
            } else {
                printMaterialStatus.className = 'alert alert-danger mb-0';
                printMaterialStatus.textContent = 'Material Missing: This printer does not have ' + requiredMaterial + ' loaded.';
            }
        } catch (error) {
            printState.materialMatch = false;
            printMaterialStatus.className = 'alert alert-danger mb-0';
            printMaterialStatus.textContent = 'Material validation failed for selected printer.';
            renderFilamentOptions([]);
        }

        updateDispatchButtonState();
    };

    const renderEligibility = function (payload) {
        const printers = Array.isArray(payload.printers) ? payload.printers : [];
        const productName = payload.product && payload.product.name ? String(payload.product.name) : 'Product';
        const requiredMaterial = payload.spec && payload.spec.required_material_type ? String(payload.spec.required_material_type) : '';
        printState.requiredMaterial = requiredMaterial;

        printModalTitle.textContent = 'Prepare Print Job - ' + productName;
        printPrinterSelect.innerHTML = '<option value="">Select compatible printer</option>' + printers.map(function (printer) {
            const serial = String(printer.serial || '');
            const model = String(printer.model || printer.name || serial);
            const isOnline = printer && printer.is_online === true;
            return '<option value="' + escapeHtml(serial) + '" data-online="' + (isOnline ? '1' : '0') + '">' + escapeHtml(model + ' (' + serial + ')') + (isOnline ? '' : ' [Offline]') + '</option>';
        }).join('');

        printEligibilityLoading.classList.add('d-none');
        printEligibilityError.classList.add('d-none');
        printEligibilityContent.classList.remove('d-none');
        printMaterialStatus.className = 'alert alert-secondary mb-0';
        printMaterialStatus.textContent = 'Select a printer to validate loaded materials.';
        printFilamentOptions.innerHTML = '';
        printFilamentHint.textContent = 'Select a printer first to load filament slots.';
        if (printSafetyCheck) {
            printSafetyCheck.checked = false;
        }
        printState.selectedSerial = '';
        printState.materialMatch = false;
        printState.selectedFilamentSlot = null;
        printState.selectedPrinterOnline = false;
        updateDispatchButtonState();
    };

    const openPreparePrintModal = async function (button) {
        if (!printModal) {
            return;
        }

        const productId = Number(button.getAttribute('data-product-id') || 0);
        const specId = Number(button.getAttribute('data-spec-id') || 0);
        const productName = String(button.getAttribute('data-product-name') || 'Product');
        if (productId <= 0 || specId <= 0) {
            return;
        }

        printState.productId = productId;
        printState.specId = specId;
        printState.requiredMaterial = '';
        printState.selectedSerial = '';
        printState.materialMatch = false;

        printModalTitle.textContent = 'Prepare Print Job - ' + productName;
        printEligibilityLoading.classList.remove('d-none');
        printEligibilityError.classList.add('d-none');
        printEligibilityContent.classList.add('d-none');
        dispatchPrintBtn.disabled = true;
        printModal.show();

        try {
            const response = await fetch(eligibilityBaseUrl + String(productId), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload && payload.message ? String(payload.message) : 'Unable to load print eligibility.');
            }

            renderEligibility(payload);
        } catch (error) {
            printEligibilityLoading.classList.add('d-none');
            printEligibilityContent.classList.add('d-none');
            printEligibilityError.classList.remove('d-none');
            printEligibilityError.textContent = error instanceof Error ? error.message : 'Unable to load print eligibility.';
        }
    };

    const bindPrintButtons = function () {
        tableBody.querySelectorAll('.js-open-print-modal').forEach(function (button) {
            button.addEventListener('click', function () {
                void openPreparePrintModal(button);
            });
        });
    };

    const dispatchPrint = async function () {
        if (dispatchPrintBtn.disabled) {
            return;
        }

        dispatchPrintBtn.disabled = true;
        dispatchSpinner.classList.remove('d-none');

        try {
            const formData = new FormData();
            formData.append('product_id', String(printState.productId));
            formData.append('spec_id', String(printState.specId));
            formData.append('printer_serial', printState.selectedSerial);
            formData.append('safety_confirmed', printSafetyCheck && printSafetyCheck.checked ? '1' : '0');
            formData.append('use_ams', '1');
            formData.append('ams_slots', JSON.stringify([printState.selectedFilamentSlot]));

            const response = await fetch(dispatchUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: formData,
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload && payload.message ? String(payload.message) : 'Print dispatch failed.');
            }

            showToast(payload.message || 'Print job started.', true);
            printModal.hide();
        } catch (error) {
            showToast(error instanceof Error ? error.message : 'Print dispatch failed.', false);
        } finally {
            dispatchSpinner.classList.add('d-none');
            updateDispatchButtonState();
        }
    };

    const applyFilters = function () {
        const query = String(searchInput ? searchInput.value : '').toLowerCase().trim();
        const rows = tableBody.querySelectorAll('.js-product-row');

        rows.forEach(function (row) {
            const blob = String(row.getAttribute('data-search') || '').toLowerCase();
            row.style.display = query === '' || blob.includes(query) ? '' : 'none';
        });
    };

    const bindImagePreviewButtons = function () {
        tableBody.querySelectorAll('.js-preview-image').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!imagePreviewModal) {
                    return;
                }

                const imageUrl = String(button.getAttribute('data-image-url') || '');
                const productName = String(button.getAttribute('data-product-name') || 'Product Image');
                if (imageUrl === '') {
                    return;
                }

                imagePreviewTitle.textContent = productName;
                imagePreviewImg.setAttribute('src', imageUrl);
                imagePreviewImg.setAttribute('alt', productName);
                imagePreviewModal.show();
            });
        });
    };

    const showDetailsLoading = function () {
        detailsLoading.classList.remove('d-none');
        detailsError.classList.add('d-none');
        detailsContent.classList.add('d-none');
    };

    const showDetailsError = function (message) {
        detailsLoading.classList.add('d-none');
        detailsContent.classList.add('d-none');
        detailsError.textContent = message;
        detailsError.classList.remove('d-none');
    };

    const renderDetails = function (product) {
        const imageUrl = String(product.image_url || '');
        detailsProductImage.setAttribute('src', imageUrl !== '' ? imageUrl : 'https://placehold.co/600x400/1f2937/94a3b8?text=No+Image');
        detailsProductImage.setAttribute('alt', String(product.name || 'Product'));
        detailsProductName.textContent = String(product.name || '-');
        detailsProductSku.textContent = String(product.sku || '-');
        detailsProductPrice.textContent = formatPrice(product.price);
        detailsProductStatus.textContent = String(product.status || '-');
        detailsProductDescription.innerHTML = product.description ? String(product.description) : '<span class="text-secondary">No description available.</span>';
        detailsLoading.classList.add('d-none');
        detailsError.classList.add('d-none');
        detailsContent.classList.remove('d-none');
    };

    const bindDetailsButtons = function () {
        tableBody.querySelectorAll('.js-product-details').forEach(function (button) {
            button.addEventListener('click', async function () {
                if (!productDetailsModal) {
                    return;
                }

                const productId = Number(button.getAttribute('data-product-id') || 0);
                if (productId <= 0) {
                    return;
                }

                showDetailsLoading();
                productDetailsModal.show();

                try {
                    const response = await fetch(detailsBaseUrl + String(productId), {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });

                    const payload = await response.json();
                    if (!response.ok || !payload.success) {
                        throw new Error(payload && payload.message ? String(payload.message) : 'Failed to load product details.');
                    }

                    renderDetails(payload.product || {});
                } catch (error) {
                    showDetailsError(error instanceof Error ? error.message : 'Failed to load product details.');
                }
            });
        });
    };

    const renderProducts = function (products) {
        tableBody.innerHTML = '';

        if (!Array.isArray(products) || products.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-4">No products in catalog.</td></tr>';
            return;
        }

        tableBody.innerHTML = products.map(function (product) {
            const id = Number(product.id || 0);
            const sku = String(product.sku || '');
            const name = String(product.name || '');
            const imageUrl = String(product.image_url || '');
            const price = formatPrice(product.price);
            const hasSpec = Boolean(product.has_spec);
            const specId = Number(product.spec_id || 0);
            const blob = (name + ' ' + sku).toLowerCase();
            const imageContent = imageUrl !== ''
                ? '<button type="button" class="btn btn-link p-0 border-0 js-preview-image" data-image-url="' + escapeHtml(imageUrl) + '" data-product-name="' + escapeHtml(name) + '"><img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(name) + '" width="50" height="50" class="rounded object-fit-cover"></button>'
                : '<span class="avatar avatar-sm bg-secondary-lt text-secondary"><i class="ti ti-photo"></i></span>';
            const specAction = hasSpec && specId > 0
                ? '<div class="d-inline-flex flex-nowrap gap-1"><a href="<?= esc(base_url('production-specs/edit/'), 'js') ?>' + String(specId) + '" class="btn btn-outline-primary btn-icon btn-sm" title="Edit Spec" aria-label="Edit Spec"><i class="ti ti-pencil"></i></a><button type="button" class="btn btn-success btn-icon btn-sm js-open-print-modal" data-product-id="' + String(id) + '" data-spec-id="' + String(specId) + '" data-product-name="' + escapeHtml(name) + '" title="Print" aria-label="Print"><i class="ti ti-player-play"></i></button></div>'
                : '<a href="<?= esc(base_url('production-specs/create/'), 'js') ?>' + String(id) + '" class="btn btn-warning btn-icon btn-sm" title="Add Spec" aria-label="Add Spec"><i class="ti ti-alert-triangle"></i></a>';

            return '<tr class="js-product-row" data-search="' + escapeHtml(blob) + '">' +
                '<td>' + imageContent + '</td>' +
                '<td style="font-family: \'Courier New\', Courier, monospace;">' + escapeHtml(sku !== '' ? sku : '-') + '</td>' +
                '<td class="fw-semibold">' + escapeHtml(name) + '</td>' +
                '<td>' + escapeHtml(price) + '</td>' +
                '<td>' + specAction + '</td>' +
                '<td class="text-end"><button type="button" class="btn btn-outline-info btn-icon btn-sm js-product-details" data-product-id="' + String(id) + '" title="Details" aria-label="Details"><i class="ti ti-info-circle"></i></button></td>' +
            '</tr>';
        }).join('');

        bindImagePreviewButtons();
        bindDetailsButtons();
        bindPrintButtons();
        applyFilters();
    };

    const syncCatalog = async function () {
        syncButton.disabled = true;
        syncStatus.textContent = 'Synchronizing catalog...';

        try {
            const response = await fetch(syncUrl, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload && payload.message ? String(payload.message) : 'Catalog sync failed.');
            }

            syncStatus.textContent = 'Sync complete. Reloading catalog...';
            window.setTimeout(function () {
                window.location.href = productsUrl;
            }, 500);
        } catch (error) {
            syncStatus.textContent = error instanceof Error ? error.message : 'Catalog sync failed.';
        } finally {
            syncButton.disabled = false;
        }
    };

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
    if (resetButton) {
        resetButton.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
            }
            applyFilters();
        });
    }
    if (syncButton) {
        syncButton.addEventListener('click', function () {
            void syncCatalog();
        });
    }
    if (printPrinterSelect) {
        printPrinterSelect.addEventListener('change', function () {
            void validateMaterialForSelectedPrinter();
        });
    }
    if (printSafetyCheck) {
        printSafetyCheck.addEventListener('change', updateDispatchButtonState);
    }
    if (dispatchPrintBtn) {
        dispatchPrintBtn.addEventListener('click', function () {
            void dispatchPrint();
        });
    }
    if (printFilamentOptions) {
        printFilamentOptions.addEventListener('click', function (event) {
            const target = event.target instanceof Element ? event.target.closest('.js-filament-option') : null;
            if (!target) {
                return;
            }

            printFilamentOptions.querySelectorAll('.js-filament-option').forEach(function (button) {
                button.classList.remove('active');
            });
            target.classList.add('active');

            const slotRaw = target.getAttribute('data-slot');
            const slot = Number(slotRaw);
            printState.selectedFilamentSlot = Number.isInteger(slot) ? slot : null;

            const hasRequiredMatch = target.getAttribute('data-material-match') === '1';
            if (!hasRequiredMatch) {
                printState.materialMatch = false;
                printMaterialStatus.className = 'alert alert-danger mb-0';
                printMaterialStatus.textContent = 'Selected filament does not match required material.';
            } else if (printState.requiredMaterial.trim() !== '') {
                printState.materialMatch = true;
                printMaterialStatus.className = 'alert alert-success mb-0';
                printMaterialStatus.textContent = 'Material Match: ' + printState.requiredMaterial + ' found on selected filament slot.';
            } else {
                printState.materialMatch = true;
                printMaterialStatus.className = 'alert alert-success mb-0';
                printMaterialStatus.textContent = 'Material Match: OK';
            }

            printFilamentHint.textContent = printState.selectedFilamentSlot !== null
                ? 'Selected slot: ' + String(printState.selectedFilamentSlot)
                : 'Select a filament slot to continue.';

            updateDispatchButtonState();
        });
    }

    bindImagePreviewButtons();
    bindDetailsButtons();
    bindPrintButtons();
});
</script>
<?= $this->endSection() ?>
