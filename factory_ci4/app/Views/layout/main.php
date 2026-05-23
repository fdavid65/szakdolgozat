<?php
$request = service('request');
$currentLocale = $request->getLocale();

$queryParams = $request->getGet();
unset($queryParams['lang']);
$baseCurrentUrl = current_url();
$enQuery = http_build_query(array_merge($queryParams, ['lang' => 'en']));
$huQuery = http_build_query(array_merge($queryParams, ['lang' => 'hu']));
$enUrl = $baseCurrentUrl . ($enQuery !== '' ? '?' . $enQuery : '');
$huUrl = $baseCurrentUrl . ($huQuery !== '' ? '?' . $huQuery : '');
$currentUserName = trim((string) session()->get('name'));
$currentUserName = $currentUserName !== '' ? $currentUserName : 'User';
$currentUserEmail = (string) session()->get('email');
$currentUserRole = (string) session()->get('role');
$isAdmin = $currentUserRole === 'admin';
$canManageMaterials = in_array($currentUserRole, ['admin', 'operator', 'warehouse'], true);

$navItems = array_values(array_filter([
    [
        'title' => lang('App.nav_group_dashboard'),
        'items' => [
            ['label' => lang('App.nav_dashboard'), 'desc' => lang('App.nav_desc_dashboard'), 'url' => base_url('dashboard'), 'icon' => 'ti-layout-dashboard', 'match' => ['dashboard', '']],
        ],
    ],
    [
        'title' => lang('App.nav_group_production'),
        'items' => [
            ['label' => lang('App.nav_jobs'), 'desc' => lang('App.nav_desc_jobs'), 'url' => base_url('jobs'), 'icon' => 'ti-clipboard-list', 'match' => ['jobs']],
            ['label' => lang('App.nav_quality_checks'), 'desc' => lang('App.nav_desc_quality_checks'), 'url' => base_url('quality-checks'), 'icon' => 'ti-shield-check', 'match' => ['quality-checks']],
        ],
    ],
    [
        'title' => lang('App.nav_group_orders_products'),
        'items' => [
            ['label' => lang('App.nav_orders'), 'desc' => lang('App.nav_desc_orders'), 'url' => base_url('orders'), 'icon' => 'ti-shopping-cart', 'match' => ['orders']],
            ['label' => lang('App.nav_product_catalog'), 'desc' => lang('App.nav_desc_product_catalog'), 'url' => base_url('products'), 'icon' => 'ti-package', 'match' => ['products']],
            ['label' => lang('App.nav_production_specs'), 'desc' => lang('App.nav_desc_production_specs'), 'url' => base_url('production-specs'), 'icon' => 'ti-file-settings', 'match' => ['production-specs']],
        ],
    ],
    [
        'title' => lang('App.nav_group_logistics'),
        'items' => [
            ['label' => lang('App.nav_inventory'), 'desc' => lang('App.nav_desc_inventory'), 'url' => base_url('inventory'), 'icon' => 'ti-box', 'match' => ['inventory']],
            ['label' => lang('App.nav_inventory_locations'), 'desc' => lang('App.nav_desc_inventory_locations'), 'url' => base_url('inventory-locations'), 'icon' => 'ti-map-pin', 'match' => ['inventory-locations']],
            ['label' => 'Spools', 'desc' => 'Manage filament spools.', 'url' => base_url('spools'), 'icon' => 'ti-receipt-2', 'match' => ['spools']],
        ],
    ],
    [
        'title' => lang('App.nav_group_assets'),
        'items' => array_values(array_filter([
            ['label' => lang('App.nav_printers'), 'desc' => lang('App.nav_desc_printers'), 'url' => base_url('printers'), 'icon' => 'ti-printer', 'match' => ['printers']],
            ['label' => lang('App.nav_cameras'), 'desc' => lang('App.nav_desc_cameras'), 'url' => base_url('cameras'), 'icon' => 'ti-camera', 'match' => ['cameras']],
            $canManageMaterials
                ? ['label' => 'Materials', 'desc' => 'Manage filament materials.', 'url' => base_url('materials'), 'icon' => 'ti-atom', 'match' => ['materials']]
                : null,
        ])),
    ],
    $isAdmin ? [
        'title' => lang('App.nav_group_system'),
        'items' => [
            ['label' => lang('App.nav_users'), 'desc' => lang('App.nav_desc_users'), 'url' => base_url('users'), 'icon' => 'ti-users', 'match' => ['users']],
            ['label' => lang('App.nav_test_order'), 'desc' => lang('App.nav_desc_test_order'), 'url' => base_url('dev/test-order'), 'icon' => 'ti-flask', 'match' => ['dev/test-order']],
            ['label' => lang('App.nav_events'), 'desc' => lang('App.nav_desc_events'), 'url' => base_url('events'), 'icon' => 'ti-list-details', 'match' => ['events']],
        ],
    ] : null,
]));

