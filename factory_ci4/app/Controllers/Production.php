<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProductionJobModel;
use App\Models\PrinterModel;
use App\Models\ProductionJobItemModel;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\ProductSpecModel;
use App\Models\UserModel;
use App\Services\PrintingJobLifecycleSyncService;
use App\Services\PrintJobService;
use App\Services\PrinterWorkloadBoardService;
use Config\Database;
use Config\Services;

class Production extends AdminBaseController
{
    public function index()
    {
        (new PrintingJobLifecycleSyncService())->syncCompletedFromPrinterTelemetry();

        $jobModel = new ProductionJobModel();
        $jobs = $jobModel->orderBy('id', 'DESC')->findAll();
        $printerModel = new PrinterModel();
        $printerNamesById = [];
        foreach ($printerModel->findAll() as $printer) {
            $printerId = (int) ($printer['id'] ?? 0);
            if ($printerId > 0) {
                $printerNamesById[$printerId] = (string) ($printer['name'] ?? '');
            }
        }

        foreach ($jobs as &$job) {
            $printerId = (int) ($job['printer_id'] ?? 0);
            $job['printer_name'] = $printerId > 0 ? ($printerNamesById[$printerId] ?? null) : null;
        }
        unset($job);

        $jobIds = array_values(array_filter(array_map(
            static fn (array $j): int => (int) ($j['id'] ?? 0),
            $jobs
        )));
        $productNameByJobId = [];
        if ($jobIds !== []) {
            $db = Database::connect();
            if ($db->tableExists('production_job_items')) {
                $rows = $db->table('production_job_items')
                    ->select('production_job_items.job_id, products.name AS product_name')
                    ->join('products', 'products.id = production_job_items.product_id', 'left')
                    ->whereIn('production_job_items.job_id', $jobIds)
                    ->orderBy('production_job_items.id', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $jid = (int) ($row['job_id'] ?? 0);
                    if ($jid > 0 && ! isset($productNameByJobId[$jid])) {
                        $productNameByJobId[$jid] = trim((string) ($row['product_name'] ?? ''));
                    }
                }
            }
        }

        foreach ($jobs as &$job) {
            $jid = (int) ($job['id'] ?? 0);
            $job['product_name'] = $jid > 0 ? ($productNameByJobId[$jid] ?? '') : '';
        }
        unset($job);

        $orderIds = array_values(array_unique(array_filter(array_map(
            static fn (array $j): int => (int) ($j['order_id'] ?? 0),
            $jobs
        ))));

        $orderById = [];
        if ($orderIds !== []) {
            $orderModel = new OrderModel();
            foreach ($orderModel->whereIn('id', $orderIds)->findAll() as $orderRow) {
                $oid = (int) ($orderRow['id'] ?? 0);
                if ($oid > 0) {
                    $orderById[$oid] = $orderRow;
                }
            }
        }

        $groups = [];
        foreach ($jobs as $job) {
            $oid = (int) ($job['order_id'] ?? 0);
            $key = $oid > 0 ? 'o_' . $oid : 'no_order';
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'order_id' => $oid,
                    'order' => $oid > 0 ? ($orderById[$oid] ?? null) : null,
                    'jobs' => [],
                ];
            }
            $groups[$key]['jobs'][] = $job;
        }

        $groupList = array_values($groups);
        foreach ($groupList as &$g) {
            usort($g['jobs'], static function (array $x, array $y): int {
                return (int) ($y['id'] ?? 0) <=> (int) ($x['id'] ?? 0);
            });
        }
        unset($g);

        usort($groupList, static function (array $a, array $b): int {
            $aOid = (int) ($a['order_id'] ?? 0);
            $bOid = (int) ($b['order_id'] ?? 0);
            if ($aOid === 0 && $bOid !== 0) {
                return 1;
            }
            if ($aOid !== 0 && $bOid === 0) {
                return -1;
            }

            return $bOid <=> $aOid;
        });

        $rationalesByJobId = [];
        foreach ($jobs as $job) {
            $jid = (int) ($job['id'] ?? 0);
            $raw = $job['assignment_rationale'] ?? null;
            if ($jid > 0 && is_array($raw) && $raw !== []) {
                $rationalesByJobId[$jid] = $raw;
            }
        }

        $printerWorkloadBoard = (new PrinterWorkloadBoardService())->buildSnapshot();

        $jobsTableRows = [];
        foreach ($groupList as $grp) {
            $order = $grp['order'] ?? null;
            $oid = (int) ($grp['order_id'] ?? 0);
            $internal = is_array($order) ? trim((string) ($order['internal_id'] ?? '')) : '';
            $cust = is_array($order) ? trim((string) ($order['customer_name'] ?? '')) : '';
            $orderDisplay = $internal !== '' ? $internal : ($oid > 0 ? '#' . $oid : lang('App.production_no_order_link'));
            $customerDisplay = $cust !== '' ? $cust : lang('App.production_unknown_customer');

            foreach ($grp['jobs'] ?? [] as $job) {
                if (! is_array($job)) {
                    continue;
                }
                $jobsTableRows[] = array_merge($job, [
                    '_order_display' => $orderDisplay,
                    '_customer_display' => $customerDisplay,
                    '_order_id' => $oid,
                ]);
            }
        }

        usort(
            $jobsTableRows,
            static fn (array $a, array $b): int => (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0)
        );

        $printersForFilter = [];
        foreach ($printerModel->orderBy('name', 'ASC')->findAll() as $printerRow) {
            $pid = (int) ($printerRow['id'] ?? 0);
            if ($pid > 0) {
                $printersForFilter[] = [
                    'id' => $pid,
                    'name' => (string) ($printerRow['name'] ?? ''),
                ];
            }
        }

        return view('production/jobs', [
            'groups' => $groupList,
            'jobs_table_rows' => $jobsTableRows,
            'rationalesByJobId' => $rationalesByJobId,
            'printer_workloads' => $printerWorkloadBoard,
            'printers_for_filter' => $printersForFilter,
        ]);
    }

    public function retryAssignment()
    {
        $jobModel = new ProductionJobModel();
        $waiting = $jobModel
            ->where('status', 'WAITING_FOR_RESOURCES')
            ->where('printer_id IS NULL', null, false)
            ->findAll();

        $assigned = 0;
        foreach ($waiting as $row) {
            $jid = (int) ($row['id'] ?? 0);
            if ($jid <= 0) {
                continue;
            }

            $result = Services::jobAssigner()->assignJob($jid);
            if (! empty($result['assigned'])) {
                $assigned++;
            }
        }

        return redirect()->to('/jobs')->with(
            'success',
            lang('App.production_retry_assignment_done', ['count' => $assigned, 'total' => count($waiting)])
        );
    }

    public function changeStatus($id)
    {
        $newStatus = (string) $this->request->getPost('status');
        $allowed = ['PENDING', 'WAITING_FOR_RESOURCES', 'ASSIGNED', 'PRINTING', 'FAILED', 'DONE', 'CANCELLED'];

        if (! in_array($newStatus, $allowed, true)) {
            return redirect()->to('/jobs')->with('error', lang('App.production_invalid_status'));
        }

        $jobModel = new ProductionJobModel();
        $job = $jobModel->find((int) $id);
        if (! $job) {
            return redirect()->to('/jobs')->with('error', lang('App.production_job_not_found'));
        }

        $currentStatus = strtoupper(trim((string) ($job['status'] ?? '')));
        if (in_array($currentStatus, ['WAITING_FOR_RESOURCES', 'DONE'], true)) {
            return redirect()->to('/jobs')->with('error', lang('App.production_status_change_blocked'));
        }

        $jobModel->update((int) $id, ['status' => $newStatus]);

        return redirect()->to('/jobs')->with('success', lang('App.production_status_updated'));
    }

    public function dispatchJob(int $jobId)
    {
        if (! $this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON([
                'success' => false,
                'message' => 'Method not allowed.',
            ]);
        }

        $bedRaw = $this->request->getPost('bed_verified');
        $bedOk = $bedRaw === '1' || $bedRaw === 1 || $bedRaw === true
            || (is_string($bedRaw) && strtolower($bedRaw) === 'true');
        if (! $bedOk) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_bed_not_confirmed'),
            ]);
        }

        if ($jobId <= 0) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.production_job_not_found'),
            ]);
        }

        $jobModel = new ProductionJobModel();
        $job = $jobModel->find($jobId);
        if (! is_array($job)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.production_job_not_found'),
            ]);
        }

        $status = strtoupper(trim((string) ($job['status'] ?? '')));
        if ($status !== 'ASSIGNED') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_invalid_status'),
            ]);
        }

        $printerId = (int) ($job['printer_id'] ?? 0);
        if ($printerId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_no_printer'),
            ]);
        }

        $printerModel = new PrinterModel();
        $printer = $printerModel->find($printerId);
        if (! is_array($printer)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_printer_not_found'),
            ]);
        }

        $serial = trim((string) ($printer['network_serial'] ?? ''));
        if ($serial === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_printer_no_serial'),
            ]);
        }

        $itemModel = new ProductionJobItemModel();
        $items = $itemModel->where('job_id', $jobId)->orderBy('id', 'ASC')->findAll();
        if ($items === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_no_items'),
            ]);
        }

        $firstItem = $items[0];
        $productId = (int) ($firstItem['product_id'] ?? 0);
        if ($productId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_no_product'),
            ]);
        }

        $specModel = new ProductSpecModel();
        $spec = $specModel->where('product_id', $productId)->orderBy('id', 'DESC')->first();
        if (! is_array($spec) || (int) ($spec['id'] ?? 0) <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_no_spec'),
            ]);
        }

        $specId = (int) $spec['id'];

        $printJobService = new PrintJobService();

        try {
            $result = $printJobService->prepareAndDispatch($productId, $specId, $serial, []);
        } catch (\Throwable $e) {
            log_message('error', 'Production::dispatchJob: ' . $e->getMessage());

            return $this->response->setStatusCode(502)->setJSON([
                'success' => false,
                'message' => lang('App.production_dispatch_gateway_error'),
            ]);
        }

        if (empty($result['success'])) {
            $code = (int) ($result['statusCode'] ?? 502);
            if ($code < 400 || $code > 599) {
                $code = 502;
            }

            return $this->response->setStatusCode($code)->setJSON([
                'success' => false,
                'message' => (string) ($result['message'] ?? lang('App.production_dispatch_failed')),
                'gateway' => $result['gateway'] ?? null,
            ]);
        }

        $jobModel->update($jobId, [
            'status' => 'PRINTING',
            'started_at' => date('Y-m-d H:i:s'),
        ]);

        log_event(
            'production_job',
            $jobId,
            'INFO',
            'job_dispatched_to_printer',
            'Production job sent to gateway for printing.',
            [
                'job_id' => $jobId,
                'printer_id' => $printerId,
                'printer_serial' => $serial,
                'product_id' => $productId,
                'spec_id' => $specId,
            ]
        );

        return $this->response->setJSON([
            'success' => true,
            'message' => lang('App.production_dispatch_success'),
        ]);
    }

    public function qualityChecks()
    {
        $filters = [
            'status' => strtoupper(trim((string) $this->request->getGet('status'))),
            'checked_by' => (int) $this->request->getGet('checked_by'),
            'q' => trim((string) $this->request->getGet('q')),
            'from' => trim((string) $this->request->getGet('from')),
            'to' => trim((string) $this->request->getGet('to')),
            'sort' => trim((string) $this->request->getGet('sort')),
        ];

        return $this->queue($filters);
    }

    public function queue(array $filters = [])
    {
        $itemModel = new ProductionJobItemModel();
        $printerModel = new PrinterModel();

        $finishedJobStatuses = ['DONE', 'FINISHED', 'COMPLETED'];

        $items = $itemModel
            ->select('production_job_items.*, production_jobs.printer_id, orders.id as order_id, orders.customer_name, products.name as product_name')
            ->join('production_jobs', 'production_jobs.id = production_job_items.job_id', 'inner')
            ->join('order_items', 'order_items.id = production_job_items.order_item_id', 'left')
            ->join('orders', 'orders.id = order_items.order_id', 'left')
            ->join('products', 'products.id = production_job_items.product_id', 'left')
            ->whereIn('production_jobs.status', $finishedJobStatuses)
            ->groupStart()
            ->where('production_job_items.qc_status', null)
            ->orWhere('production_job_items.qc_status', 'PENDING')
            ->groupEnd()
            ->orderBy('orders.id', 'DESC')
            ->orderBy('production_job_items.id', 'DESC')
            ->findAll();

        $printerNamesById = [];
        foreach ($printerModel->findAll() as $printer) {
            $printerId = (int) ($printer['id'] ?? 0);
            if ($printerId > 0) {
                $printerNamesById[$printerId] = (string) ($printer['name'] ?? '');
            }
        }

        foreach ($items as &$item) {
            $printerId = (int) ($item['printer_id'] ?? 0);
            $item['printer_name'] = $printerId > 0 ? ($printerNamesById[$printerId] ?? null) : null;
        }
        unset($item);

        return view('production/quality_checks', [
            'pendingItems' => $items,
            'history' => $this->getQcHistory($filters),
            'filters' => $filters,
            'sortOptions' => [
                'newest' => lang('App.orders_sort_newest'),
                'oldest' => lang('App.orders_sort_oldest'),
            ],
            'statusOptions' => [
                '' => lang('App.orders_filter_all'),
                'PASSED' => lang('App.quality_passed'),
                'FAILED' => lang('App.quality_failed'),
            ],
            'checkedByOptions' => $this->getQcCheckedByOptions(),
        ]);
    }

    private function getQcCheckedByOptions(): array
    {
        $userModel = new UserModel();
        $users = $userModel->orderBy('name', 'ASC')->findAll();

        $options = [
            '' => lang('App.quality_filter_all_checked_by') ?? lang('App.orders_filter_all'),
        ];

        foreach ($users as $user) {
            $userId = (int) ($user['id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $fullName = trim((string) ($user['name'] ?? ''));
            $email = trim((string) ($user['email'] ?? ''));
            $label = $fullName !== '' ? $fullName : ($email !== '' ? $email : ('User #' . $userId));
            $options[(string) $userId] = $label;
        }

        return $options;
    }

    private function getQcHistory(array $filters = []): array
    {
        $itemModel = new ProductionJobItemModel();

        $query = $itemModel
            ->select('production_job_items.id, production_job_items.job_id, production_job_items.qc_status, production_job_items.qc_notes, production_job_items.qc_checked_at, production_job_items.qc_checked_by, production_job_items.qc_checked_by_name, production_job_items.material_type, production_job_items.estimated_minutes, production_jobs.printer_id, orders.id as order_id, orders.customer_name, products.name as product_name, users.name as checked_user_name, users.email as checked_user_email')
            ->join('production_jobs', 'production_jobs.id = production_job_items.job_id', 'left')
            ->join('order_items', 'order_items.id = production_job_items.order_item_id', 'left')
            ->join('orders', 'orders.id = order_items.order_id', 'left')
            ->join('products', 'products.id = production_job_items.product_id', 'left')
            ->join('users', 'users.id = production_job_items.qc_checked_by', 'left')
            ->whereIn('production_job_items.qc_status', ['PASSED', 'FAILED']);

        if (! empty($filters['status']) && in_array($filters['status'], ['PASSED', 'FAILED'], true)) {
            $query->where('production_job_items.qc_status', $filters['status']);
        }

        if (! empty($filters['checked_by'])) {
            $query->where('production_job_items.qc_checked_by', $filters['checked_by']);
        }

        if (! empty($filters['q'])) {
            $query->groupStart()
                ->like('orders.customer_name', $filters['q'])
                ->orLike('products.name', $filters['q'])
                ->orLike('production_job_items.material_type', $filters['q'])
                ->orLike('production_job_items.qc_notes', $filters['q'])
                ->orLike('users.name', $filters['q'])
                ->orLike('users.email', $filters['q'])
                ->orLike('production_job_items.qc_checked_by_name', $filters['q'])
                ->groupEnd();
        }

        if (! empty($filters['from'])) {
            $query->where('production_job_items.qc_checked_at >=', $filters['from'] . ' 00:00:00');
        }

        if (! empty($filters['to'])) {
            $query->where('production_job_items.qc_checked_at <=', $filters['to'] . ' 23:59:59');
        }

        $sort = in_array(strtolower((string) ($filters['sort'] ?? 'newest')), ['newest', 'oldest'], true)
            ? strtolower((string) ($filters['sort'] ?? 'newest'))
            : 'newest';

        $query->orderBy('production_job_items.qc_checked_at', $sort === 'oldest' ? 'ASC' : 'DESC');

        $items = $query->findAll(50);

        $printerModel = new PrinterModel();
        $printerNamesById = [];
        foreach ($printerModel->findAll() as $printer) {
            $printerId = (int) ($printer['id'] ?? 0);
            if ($printerId > 0) {
                $printerNamesById[$printerId] = (string) ($printer['name'] ?? '');
            }
        }

        foreach ($items as &$item) {
            $printerId = (int) ($item['printer_id'] ?? 0);
            $item['printer_name'] = $printerId > 0 ? ($printerNamesById[$printerId] ?? null) : null;
        }
        unset($item);

        return $items;
    }

    /**
     * @return array{success: bool, message: string}
     */
    private function persistQualityCheckForItem(int $itemId, string $qcStatus, string $qcNotes): array
    {
        if (! in_array($qcStatus, ['PASSED', 'FAILED'], true)) {
            return [
                'success' => false,
                'message' => lang('App.quality_invalid_status') ?? 'Invalid quality check status.',
            ];
        }

        $itemModel = new ProductionJobItemModel();
        $item = $itemModel->find($itemId);

        if (! $item) {
            return [
                'success' => false,
                'message' => lang('App.quality_item_not_found') ?? 'Item not found',
            ];
        }

        $existingStatus = strtoupper(trim((string) ($item['qc_status'] ?? '')));
        if (in_array($existingStatus, ['PASSED', 'FAILED'], true)) {
            return [
                'success' => false,
                'message' => lang('App.quality_already_checked') ?? 'This item already has a quality check.',
            ];
        }

        $checkedBy = (int) (session()->get('user_id') ?? 0);
        if ($checkedBy <= 0) {
            $checkedBy = null;
        }

        $checkedByName = trim((string) session()->get('name'));
        if ($checkedByName === '') {
            $checkedByName = trim((string) session()->get('email'));
        }

        $updated = $itemModel->update($itemId, [
            'qc_status' => $qcStatus,
            'qc_notes' => $qcNotes !== '' ? $qcNotes : null,
            'qc_checked_at' => date('Y-m-d H:i:s'),
            'qc_checked_by' => $checkedBy,
            'qc_checked_by_name' => $checkedByName !== '' ? $checkedByName : null,
        ]);

        if (! $updated) {
            return [
                'success' => false,
                'message' => implode('; ', $itemModel->errors() ?: [lang('App.quality_save_error') ?? 'QC update failed']),
            ];
        }

        return ['success' => true, 'message' => ''];
    }

    public function saveQualityCheck()
    {
        $itemId = (int) $this->request->getPost('item_id');
        $qcStatus = strtoupper(trim((string) $this->request->getPost('qc_status')));
        $qcNotes = trim((string) $this->request->getPost('qc_notes') ?? '');

        $result = $this->persistQualityCheckForItem($itemId, $qcStatus, $qcNotes);

        if (! $result['success']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => $result['message'],
                ]);
            }

            return redirect()->to('/quality-checks')->with('error', $result['message']);
        }

        log_event(
            'quality_check',
            $itemId,
            'INFO',
            'quality_check_saved',
            'Quality check saved from form submit',
            [
                'item_id' => $itemId,
                'qc_status' => $qcStatus,
                'qc_notes' => $qcNotes,
                'checked_by' => session('user_id') ?? null,
            ]
        );

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('App.quality_saved') ?? 'QC check completed',
                'qc_status' => $qcStatus,
            ]);
        }

        return redirect()->to('/quality-checks')->with('success', lang('App.quality_saved') ?? 'QC check saved');
    }

    public function checkItem()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'AJAX only']);
        }

        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = [];
        }

        $itemId = (int) ($payload['item_id'] ?? $this->request->getPost('item_id') ?? 0);
        $qcStatus = strtoupper(trim((string) ($payload['qc_status'] ?? $this->request->getPost('qc_status') ?? '')));
        $qcNotes = trim((string) ($payload['qc_notes'] ?? $this->request->getPost('qc_notes') ?? ''));

        $result = $this->persistQualityCheckForItem($itemId, $qcStatus, $qcNotes);

        if (! $result['success']) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => $result['message'],
            ]);
        }

        log_event(
            'quality_check',
            $itemId,
            'INFO',
            'quality_check_saved',
            'Quality check saved from ajax',
            [
                'item_id' => $itemId,
                'qc_status' => $qcStatus,
                'qc_notes' => $qcNotes,
                'checked_by' => session('user_id') ?? null,
            ]
        );

        return $this->response->setJSON([
            'success' => true,
            'message' => lang('App.quality_saved') ?? 'QC check saved',
            'qc_status' => $qcStatus,
        ]);
    }

    public function deleteQualityCheck(int $id)
    {
        if ($id <= 0) {
            return redirect()->to('/quality-checks')->with('error', lang('App.quality_delete_error'));
        }

        $itemModel = new ProductionJobItemModel();
        $item = $itemModel->find($id);

        if (! is_array($item)) {
            return redirect()->to('/quality-checks')->with('error', lang('App.quality_delete_error'));
        }

        $st = strtoupper(trim((string) ($item['qc_status'] ?? '')));
        if (! in_array($st, ['PASSED', 'FAILED'], true)) {
            return redirect()->to('/quality-checks')->with('error', lang('App.quality_delete_error'));
        }

        $itemModel->update($id, [
            'qc_status' => null,
            'qc_notes' => null,
            'qc_checked_at' => null,
            'qc_checked_by' => null,
            'qc_checked_by_name' => null,
        ]);

        return redirect()->to('/quality-checks')->with('success', lang('App.quality_deleted'));
    }

    public function evaluateJob(int $id)
    {
        $jobModel = new ProductionJobModel();
        $job = $jobModel->find($id);
        if (! is_array($job)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.production_job_not_found'),
            ]);
        }

        $evaluator = Services::jobAssignmentEvaluator();
        $result = $evaluator->evaluate($id);

        if (! is_array($result['job'] ?? null)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.production_job_not_found'),
            ]);
        }

        $stored = $job['assignment_rationale'] ?? null;
        $storedArray = is_array($stored) ? $stored : null;

        return $this->response->setJSON([
            'success' => true,
            'evaluation' => $result,
            'stored_rationale' => $storedArray,
        ]);
    }
}