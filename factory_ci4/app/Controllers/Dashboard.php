<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PrinterModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\PrinterMiddlewareService;
use CodeIgniter\Database\BaseConnection;
use Config\Gateway;
use Config\Database;
use Config\Services;
use Throwable;

class Dashboard extends AdminBaseController
{
    public function index(): string
    {
        helper('log');

        $userModel = new UserModel();
        $printerModel = new PrinterModel();
        $orderModel = new OrderModel();
        $db = Database::connect();

        $totalUsers = (int) $userModel->countAllResults();
        $printerBaseQuery = $printerModel->select('id, name, status, has_ams');

        $hasActiveField = $db->tableExists('printers') && $db->fieldExists('is_active', 'printers');
        if ($hasActiveField) {
            $printerBaseQuery->where('is_active', 1);
        }

        $totalPrinters = (int) (clone $printerBaseQuery)->countAllResults();

        $users = $userModel
            ->select('id, name, email, role')
            ->orderBy('name', 'ASC')
            ->findAll();

        $roleRows = $userModel
            ->select('role, COUNT(*) AS total')
            ->groupBy('role')
            ->findAll();

        $roleDistribution = [];
        foreach ($roleRows as $row) {
            $role = (string) ($row['role'] ?? '');
            if ($role === '') {
                continue;
            }

            $roleDistribution[$role] = (int) ($row['total'] ?? 0);
        }

        $processingOrders = [];
        $totalOrders = 0;
        if ($db->tableExists('orders')) {
            $activeOrderQuery = $orderModel
                ->select('id, external_order_id, status, customer_name, created_at')
                ->whereIn('status', ['pending', 'processing']);

            $totalOrders = (int) (clone $activeOrderQuery)->countAllResults();
            $processingOrders = $orderModel
                ->select('id, external_order_id, status, customer_name, created_at')
                ->where('status', 'processing')
                ->orderBy('created_at', 'DESC')
                ->limit(5)
                ->findAll();
        }

        $activeJobsTotal   = 0;
        $activeJobs        = [];

        if ($db->tableExists('production_jobs')) {
            $activeJobsResult  = $this->fetchActiveProductionJobsForDashboard($db);
            $activeJobsTotal   = $activeJobsResult['total'];
            $activeJobs        = $activeJobsResult['jobs'];
        }

        $displayName = trim((string) session('name'));
        if ($displayName === '') {
            $displayName = 'User';
        }

        return view('dashboard/index', [
            'displayName' => $displayName,
            'totalUsers' => $totalUsers,
            'users' => $users,
            'roleDistribution' => $roleDistribution,
            'totalPrinters' => $totalPrinters,
            'totalOrders' => $totalOrders,
            'processingOrders' => $processingOrders,
            'activeJobs' => $activeJobs,
            'activeJobsTotal' => $activeJobsTotal,
        ]);
    }

    public function systemConnectionsLive()
    {
        helper('log');

        $systemConnections = [
            'wordpress' => $this->_checkWordPressConnection(),
            'middleware' => $this->_checkMiddlewareConnection(),
        ];

        $this->logSystemConnectionEventIfNeeded('wordpress', $systemConnections['wordpress']);
        $this->logSystemConnectionEventIfNeeded('middleware', $systemConnections['middleware']);

        return $this->response->setJSON([
            'ok' => true,
            'data' => $systemConnections,
        ]);
    }