$navGroupIsActive = static function (array $items): bool {
    foreach ($items as $item) {
        if (! isset($item['match']) || ! is_array($item['match'])) {
            continue;
        }

        foreach ($item['match'] as $match) {
            if ($match === '' && current_url() === base_url('/')) {
                return true;
            }

            if ($match !== '' && (url_is($match) || url_is($match . '/*'))) {
                return true;
            }
        }
    }

    return false;
};
?>
<!doctype html>
<html lang="<?= esc($currentLocale) ?>">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title><?= esc($title ?? 'Exkluziv3D Admin') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="<?= minified_css('assets/css/custom.css') ?>">
</head>
<body data-bs-theme="dark" class="exa-admin">
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg navbar-dark sidebar" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <h1 class="navbar-brand navbar-brand-autodark">
                <a href="<?= base_url('dashboard') ?>" class="navbar-brand-text">Exkluzív3D Admin</a>
            </h1>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <ul class="navbar-nav pt-lg-1" id="sidebar-nav-accordion">
                    <?php foreach ($navItems as $groupIndex => $group): ?>
                        <?php
                        $groupExpanded = $navGroupIsActive($group['items']);
                        $collapseId = 'sidebar-nav-collapse-' . $groupIndex;
                        ?>
                        <li class="nav-item sidebar-nav-group w-100">
                            <button
                                class="sidebar-nav-group-header d-flex align-items-center justify-content-between gap-2 border-0 bg-transparent <?= $groupExpanded ? 'sidebar-nav-group-header--active' : '' ?>"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= esc($collapseId, 'attr') ?>"
                                aria-expanded="<?= $groupExpanded ? 'true' : 'false' ?>"
                                aria-controls="<?= esc($collapseId, 'attr') ?>"
                            >
                                <span class="text-truncate"><?= esc($group['title']) ?></span>
                                <i class="ti ti-chevron-down sidebar-nav-chevron d-lg-none" aria-hidden="true"></i>
                            </button>
                            <div
                                class="collapse sidebar-nav-collapse <?= $groupExpanded ? 'show' : '' ?>"
                                id="<?= esc($collapseId, 'attr') ?>"
                                data-bs-parent="#sidebar-nav-accordion"
                            >
                                <ul class="navbar-nav w-100">
                                    <?php foreach ($group['items'] as $item): ?>
                                        <?php
                                        $isActive = false;
                                        foreach ($item['match'] as $match) {
                                            if ($match === '' && current_url() === base_url('/')) {
                                                $isActive = true;
                                                break;
                                            }
                                            if ($match !== '' && (url_is($match) || url_is($match . '/*'))) {
                                                $isActive = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <li class="nav-item <?= $isActive ? 'active' : '' ?>">
                                            <a
                                                class="nav-link"
                                                href="<?= esc($item['url']) ?>"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="right"
                                                title="<?= esc($item['desc'] ?? '') ?>"
                                            >
                                                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="ti <?= esc($item['icon']) ?>"></i></span>
                                                <span class="nav-link-title"><?= esc($item['label']) ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none">
            <div class="container-xl py-1 py-md-0">
                <div class="topbar-main-row topbar-main-row--align-end d-flex align-items-center flex-wrap gap-2 gap-lg-3 w-100">
                    <div
                        id="topbar-system-connections-root"
                        class="topbar-system-connections topbar-system-connections--header d-none d-lg-flex align-items-center gap-2 flex-shrink-0 order-2 order-lg-1"
                        role="status"
                        aria-live="polite"
                        aria-label="<?= esc(lang('App.system_connections_title'), 'attr') ?>"
                        data-source-url="<?= esc(base_url('dashboard/system-connections/live'), 'attr') ?>"
                        data-label-online="<?= esc(lang('App.system_status_online'), 'attr') ?>"
                        data-label-offline="<?= esc(lang('App.system_status_offline'), 'attr') ?>"
                        data-label-connecting="<?= esc(lang('App.system_status_connecting'), 'attr') ?>"
                        data-label-error-fallback="<?= esc(lang('App.system_connection_error'), 'attr') ?>"
                        data-label-response="<?= esc(lang('App.system_status_meta_response'), 'attr') ?>"
                        data-label-updated="<?= esc(lang('App.system_status_meta_updated'), 'attr') ?>"
                    >
                        <div class="topbar-system-item topbar-system-item--compact" data-topbar-api="wordpress">
                            <div class="topbar-system-header">
                                <span class="topbar-system-title">WordPress API</span>
                                <span class="topbar-system-state text-secondary js-topbar-state-wrap">
                                    <span class="topbar-status-dot js-topbar-dot" style="background-color:#6b7280"></span>
                                    <span class="js-topbar-state-label"><?= esc(lang('App.system_status_connecting')) ?></span>
                                </span>
                            </div>
                            <div class="topbar-system-meta js-topbar-meta-response"><?= esc(lang('App.system_status_meta_response')) ?>: &mdash;</div>
                            <div class="topbar-system-meta js-topbar-meta-updated"><?= esc(lang('App.system_status_meta_updated')) ?>: &mdash;</div>
                        </div>
                        <div class="topbar-system-item topbar-system-item--compact" data-topbar-api="gateway">
                            <div class="topbar-system-header">
                                <span class="topbar-system-title">Gateway API</span>
                                <span class="topbar-system-state text-secondary js-topbar-state-wrap">
                                    <span class="topbar-status-dot js-topbar-dot" style="background-color:#6b7280"></span>
                                    <span class="js-topbar-state-label"><?= esc(lang('App.system_status_connecting')) ?></span>
                                </span>
                            </div>
                            <div class="topbar-system-meta js-topbar-meta-response"><?= esc(lang('App.system_status_meta_response')) ?>: &mdash;</div>
                            <div class="topbar-system-meta js-topbar-meta-updated"><?= esc(lang('App.system_status_meta_updated')) ?>: &mdash;</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-lg-auto flex-shrink-0 order-1 order-lg-2">
                        <div class="nav-item">
                            <div class="language-toggle">
                                <a href="<?= esc($huUrl) ?>" class="<?= $currentLocale === 'hu' ? 'active' : '' ?>">HU</a>
                                <span class="mx-1">|</span>
                                <a href="<?= esc($enUrl) ?>" class="<?= $currentLocale === 'en' ? 'active' : '' ?>">EN</a>
                            </div>
                        </div>
                        <div class="nav-item dropdown">
                            <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
                                <span class="avatar avatar-sm"><i class="ti ti-user"></i></span>
                                <div class="d-none d-xl-block ps-2 text-start">
                                    <div><?= esc($currentUserName) ?></div>
                                    <div class="mt-1 small text-secondary"><?= esc($currentUserEmail) ?></div>
                                </div>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                                <a href="<?= base_url('profile') ?>" class="dropdown-item"><i class="ti ti-user me-2"></i><?= lang('App.nav_profile') ?></a>
                                <a href="<?= base_url('logout') ?>" class="dropdown-item"><?= lang('App.nav_logout') ?></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle"><?= lang('App.overview') ?></div>
                        <h2 class="page-title"><?= $this->renderSection('page_title') ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success" role="alert"><?= esc((string) session()->getFlashdata('success')) ?></div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif; ?>
                <?= $this->renderSection('content') ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/js/tabler.min.js" defer></script>
<script>
window.addEventListener('load', function () {
    if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) {
        return;
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });
});
</script>
<script>
(function () {
    'use strict';

    /**
     * @param {Record<string, string>} severityColors
     * @param {string} severity
     * @returns {string}
     */
    function severityDotColor(severityColors, severity) {
        var key = String(severity || '').toLowerCase();
        if (severityColors[key]) {
            return severityColors[key];
        }

        return severityColors.offline;
    }

    /**
     * @param {boolean} online
     * @param {string} severity
     * @param {number|null|undefined} httpCode
     * @param {number|null|undefined} responseTimeMs
     * @param {string|null|undefined} errorMessage
     * @param {string} labelErrorFallback
     * @returns {string}
     */
    function buildDiagnosticTitle(online, severity, httpCode, responseTimeMs, errorMessage, labelErrorFallback) {
        if (online) {
            var sevLabel = String(severity || '').toLowerCase() === 'offline' ? 'OFFLINE' : String(severity || '').toUpperCase();
            var parts = [sevLabel];
            if (httpCode !== null && httpCode !== undefined) {
                parts.push(String(httpCode));
            }
            if (responseTimeMs !== null && responseTimeMs !== undefined) {
                parts.push(String(responseTimeMs) + ' ms');
            }

            return parts.join(' · ');
        }

        var err = String(errorMessage || '').trim();
        if (err === '') {
            err = labelErrorFallback;
        }

        return 'OFFLINE · ' + err;
    }

    /**
     * @param {HTMLElement} root
     * @param {string} apiKey
     * @param {Record<string, unknown>|null|undefined} conn
     * @param {Record<string, string>} labels
     * @param {Record<string, string>} severityColors
     * @param {string} apiTitle
     * @returns {void}
     */
    function applyConnection(root, apiKey, conn, labels, severityColors, apiTitle) {
        var block = root.querySelector('[data-topbar-api="' + apiKey + '"]');
        if (!block) {
            return;
        }

        var wrap = block.querySelector('.js-topbar-state-wrap');
        var dot = block.querySelector('.js-topbar-dot');
        var stateLabel = block.querySelector('.js-topbar-state-label');
        var metaResponse = block.querySelector('.js-topbar-meta-response');
        var metaUpdated = block.querySelector('.js-topbar-meta-updated');

        if (!conn || typeof conn !== 'object') {
            if (wrap) {
                wrap.classList.remove('text-success', 'text-danger', 'text-secondary');
                wrap.classList.add('text-danger');
            }
            if (dot) {
                dot.style.backgroundColor = severityColors.offline;
            }
            if (stateLabel) {
                stateLabel.textContent = labels.offline;
            }
            if (metaResponse) {
                metaResponse.textContent = labels.response + ': \u2014';
            }
            if (metaUpdated) {
                metaUpdated.textContent = labels.updated + ': \u2014';
            }
            block.removeAttribute('title');

            return;
        }

        var status = String(conn.status || 'offline').toLowerCase();
        var online = status === 'online';
        var severity = String(conn.severity || (online ? 'ok' : 'offline'));
        var httpCode = conn.http_code;
        var responseTimeMs = conn.response_time_ms;
        var errorMessage = conn.error_message;
        var lastChecked = String(conn.last_checked || '').trim();

        var diagnostic = buildDiagnosticTitle(
            online,
            severity,
            typeof httpCode === 'number' ? httpCode : null,
            typeof responseTimeMs === 'number' ? responseTimeMs : null,
            typeof errorMessage === 'string' ? errorMessage : null,
            labels.errorFallback
        );

        block.setAttribute('title', apiTitle + ': ' + diagnostic);

        if (wrap) {
            wrap.classList.remove('text-success', 'text-danger', 'text-secondary');
            wrap.classList.add(online ? 'text-success' : 'text-danger');
        }

        if (dot) {
            dot.style.backgroundColor = severityDotColor(severityColors, severity);
        }

        if (stateLabel) {
            stateLabel.textContent = online ? labels.online : labels.offline;
        }

        if (metaResponse) {
            var rt = typeof responseTimeMs === 'number' ? String(responseTimeMs) + ' ms' : '\u2014';
            metaResponse.textContent = labels.response + ': ' + rt;
        }

        if (metaUpdated) {
            metaUpdated.textContent = labels.updated + ': ' + (lastChecked !== '' ? lastChecked : '\u2014');
        }
    }

    /**
     * @param {HTMLElement} root
     * @param {Record<string, string>} labels
     * @returns {void}
     */
    function setConnecting(root, labels) {
        ['wordpress', 'gateway'].forEach(function (key) {
            var block = root.querySelector('[data-topbar-api="' + key + '"]');
            if (!block) {
                return;
            }

            var wrap = block.querySelector('.js-topbar-state-wrap');
            var dot = block.querySelector('.js-topbar-dot');
            var stateLabel = block.querySelector('.js-topbar-state-label');

            if (wrap) {
                wrap.classList.remove('text-success', 'text-danger');
                wrap.classList.add('text-secondary');
            }
            if (dot) {
                dot.style.backgroundColor = '#6b7280';
            }
            if (stateLabel) {
                stateLabel.textContent = labels.connecting;
            }
            block.removeAttribute('title');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('topbar-system-connections-root');
        if (!root || !root.dataset.sourceUrl) {
            return;
        }

        var labels = {
            online: root.dataset.labelOnline || 'Online',
            offline: root.dataset.labelOffline || 'Offline',
            connecting: root.dataset.labelConnecting || 'Connecting',
            errorFallback: root.dataset.labelErrorFallback || 'Connection error',
            response: root.dataset.labelResponse || 'Response',
            updated: root.dataset.labelUpdated || 'Updated'
        };

        var severityColors = {
            ok: '#22c55e',
            slow: '#facc15',
            warning: '#fb923c',
            offline: '#ef4444'
        };

        var sourceUrl = root.dataset.sourceUrl;

        /**
         * @returns {Promise<void>}
         */
        async function refresh() {
            try {
                var response = await fetch(sourceUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                if (!response.ok) {
                    applyConnection(root, 'wordpress', null, labels, severityColors, 'WordPress API');
                    applyConnection(root, 'gateway', null, labels, severityColors, 'Gateway API');

                    return;
                }

                /** @type {{ ok?: boolean, data?: Record<string, Record<string, unknown>> }} */
                var payload = await response.json();
                if (!payload || payload.ok !== true || !payload.data || typeof payload.data !== 'object') {
                    applyConnection(root, 'wordpress', null, labels, severityColors, 'WordPress API');
                    applyConnection(root, 'gateway', null, labels, severityColors, 'Gateway API');

                    return;
                }

                var data = payload.data;
                applyConnection(root, 'wordpress', data.wordpress, labels, severityColors, 'WordPress API');
                applyConnection(root, 'gateway', data.middleware, labels, severityColors, 'Gateway API');
            } catch (e) {
                applyConnection(root, 'wordpress', null, labels, severityColors, 'WordPress API');
                applyConnection(root, 'gateway', null, labels, severityColors, 'Gateway API');
            }
        }

        setConnecting(root, labels);
        refresh();
        window.setInterval(refresh, 30000);
    });
})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>