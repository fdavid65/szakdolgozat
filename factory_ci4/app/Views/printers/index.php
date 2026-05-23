<?= $this->extend('layout/main') ?>

<?= $this->section('page_title') ?><?= lang('App.printers_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= lang('App.printers_list') ?></h3>
        <a href="<?= base_url('printers/create') ?>" class="btn btn-primary btn-sm">
            <i class="ti ti-plus me-1"></i><?= lang('App.printers_add_new') ?>
        </a>
    </div>

    <div class="card-body">
        <?php if (empty($printers)): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-2">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M7 9V4.75C7 4.34 7.34 4 7.75 4H16.25C16.66 4 17 4.34 17 4.75V9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-secondary"/>
                            <path d="M6 18H18C19.1 18 20 17.1 20 16V11C20 9.9 19.1 9 18 9H6C4.9 9 4 9.9 4 11V16C4 17.1 4.9 18 6 18Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-secondary"/>
                            <path d="M8 14H16V20H8V14Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-secondary"/>
                            <circle cx="16.5" cy="11.5" r="0.75" fill="currentColor" class="text-secondary"/>
                        </svg>
                    </div>
                    <div class="h3 mb-1" style="font-family: 'Poppins', sans-serif;">No printers available</div>
                    <div class="text-secondary">Add a new printer to start managing your 3D printing fleet.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3" id="printer-cards-grid" data-source-url="<?= esc(base_url('dashboard/printers/live')) ?>">
                <?php foreach ($printers as $printer): ?>
                    <?php
                    $effectiveSerial = trim((string) ($printer['effective_serial'] ?? ($printer['serial'] ?? ($printer['network_serial'] ?? ''))));
                    $status = strtoupper(trim((string) ($printer['live_status'] ?? 'IDLE')));
                    $progress = (float) ($printer['live_progress'] ?? 0);
                    $hasAms = ! empty($printer['has_ams']);
                    ?>
                    <div class="col-12 col-lg-6">
                        <article
                            class="printer-mini-card"
                            data-printer-id="<?= (int) ($printer['id'] ?? 0) ?>"
                            data-printer-name="<?= esc((string) ($printer['name'] ?? 'Printer')) ?>"
                            data-printer-serial="<?= esc($effectiveSerial) ?>"
                            data-printer-status="<?= esc($status) ?>"
                            data-printer-progress="<?= esc((string) $progress) ?>"
                            data-printer-has-ams="<?= $hasAms ? '1' : '0' ?>"
                            data-printer-job="<?= esc('Job #' . (int) ($printer['id'] ?? 0)) ?>"
                        >
                            <div class="printer-mini-header">
                                <div class="min-w-0">
                                    <div class="printer-mini-name"><?= esc((string) ($printer['name'] ?? 'Printer')) ?></div>
                                    <div class="printer-mini-serial js-printer-serial">-</div>
                                </div>
                                <span class="badge js-printer-status-badge">-</span>
                            </div>

                            <div class="printer-mini-body">
                                <nav class="printer-mini-nav" aria-label="Printer card tabs">
                                    <button type="button" class="btn btn-icon printer-mini-nav-btn is-active" data-tab="overview" title="Overview"><i class="ti ti-home"></i></button>
                                    <button type="button" class="btn btn-icon printer-mini-nav-btn" data-tab="temperature" title="Temperatures"><i class="ti ti-temperature"></i></button>
                                    <button type="button" class="btn btn-icon printer-mini-nav-btn" data-tab="cooling" title="Cooling"><i class="ti ti-wind"></i></button>
                                    <button type="button" class="btn btn-icon printer-mini-nav-btn" data-tab="filament" title="Filament"><i class="ti ti-layers-intersect"></i></button>
                                    <button type="button" class="btn btn-icon printer-mini-nav-btn" data-tab="motion" title="Motion"><i class="ti ti-arrows-move"></i></button>
                                    <button type="button" class="btn btn-icon printer-mini-nav-btn" data-tab="system" title="System"><i class="ti ti-settings"></i></button>
                                </nav>

                                <section class="printer-mini-panel js-printer-panel" data-active-tab="overview"></section>
                            </div>

                            <div class="printer-mini-footer">
                                <a href="<?= base_url('printers/edit/' . (int) ($printer['id'] ?? 0)) ?>" class="btn btn-sm btn-outline-secondary"><?= lang('App.actions_edit') ?></a>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger js-delete-printer"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deletePrinterModal"
                                    data-delete-url="<?= esc(base_url('printers/delete/' . (int) ($printer['id'] ?? 0))) ?>"
                                    data-printer-name="<?= esc((string) ($printer['name'] ?? 'Printer')) ?>"
                                >
                                    <i class="ti ti-trash me-1"></i><?= lang('App.actions_delete') ?>
                                </button>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal modal-blur fade" id="deletePrinterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-family: 'Poppins', sans-serif;">Delete printer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="delete-printer-message">Are you sure you want to delete this printer? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= lang('App.actions_cancel') ?></button>
                <a href="#" id="delete-printer-link" class="btn btn-danger"><?= lang('App.actions_delete') ?></a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var deleteMessageEl = document.getElementById('delete-printer-message');
    var deleteLinkEl = document.getElementById('delete-printer-link');

    var grid = document.getElementById('printer-cards-grid');

    var statusMap = {
        IDLE: { className: 'bg-secondary-lt text-secondary', label: 'Idle' },
        RUNNING: { className: 'bg-success-lt text-success', label: 'Printing' },
        FAILED: { className: 'bg-danger-lt text-danger', label: 'Error' },
        FINISH: { className: 'bg-blue-lt text-blue', label: 'Finished' },
        PREPARE: { className: 'bg-warning-lt text-warning', label: 'Preparing' },
        PAUSE: { className: 'bg-warning-lt text-warning', label: 'Paused' }
    };

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function clampPercent(value) {
        var number = Number(value);
        if (!Number.isFinite(number)) {
            return 0;
        }
        if (number < 0) {
            return 0;
        }
        if (number > 100) {
            return 100;
        }
        return Math.round(number);
    }

    function maskSerial(serial) {
        var plain = String(serial || '').replace(/\s+/g, '');
        if (plain.length <= 4) {
            return plain;
        }
        return '*'.repeat(plain.length - 4) + plain.slice(-4);
    }

    function normalizeHexColor(value) {
        var raw = String(value || '').trim();
        if (raw === '') {
            return '#64748b';
        }
        if (raw.charAt(0) !== '#') {
            raw = '#' + raw;
        }
        return raw;
    }

    function normalizeSerial(value) {
        return String(value || '').replace(/\s+/g, '').toUpperCase();
    }

    function getTextColor(hex) {
        var safeHex = normalizeHexColor(hex);
        if (safeHex.length !== 7) {
            return '#FFFFFF';
        }

        var r = parseInt(safeHex.substr(1, 2), 16);
        var g = parseInt(safeHex.substr(3, 2), 16);
        var b = parseInt(safeHex.substr(5, 2), 16);
        var brightness = (r * 299 + g * 587 + b * 114) / 1000;

        return brightness > 150 ? '#000000' : '#FFFFFF';
    }

    function resolveStatus(status) {
        var normalized = String(status || '').trim().toUpperCase();
        if (statusMap[normalized]) {
            return statusMap[normalized];
        }
        return { className: 'bg-secondary-lt text-secondary', label: normalized || 'Unknown' };
    }

    function seededNumber(seedText, min, max) {
        var hash = 0;
        var text = String(seedText || 'seed');
        for (var i = 0; i < text.length; i += 1) {
            hash = ((hash << 5) - hash) + text.charCodeAt(i);
            hash |= 0;
        }

        var value = Math.abs(hash % 10000) / 10000;
        return Math.round(min + ((max - min) * value));
    }

    function getMockState(serial, hasAms, status, progress, jobName) {
        var nozzle = seededNumber(serial + '-nozzle', 200, 245);
        var bed = seededNumber(serial + '-bed', 45, 85);
        var chamber = seededNumber(serial + '-chamber', 24, 38);
        var cool = seededNumber(serial + '-cool', 20, 100);
        var aux = seededNumber(serial + '-aux', 0, 100);
        var chamberFan = seededNumber(serial + '-chf', 0, 100);
        var wifi = seededNumber(serial + '-wifi', 55, 99);
        var isBusy = String(status).toUpperCase() === 'RUNNING' || clampPercent(progress) > 0;

        var materials = hasAms
            ? [
                { type: 'PLA', color: '#f59e0b' },
                { type: 'ABS', color: '#ef4444' },
                { type: 'PETG', color: '#22c55e' }
            ]
            : [{ type: 'PLA', color: '#e5e7eb' }];

        return {
            connectivity: 'Wi-Fi ' + wifi + '%',
            temps: { nozzle: nozzle, bed: bed, chamber: chamber },
            cooling: { fan: cool, aux: aux, chamber: chamberFan },
            materials: materials,
            isBusy: isBusy,
            progress: clampPercent(progress),
            jobName: jobName || 'No active job',
            speedMode: 'Standard',
            lightOn: seededNumber(serial + '-light', 0, 10) > 4,
            system: { firmware: '1.0.0-ui', status: 'Ready' }
        };
    }

    function normalizeLivePrinter(raw) {
        var serial = String(raw && raw.serial ? raw.serial : '');
        var status = String(raw && raw.status ? raw.status : 'IDLE').toUpperCase();
        var progress = clampPercent(raw && raw.progress ? raw.progress : 0);
        var hasAms = raw && raw.has_ams === true;
        var jobName = raw && raw.job_name ? String(raw.job_name) : '';
        var wifi = Number(raw && raw.wifi_strength);

        var materials = Array.isArray(raw && raw.materials)
            ? raw.materials.map(function (item) {
                return {
                    type: item && item.type ? String(item.type) : '',
                    color: item && item.color ? String(item.color) : '#64748b'
                };
            }).filter(function (item) {
                return item.type !== '';
            })
            : [];

        return {
            serial: serial,
            status: status,
            progress: progress,
            has_ams: hasAms,
            is_busy: raw && raw.is_busy === true,
            job_name: jobName,
            wifi_strength: Number.isFinite(wifi) ? Math.max(0, Math.min(100, Math.round(wifi))) : null,
            materials: materials
        };
    }

    function renderMaterialBadges(materials) {
        if (!Array.isArray(materials) || materials.length === 0) {
            return '<span class="badge border text-secondary bg-transparent">EMPTY</span>';
        }

        return '<div class="printer-materials">' + materials.map(function (item) {
            var bg = normalizeHexColor(item.color);
            var color = getTextColor(bg);
            var borderColor = bg.toUpperCase() === '#FFFFFF' ? '#94a3b8' : 'rgba(24, 29, 35, 0.8)';
            return '<span class="printer-material-badge" style="background:' + escapeHtml(bg) + ';color:' + escapeHtml(color) + ';border-color:' + escapeHtml(borderColor) + ';">'
                + escapeHtml(item.type || 'MAT')
                + '</span>';
        }).join('') + '</div>';
    }

    function renderOverview(printerData) {
        var mock = printerData.mock;
        var statusLabel = resolveStatus(printerData.status).label;
        var progressBlock = mock.isBusy
            ? '<div class="touch-subline">Progress ' + mock.progress + '%</div><div class="printer-progress-track"><div class="printer-progress-fill" style="width:' + mock.progress + '%"></div></div>'
            : '';

        return ''
            + '<div class="touch-overview">'
            + '  <div class="touch-status-line">' + escapeHtml(statusLabel) + '</div>'
            + '  <div class="touch-subline">' + escapeHtml(mock.jobName || '-') + '</div>'
            + '  <div class="touch-subline">' + escapeHtml(mock.connectivity) + '</div>'
            +      progressBlock
            + '  <div class="touch-overview-tiles">'
            + '    <div class="touch-tile"><div class="touch-tile-label">Nozzle</div><div class="touch-tile-value">' + mock.temps.nozzle + '&deg;C</div></div>'
            + '    <div class="touch-tile"><div class="touch-tile-label">Bed</div><div class="touch-tile-value">' + mock.temps.bed + '&deg;C</div></div>'
            + '  </div>'
            + '</div>';
    }

    function renderTemperature(printerData) {
        var t = printerData.mock.temps;
        return ''
            + '<div class="touch-block-grid">'
            + '  <div class="touch-block"><div class="touch-block-name">Nozzle</div><div class="touch-block-value">' + t.nozzle + '&deg;C / 0&deg;C</div></div>'
            + '  <div class="touch-block"><div class="touch-block-name">Bed</div><div class="touch-block-value">' + t.bed + '&deg;C / 0&deg;C</div></div>'
            + '  <div class="touch-block"><div class="touch-block-name">Chamber</div><div class="touch-block-value">' + t.chamber + '&deg;C</div></div>'
            + '</div>';
    }

    function renderCooling(printerData) {
        var c = printerData.mock.cooling;
        return ''
            + '<div class="touch-block-grid">'
            + '  <div class="touch-block"><div class="touch-block-name">Cooling Fan</div><div class="touch-block-value">' + c.fan + '%</div></div>'
            + '  <div class="touch-block"><div class="touch-block-name">Aux Fan</div><div class="touch-block-value">' + c.aux + '%</div></div>'
            + '  <div class="touch-block"><div class="touch-block-name">Chamber Fan</div><div class="touch-block-value">' + c.chamber + '%</div></div>'
            + '</div>';
    }

    function renderMotion() {
        return ''
            + '<div class="touch-motion">'
            + '  <div class="touch-dpad">'
            + '    <button type="button" class="touch-dpad-btn"> </button>'
            + '    <button type="button" class="touch-dpad-btn">&#8593;</button>'
            + '    <button type="button" class="touch-dpad-btn"> </button>'
            + '    <button type="button" class="touch-dpad-btn">&#8592;</button>'
            + '    <button type="button" class="touch-dpad-btn is-center"><i class="ti ti-home"></i></button>'
            + '    <button type="button" class="touch-dpad-btn">&#8594;</button>'
            + '    <button type="button" class="touch-dpad-btn"> </button>'
            + '    <button type="button" class="touch-dpad-btn">&#8595;</button>'
            + '    <button type="button" class="touch-dpad-btn"> </button>'
            + '  </div>'
            + '  <div class="touch-step-stack">'
            + '    <button type="button" class="touch-step-btn">+10</button>'
            + '    <button type="button" class="touch-step-btn">+1</button>'
            + '    <button type="button" class="touch-step-btn">-1</button>'
            + '    <button type="button" class="touch-step-btn">-10</button>'
            + '  </div>'
            + '</div>';
    }

    function renderSystem(printerData) {
        var mock = printerData.mock;
        return ''
            + '<div class="touch-system">'
            + '  <div class="touch-switch-row">'
            + '    <div><div class="touch-block-name">Light</div><div class="touch-subline">Chamber LED</div></div>'
            + '    <button type="button" class="touch-switch js-touch-light-toggle ' + (mock.lightOn ? 'is-on' : '') + '" aria-pressed="' + (mock.lightOn ? 'true' : 'false') + '"></button>'
            + '  </div>'
            + '  <div class="touch-block"><div class="touch-block-name">Firmware</div><div class="touch-block-value">' + escapeHtml(mock.system.firmware) + '</div></div>'
            + '  <div class="touch-block"><div class="touch-block-name">State</div><div class="touch-block-value">' + escapeHtml(mock.system.status) + '</div></div>'
            + '</div>';
    }

    function renderPanel(printerData, tab) {
        if (tab === 'overview') {
            return renderOverview(printerData);
        }

        if (tab === 'temperature') {
            return renderTemperature(printerData);
        }

        if (tab === 'cooling') {
            return renderCooling(printerData);
        }

        if (tab === 'filament') {
            return renderMaterialBadges(printerData.mock.materials);
        }

        if (tab === 'motion') {
            return renderMotion();
        }

        return renderSystem(printerData);
    }

    function initializePrinterCard(card) {
        var status = String(card.dataset.printerStatus || 'IDLE').toUpperCase();
        var progress = clampPercent(card.dataset.printerProgress || 0);
        var serial = String(card.dataset.printerSerial || '');
        var hasAms = card.dataset.printerHasAms === '1';

        var printerData = {
            id: card.dataset.printerId,
            name: card.dataset.printerName || 'Printer',
            serial: serial,
            status: status,
            progress: progress,
            mock: getMockState(serial, hasAms, status, progress, card.dataset.printerJob || '')
        };

        var statusBadge = card.querySelector('.js-printer-status-badge');
        var serialEl = card.querySelector('.js-printer-serial');
        var panelEl = card.querySelector('.js-printer-panel');
        var navButtons = card.querySelectorAll('.printer-mini-nav-btn');

        var resolvedStatus = resolveStatus(printerData.status);
        statusBadge.className = 'badge ' + resolvedStatus.className + ' js-printer-status-badge';
        statusBadge.textContent = resolvedStatus.label;
        serialEl.textContent = maskSerial(printerData.serial);

        function attachSystemEvents() {
            var toggle = panelEl.querySelector('.js-touch-light-toggle');
            if (!toggle) {
                return;
            }

            toggle.addEventListener('click', function () {
                printerData.mock.lightOn = !printerData.mock.lightOn;
                toggle.classList.toggle('is-on', printerData.mock.lightOn);
                toggle.setAttribute('aria-pressed', printerData.mock.lightOn ? 'true' : 'false');
            });
        }

        function setTab(tabName) {
            navButtons.forEach(function (button) {
                button.classList.toggle('is-active', button.dataset.tab === tabName);
            });

            panelEl.style.opacity = '0.45';
            window.requestAnimationFrame(function () {
                panelEl.innerHTML = renderPanel(printerData, tabName);
                panelEl.dataset.activeTab = tabName;
                panelEl.style.opacity = '1';
                if (tabName === 'system') {
                    attachSystemEvents();
                }
            });
        }

        navButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                setTab(button.dataset.tab);
            });
        });

        setTab('overview');

        return {
            serialKey: normalizeSerial(printerData.serial),
            refresh: function (livePrinter) {
                if (!livePrinter) {
                    return;
                }

                printerData.serial = livePrinter.serial || printerData.serial;
                printerData.status = livePrinter.status || printerData.status;
                printerData.progress = clampPercent(livePrinter.progress);
                printerData.mock.progress = printerData.progress;
                printerData.mock.isBusy = livePrinter.is_busy === true || printerData.status === 'RUNNING';
                printerData.mock.jobName = livePrinter.job_name || printerData.mock.jobName || '-';
                printerData.mock.connectivity = livePrinter.wifi_strength !== null
                    ? 'WiFi ' + livePrinter.wifi_strength + '%'
                    : printerData.mock.connectivity;

                if (Array.isArray(livePrinter.materials) && livePrinter.materials.length > 0) {
                    printerData.mock.materials = livePrinter.materials;
                }

                var resolved = resolveStatus(printerData.status);
                statusBadge.className = 'badge ' + resolved.className + ' js-printer-status-badge';
                statusBadge.textContent = resolved.label;
                serialEl.textContent = maskSerial(printerData.serial);

                setTab(panelEl.dataset.activeTab || 'overview');
            }
        };
    }

    var cardControllers = [];
    document.querySelectorAll('.printer-mini-card').forEach(function (card) {
        var controller = initializePrinterCard(card);
        if (controller) {
            cardControllers.push(controller);
        }
    });

    async function fetchLivePrinters() {
        if (!grid || !grid.dataset.sourceUrl) {
            return [];
        }

        var response = await fetch(grid.dataset.sourceUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('Live printers unavailable');
        }

        var payload = await response.json();
        if (!payload || payload.ok !== true || !Array.isArray(payload.data)) {
            throw new Error('Invalid printer payload');
        }

        return payload.data.map(normalizeLivePrinter);
    }

    async function refreshLiveState() {
        try {
            var liveList = await fetchLivePrinters();
            var bySerial = {};
            liveList.forEach(function (item) {
                bySerial[normalizeSerial(item.serial)] = item;
            });

            cardControllers.forEach(function (controller) {
                var live = bySerial[controller.serialKey];
                if (live) {
                    controller.refresh(live);
                }
            });
        } catch (error) {
            return;
        }
    }

    refreshLiveState();
    window.setInterval(refreshLiveState, 5000);

    document.querySelectorAll('.js-delete-printer').forEach(function (button) {
        button.addEventListener('click', function () {
            var printerName = button.getAttribute('data-printer-name') || 'printer';
            var deleteUrl = button.getAttribute('data-delete-url') || '#';

            if (deleteMessageEl) {
                deleteMessageEl.textContent = 'Delete "' + printerName + '"? This action cannot be undone.';
            }

            if (deleteLinkEl) {
                deleteLinkEl.setAttribute('href', deleteUrl);
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