    /**
     * Active dashboard jobs: FAILED, ASSIGNED, PRINTING with product and printer context.
     *
     * @return array{total: int, jobs: list<array<string, mixed>>}
     */
    private function fetchActiveProductionJobsForDashboard(BaseConnection $db): array
    {
        $statuses = ['FAILED', 'ASSIGNED', 'PRINTING'];

        $total = (int) $db->table('production_jobs')
            ->whereIn('status', $statuses)
            ->countAllResults();

        $builder = $db->table('production_jobs pj');
        $builder->select('pj.id, pj.status, pj.order_id, pj.printer_id, pj.estimated_minutes, pj.started_at');
        $builder->select('pr.name AS printer_name, pr.printer_model AS printer_model', false);
        $builder->select('o.external_order_id', false);
        $builder->join('printers pr', 'pr.id = pj.printer_id', 'left');
        $builder->join('orders o', 'o.id = pj.order_id', 'left');
        $builder->whereIn('pj.status', $statuses);
        $builder->orderBy("CASE pj.status WHEN 'FAILED' THEN 0 WHEN 'ASSIGNED' THEN 1 WHEN 'PRINTING' THEN 2 ELSE 3 END", 'ASC', false);
        $builder->orderBy('pj.started_at', 'DESC', false);
        $builder->orderBy('pj.id', 'DESC');
        $builder->limit(10);

        $rows = $builder->get()->getResultArray();

        $jobIds = array_values(array_filter(array_map(
            static fn (array $r): int => (int) ($r['id'] ?? 0),
            $rows
        )));

        $productNameByJobId = [];
        if ($jobIds !== [] && $db->tableExists('production_job_items')) {
            $itemRows = $db->table('production_job_items')
                ->select('production_job_items.job_id, products.name AS product_name')
                ->join('products', 'products.id = production_job_items.product_id', 'left')
                ->whereIn('production_job_items.job_id', $jobIds)
                ->orderBy('production_job_items.id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($itemRows as $itemRow) {
                $jid = (int) ($itemRow['job_id'] ?? 0);
                if ($jid > 0 && ! isset($productNameByJobId[$jid])) {
                    $productNameByJobId[$jid] = trim((string) ($itemRow['product_name'] ?? ''));
                }
            }
        }

        $jobs = [];
        foreach ($rows as $row) {
            $jobId = (int) ($row['id'] ?? 0);
            $status = strtoupper(trim((string) ($row['status'] ?? '')));
            $productName = $jobId > 0 ? ($productNameByJobId[$jobId] ?? '') : '';

            $printerName  = trim((string) ($row['printer_name'] ?? ''));
            $printerModel = trim((string) ($row['printer_model'] ?? ''));
            $printerLine  = $this->formatDashboardJobPrinterLine($printerName, $printerModel);

            $orderIdInternal = (int) ($row['order_id'] ?? 0);
            $externalOrderId = $row['external_order_id'] ?? null;
            $externalTrimmed = is_string($externalOrderId) ? trim($externalOrderId) : '';
            if ($externalTrimmed === '' && is_numeric($externalOrderId)) {
                $externalTrimmed = trim((string) $externalOrderId);
            }

            $orderLabel = lang('App.dashboard_job_order_none');
            if ($externalTrimmed !== '') {
                $orderLabel = '#' . $externalTrimmed;
            } elseif ($orderIdInternal > 0) {
                $orderLabel = lang('App.orders_id_prefix') . ' #' . $orderIdInternal;
            }

            $estMinutes = $row['estimated_minutes'];
            $estimatedLabel = $this->formatDashboardEstimatedMinutes($estMinutes);

            $statusLabel = match ($status) {
                'FAILED' => lang('App.dashboard_job_status_failed'),
                'ASSIGNED' => lang('App.dashboard_job_status_assigned'),
                'PRINTING' => lang('App.dashboard_job_status_printing'),
                default => $status,
            };

            $jobs[] = [
                'id' => $jobId,
                'status' => $status,
                'status_label' => $statusLabel,
                'product_name' => $productName,
                'printer_line' => $printerLine,
                'estimated_minutes' => $estMinutes !== null && $estMinutes !== '' ? (int) $estMinutes : null,
                'estimated_label' => $estimatedLabel,
                'order_id' => $orderIdInternal > 0 ? $orderIdInternal : null,
                'order_label' => $orderLabel,
                'modal_payload' => [
                    'jobId' => $jobId,
                    'order' => $orderLabel,
                    'product' => $productName !== '' ? $productName : lang('App.dashboard_job_value_unknown'),
                    'printer' => $printerLine !== '' ? $printerLine : lang('App.dashboard_job_value_unknown'),
                    'estimated' => $estimatedLabel,
                    'status' => $statusLabel,
                ],
            ];
        }

        return [
            'total' => $total,
            'jobs' => $jobs,
        ];
    }

    private function formatDashboardJobPrinterLine(string $printerName, string $printerModel): string
    {
        if ($printerName !== '' && $printerModel !== '' && strcasecmp($printerName, $printerModel) !== 0) {
            return $printerName . ' (' . $printerModel . ')';
        }

        if ($printerName !== '') {
            return $printerName;
        }

        return $printerModel;
    }

    private function formatDashboardEstimatedMinutes(mixed $minutes): string
    {
        if ($minutes === null || $minutes === '') {
            return lang('App.dashboard_job_estimated_unknown');
        }

        $n = (int) $minutes;
        if ($n < 1) {
            return lang('App.dashboard_job_estimated_unknown');
        }

        return lang('App.dashboard_job_estimated_minutes', [$n]);
    }

    public function ordersLive()
    {
        $orderModel = new OrderModel();
        $db = Database::connect();

        if (! $db->tableExists('orders')) {
            return $this->response->setJSON([
                'ok' => true,
                'active_orders_count' => 0,
                'processing_orders' => [],
            ]);
        }

        $activeCount = (int) $orderModel
            ->select('id')
            ->whereIn('status', ['pending', 'processing'])
            ->countAllResults();

        $processingOrders = $orderModel
            ->select('id, external_order_id, status, customer_name, created_at')
            ->where('status', 'processing')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->findAll();

        return $this->response->setJSON([
            'ok' => true,
            'active_orders_count' => $activeCount,
            'processing_orders' => $processingOrders,
        ]);
    }

    public function printersLive()
    {
        helper('log');

        try {
            $service = new PrinterMiddlewareService();
            $middlewarePrinters = $service->getAllPrinters();

            if (! is_array($middlewarePrinters)) {
                return $this->response
                    ->setStatusCode(503)
                    ->setJSON([
                        'ok' => false,
                        'message' => 'Printers unavailable',
                        'data' => [],
                    ]);
            }

            $printerModel = new PrinterModel();
            $nameRows = $printerModel->select('name, network_serial, ip_address')->findAll();

            $nameBySerial = [];
            $ipBySerial = [];
            foreach ($nameRows as $row) {
                $networkSerial = trim((string) ($row['network_serial'] ?? ''));
                if ($networkSerial === '') {
                    continue;
                }

                $key = strtolower($networkSerial);
                $name = trim((string) ($row['name'] ?? ''));
                if ($name !== '') {
                    $nameBySerial[$key] = $name;
                }

                $ipStored = trim((string) ($row['ip_address'] ?? ''));
                if ($ipStored !== '') {
                    $ipBySerial[$key] = $ipStored;
                }
            }

            $prepared = [];
            foreach ($middlewarePrinters as $printer) {
                if (! is_array($printer)) {
                    continue;
                }

                $serial = trim((string) ($printer['serial'] ?? ''));
                if ($serial === '') {
                    continue;
                }

                $key = strtolower($serial);
                $displayName = $nameBySerial[$key] ?? $serial;
                $gwIp = trim((string) ($printer['ip'] ?? $printer['ip_address'] ?? ''));
                $dbIp = $ipBySerial[$key] ?? '';
                $ip = $gwIp !== '' ? $gwIp : $dbIp;

                $prepared[] = [
                    'serial' => $serial,
                    'display_name' => $displayName,
                    'ip' => $ip,
                    'status' => strtoupper(trim((string) ($printer['status'] ?? 'IDLE'))),
                    'progress' => (float) ($printer['progress'] ?? 0),
                    'materials' => is_array($printer['materials'] ?? null) ? $printer['materials'] : [],
                    'has_ams' => (bool) ($printer['has_ams'] ?? false),
                    'is_busy' => (bool) ($printer['is_busy'] ?? false),
                ];
            }

            return $this->response->setJSON([
                'ok' => true,
                'data' => $prepared,
                'count' => count($prepared),
            ]);
        } catch (Throwable $e) {
            log_event('system_connection', null, 'ERROR', 'dashboard_printers_live_error', 'Failed to load middleware printers', [
                'message' => $e->getMessage(),
            ]);

            return $this->response
                ->setStatusCode(503)
                ->setJSON([
                    'ok' => false,
                    'message' => 'Printers unavailable',
                    'data' => [],
                ]);
        }
    }

    private function _checkWordPressConnection(): array
    {
        $baseUrl = $this->resolveWordPressBaseUrl();
        $endpoint = rtrim($baseUrl, '/') . '/wp-json/';
        $diagnostic = $this->baseConnectionDiagnostic($endpoint);
        $maxAttempts = 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $startedAt = microtime(true);

            try {
                $client = Services::curlrequest([
                    'timeout'         => 3,
                    'connect_timeout' => 3,
                    'http_errors'     => false,
                    'verify'          => false, // Disable SSL verification to prevent failures due to certificate issues
                ]);

                $response = $client->get($endpoint);
                $statusCode = $response->getStatusCode();

                $diagnostic['http_code'] = $statusCode;
                $diagnostic['response_time_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
                $diagnostic['response_time'] = $diagnostic['response_time_ms'];

                if ($statusCode !== 200) {
                    $diagnostic['status'] = 'offline';
                    $diagnostic['raw_error_type'] = 'http_error';
                    $diagnostic['error_message'] = $this->buildHttpErrorMessage($statusCode);

                    if ($attempt < $maxAttempts) {
                        log_message('warning', 'WordPress health check attempt {attempt} failed with HTTP {code}', [
                            'attempt' => $attempt,
                            'code' => $statusCode,
                        ]);
                        continue;
                    }

                    $diagnostic['severity'] = 'offline';

                    return $diagnostic;
                }

                $body = (string) $response->getBody();
                $decoded = json_decode($body, true);

                if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
                    $diagnostic['status'] = 'offline';
                    $diagnostic['raw_error_type'] = 'invalid_json';
                    $diagnostic['error_message'] = $this->looksLikeHtml($body)
                        ? 'Unexpected HTML response instead of JSON'
                        : 'Invalid JSON response from WordPress';

                    if ($attempt < $maxAttempts) {
                        log_message('warning', 'WordPress health check attempt {attempt} returned invalid JSON', [
                            'attempt' => $attempt,
                        ]);
                        continue;
                    }

                    $diagnostic['severity'] = 'offline';

                    return $diagnostic;
                }

                if (! is_array($decoded)) {
                    $diagnostic['status'] = 'offline';
                    $diagnostic['raw_error_type'] = 'unexpected_response';
                    $diagnostic['error_message'] = 'Unexpected response format from WordPress';

                    if ($attempt < $maxAttempts) {
                        log_message('warning', 'WordPress health check attempt {attempt} returned unexpected response', [
                            'attempt' => $attempt,
                        ]);
                        continue;
                    }

                    $diagnostic['severity'] = 'offline';

                    return $diagnostic;
                }

                $diagnostic['status'] = 'online';
                $diagnostic['severity'] = $this->determineSeverity($diagnostic['response_time_ms'], 'online');

                return $diagnostic;
            } catch (Throwable $e) {
                $errorInfo = $this->classifyConnectionError($e->getMessage(), 3000, 'wordpress');

                log_message('warning', 'WordPress health check attempt {attempt} failed: {message}', [
                    'attempt' => $attempt,
                    'message' => $e->getMessage(),
                    'type' => $errorInfo['type'],
                ]);

                $diagnostic['status'] = 'offline';
                $diagnostic['response_time_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
                $diagnostic['response_time'] = $diagnostic['response_time_ms'];
                $diagnostic['error_message'] = $errorInfo['message'];
                $diagnostic['raw_error_type'] = $errorInfo['type'];
                $diagnostic['severity'] = 'offline';

                if ($attempt === $maxAttempts) {
                    return $diagnostic;
                }
            }
        }

        return $diagnostic;
    }

    private function _checkMiddlewareConnection(): array
    {
        $gatewayConfig = config(Gateway::class);
        $endpoint = rtrim((string) $gatewayConfig->apiUrl, '/') . '/health';
        $startedAt = microtime(true);
        $diagnostic = $this->baseConnectionDiagnostic($endpoint);

        try {
            $headers = [];
            $apiKey = trim((string) $gatewayConfig->apiKey);
            if ($apiKey !== '') {
                $headers['x-api-key'] = $apiKey;
            }

            $client = Services::curlrequest([
                'timeout'         => 3,
                'connect_timeout' => 2,
                'http_errors'     => false,
                'headers'         => $headers,
            ]);

            $response = $client->get($endpoint);
            $statusCode = $response->getStatusCode();
            $diagnostic['http_code'] = $statusCode;
            $diagnostic['response_time_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
            $diagnostic['response_time'] = $diagnostic['response_time_ms'];

            if ($statusCode !== 200) {
                $diagnostic['status'] = 'offline';
                $diagnostic['raw_error_type'] = 'http_error';
                $diagnostic['error_message'] = $this->buildHttpErrorMessage($statusCode);
                $diagnostic['severity'] = 'offline';

                return $diagnostic;
            }

            $body = (string) $response->getBody();
            $json = json_decode($body, true);
            if ($json === null && json_last_error() !== JSON_ERROR_NONE) {
                $diagnostic['status'] = 'offline';
                $diagnostic['raw_error_type'] = 'invalid_json';
                $diagnostic['error_message'] = $this->looksLikeHtml($body)
                    ? 'Unexpected HTML response instead of JSON'
                    : 'Invalid JSON response from middleware';
                $diagnostic['severity'] = 'offline';

                return $diagnostic;
            }

            $isOk = is_array($json) && (($json['status'] ?? null) === 'ok');

            $uptime = null;
            if ($isOk && isset($json['uptime']) && is_numeric($json['uptime'])) {
                $uptime = (int) $json['uptime'];
            }

            $diagnostic['status'] = $isOk ? 'online' : 'offline';
            $diagnostic['uptime'] = $uptime;
            $diagnostic['uptime_human'] = $uptime !== null ? $this->formatUptime($uptime) : null;
            $diagnostic['memory'] = is_array($json) ? ($json['memory'] ?? null) : null;
            $diagnostic['version'] = is_array($json) ? ($json['version'] ?? null) : null;

            if (! $isOk) {
                $diagnostic['raw_error_type'] = 'unexpected_status';
                $returnedStatus = is_array($json) ? (string) ($json['status'] ?? 'unknown') : 'unknown';
                $diagnostic['error_message'] = 'Health endpoint returned status not ok (' . $returnedStatus . ')';
                $diagnostic['severity'] = 'offline';
            } else {
                $diagnostic['severity'] = $this->determineSeverity($diagnostic['response_time_ms'], 'online');
            }

            return $diagnostic;
        } catch (Throwable $e) {
            $errorInfo = $this->classifyConnectionError($e->getMessage(), 3000, 'middleware');

            log_message('warning', 'Middleware health check failed: {message}', [
                'message' => $e->getMessage(),
                'type' => $errorInfo['type'],
            ]);

            $diagnostic['status'] = 'offline';
            $diagnostic['response_time_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
            $diagnostic['response_time'] = $diagnostic['response_time_ms'];
            $diagnostic['error_message'] = $errorInfo['message'];
            $diagnostic['raw_error_type'] = $errorInfo['type'];
            $diagnostic['severity'] = 'offline';

            return $diagnostic;
        }
    }

    private function baseConnectionDiagnostic(string $endpoint): array
    {
        return [
            'status' => 'offline',
            'severity' => 'offline',
            'http_code' => null,
            'endpoint' => $this->sanitizeEndpointForDisplay($endpoint),
            'response_time' => null,
            'response_time_ms' => null,
            'error_message' => null,
            'raw_error_type' => null,
            'last_checked' => date('Y-m-d H:i:s'),
            'uptime' => null,
            'uptime_human' => null,
            'memory' => null,
            'version' => null,
        ];
    }

    private function determineSeverity(?int $responseTimeMs, string $status): string
    {
        if ($status !== 'online') {
            return 'offline';
        }

        $value = (int) ($responseTimeMs ?? 0);
        if ($value > 1000) {
            return 'warning';
        }

        if ($value >= 500) {
            return 'slow';
        }

        return 'ok';
    }

    private function logSystemConnectionEventIfNeeded(string $source, array $connection): void
    {
        try {
            $cache = Services::cache();
            $cacheKey = 'system_connection_state_' . $source;

            $current = [
                'status' => (string) ($connection['status'] ?? 'offline'),
                'severity' => (string) ($connection['severity'] ?? 'offline'),
                'http_code' => $connection['http_code'] ?? null,
                'response_time_ms' => $connection['response_time_ms'] ?? null,
                'error_message' => (string) ($connection['error_message'] ?? ''),
                'raw_error_type' => (string) ($connection['raw_error_type'] ?? ''),
                'endpoint' => (string) ($connection['endpoint'] ?? ''),
                'last_checked' => (string) ($connection['last_checked'] ?? ''),
            ];

            $previous = $cache->get($cacheKey);
            $hasPrevious = is_array($previous);

            $statusChanged = $hasPrevious && (($previous['status'] ?? '') !== $current['status']);
            $severityChanged = $hasPrevious && (($previous['severity'] ?? '') !== $current['severity']);
            $errorChanged = $current['error_message'] !== '' && (! $hasPrevious || ($previous['error_message'] ?? '') !== $current['error_message']);

            if (! $statusChanged && ! $severityChanged && ! $errorChanged) {
                $cache->save($cacheKey, $current, 86400);
                return;
            }

            $level = 'INFO';
            $code = 'system_connection_update';
            $message = ucfirst($source) . ' connection updated';

            if ($statusChanged) {
                $level = $current['status'] === 'offline' ? 'ERROR' : 'INFO';
                $code = 'system_connection_status_changed';
                $message = ucfirst($source) . ' became ' . $current['status'];
            } elseif ($severityChanged) {
                $level = in_array($current['severity'], ['warning', 'offline'], true) ? 'WARNING' : 'INFO';
                $code = 'system_connection_severity_changed';
                $message = ucfirst($source) . ' severity changed to ' . strtoupper($current['severity']);
            } elseif ($errorChanged) {
                $level = 'ERROR';
                $code = 'system_connection_error';
                $message = ucfirst($source) . ' connection error: ' . $current['error_message'];
            }

            log_event('system_connection', null, $level, $code, $message, [
                'source' => $source,
                'status' => $current['status'],
                'severity' => $current['severity'],
                'http_code' => $current['http_code'],
                'response_time_ms' => $current['response_time_ms'],
                'endpoint' => $current['endpoint'],
                'error_message' => $current['error_message'],
                'raw_error_type' => $current['raw_error_type'],
                'last_checked' => $current['last_checked'],
            ]);

            $cache->save($cacheKey, $current, 86400);
        } catch (Throwable $e) {
            log_message('warning', 'System connection event logging failed: {message}', [
                'message' => $e->getMessage(),
                'source' => $source,
            ]);
        }
    }

    private function sanitizeEndpointForDisplay(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return $endpoint;
        }

        $sanitized = $parts['scheme'] . '://' . $parts['host'];

        if (isset($parts['port'])) {
            $sanitized .= ':' . (int) $parts['port'];
        }

        if (isset($parts['path'])) {
            $sanitized .= $parts['path'];
        }

        return $sanitized;
    }

    private function classifyConnectionError(string $rawMessage, int $timeoutMs, string $service): array
    {
        $message = strtolower($rawMessage);

        if (str_contains($message, 'timed out') || str_contains($message, 'timeout') || str_contains($message, 'operation timed out')) {
            return [
                'type' => 'timeout',
                'message' => 'Timeout after ' . $timeoutMs . ' ms',
            ];
        }

        if (str_contains($message, 'could not resolve host') || str_contains($message, 'name or service not known') || str_contains($message, 'getaddrinfo')) {
            return [
                'type' => 'dns_error',
                'message' => 'DNS resolution failed',
            ];
        }

        if (str_contains($message, 'ssl') || str_contains($message, 'certificate') || str_contains($message, 'tls')) {
            return [
                'type' => 'ssl_error',
                'message' => 'SSL/TLS handshake failed',
            ];
        }

        if (str_contains($message, 'connection refused') || str_contains($message, 'failed to connect') || str_contains($message, 'econnrefused')) {
            return [
                'type' => 'connection_refused',
                'message' => $service === 'middleware'
                    ? 'Connection refused: middleware is not running'
                    : 'Connection refused by remote server',
            ];
        }

        return [
            'type' => 'connection_error',
            'message' => 'Connection failed: ' . trim($rawMessage),
        ];
    }

    private function buildHttpErrorMessage(int $statusCode): string
    {
        return match ($statusCode) {
            403 => 'HTTP 403 Unauthorized',
            404 => 'HTTP 404 Not Found',
            500 => 'HTTP 500 Internal Server Error',
            default => 'HTTP ' . $statusCode,
        };
    }

    private function looksLikeHtml(string $body): bool
    {
        $trimmed = ltrim($body);

        return str_starts_with(strtolower($trimmed), '<!doctype html')
            || str_starts_with(strtolower($trimmed), '<html')
            || str_contains(strtolower($trimmed), '<body');
    }

    private function resolveWordPressBaseUrl(): string
    {
        $candidates = [
            env('woocommerce.url'),
            env('woocommerce.baseUrl'),
            env('wordpress.url'),
            env('wordpress.baseUrl'),
            env('external.wordpressUrl'),
            env('external.woocommerceUrl'),
            'https://exkluziv3d.hu',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return 'https://exkluziv3d.hu';
    }

    private function formatUptime(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }

        $minutes = intdiv($seconds, 60);
        $remainingSeconds = $seconds % 60;

        if ($minutes < 60) {
            return $minutes . 'm ' . $remainingSeconds . 's';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;
        $remainingSeconds = $seconds % 60;

        if ($hours < 24) {
            return $hours . 'h ' . $remainingMinutes . 'm ' . $remainingSeconds . 's';
        }

        $days = intdiv($hours, 24);
        $remainingHours = $hours % 24;

        return $days . 'd ' . $remainingHours . 'h';
    }
}