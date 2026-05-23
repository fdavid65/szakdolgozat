<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OrderModel;
use App\Models\PrinterModel;
use App\Models\ProductionJobModel;

/**
 * Builds a snapshot of per-printer queues for the workload board.
 * Total minutes per printer match the availability term (a_p) used in {@see JobAssignmentEvaluator}
 * when summing existing assigned and printing work on that printer.
 */
class PrinterWorkloadBoardService
{
    /**
     * @return list<array{
     *     printer_id: int,
     *     name: string,
     *     db_status: string,
     *     is_online: bool,
     *     total_a_p_minutes: int,
     *     current_print_progress: int,
     *     queue: list<array{
     *         job_id: int,
     *         order_internal_id: string,
     *         t_j: int,
     *         status: string,
     *         updated_at: string|null
     *     }>
     * }>
     */
    public function buildSnapshot(): array
    {
        $printerModel = new PrinterModel();
        $jobModel = new ProductionJobModel();
        $orderModel = new OrderModel();
        $workloadSvc = new JobWorkloadMinutesService();
        $middleware = new PrinterMiddlewareService();
        $gatewayPrinters = $middleware->getAllPrinters();
        $statusLookup = [];
        $gatewayAvailable = false;
        if (is_array($gatewayPrinters) && $gatewayPrinters !== []) {
            if (isset($gatewayPrinters['data']) && is_array($gatewayPrinters['data'])) {
                $gatewayPrinters = $gatewayPrinters['data'];
            }
            if (is_array($gatewayPrinters) && $gatewayPrinters !== []) {
                foreach ($gatewayPrinters as $gatewayPrinter) {
                    if (! is_array($gatewayPrinter)) {
                        continue;
                    }
                    $status = trim((string) ($gatewayPrinter['status'] ?? ''));
                    if ($status === '') {
                        continue;
                    }
                    $serial = trim((string) ($gatewayPrinter['serial'] ?? $gatewayPrinter['network_serial'] ?? ''));
                    if ($serial !== '') {
                        $statusLookup['serial:' . $serial] = $status;
                        $gatewayAvailable = true;
                    }
                    $gatewayPrinterId = isset($gatewayPrinter['printer_id']) && is_numeric($gatewayPrinter['printer_id'])
                        ? (int) $gatewayPrinter['printer_id']
                        : 0;
                    if ($gatewayPrinterId > 0) {
                        $statusLookup['id:' . $gatewayPrinterId] = $status;
                        $gatewayAvailable = true;
                    }
                }
            }
        }

        $printers = $printerModel->orderBy('name', 'ASC')->findAll();

        $snapshot = [];

        foreach ($printers as $printer) {
            $printerId = (int) ($printer['id'] ?? 0);
            if ($printerId <= 0) {
                continue;
            }

            $jobs = $jobModel
                ->where('printer_id', $printerId)
                ->whereIn('status', ['ASSIGNED', 'PRINTING'])
                ->orderBy("CASE WHEN status = 'PRINTING' THEN 0 ELSE 1 END", 'ASC', false)
                ->orderBy('updated_at', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();

            $orderIds = array_values(array_unique(array_filter(array_map(
                static fn (array $j): int => (int) ($j['order_id'] ?? 0),
                $jobs
            ))));

            $internalByOrderId = [];
            if ($orderIds !== []) {
                foreach ($orderModel->select('id, internal_id')->whereIn('id', $orderIds)->findAll() as $orderRow) {
                    $oid = (int) ($orderRow['id'] ?? 0);
                    if ($oid > 0) {
                        $internalByOrderId[$oid] = trim((string) ($orderRow['internal_id'] ?? ''));
                    }
                }
            }

            $queue = [];
            $totalMinutes = 0;
            $serial = trim((string) ($printer['network_serial'] ?? ''));
            $printStatus = $serial !== '' ? $middleware->getPrintStatus($serial) : null;
            $currentPrintProgress = PrinterMiddlewareService::printProgressPercentFromPrintStatus($printStatus);

            foreach ($jobs as $job) {
                $jobId = (int) ($job['id'] ?? 0);
                $orderId = (int) ($job['order_id'] ?? 0);
                $status = strtoupper(trim((string) ($job['status'] ?? '')));
                $tJ = $workloadSvc->effectiveMinutesForQueueContribution($job, $serial, $printStatus);

                $internal = $internalByOrderId[$orderId] ?? '';
                if ($internal === '' && $orderId > 0) {
                    $internal = '#' . $orderId;
                }

                if ($internal === '') {
                    $internal = '—';
                }

                $totalMinutes += $tJ;

                $updatedAt = $job['updated_at'] ?? null;
                $queue[] = [
                    'job_id' => $jobId,
                    'order_internal_id' => $internal,
                    't_j' => $tJ,
                    'status' => $status,
                    'updated_at' => is_string($updatedAt) ? $updatedAt : null,
                ];
            }

            $gatewayStatus = 'offline';
            if ($serial !== '' && isset($statusLookup['serial:' . $serial])) {
                $gatewayStatus = (string) $statusLookup['serial:' . $serial];
            } elseif (isset($statusLookup['id:' . $printerId])) {
                $gatewayStatus = (string) $statusLookup['id:' . $printerId];
            }
            $isOnline = $gatewayAvailable && strtolower(trim($gatewayStatus)) !== 'offline';

            $snapshot[] = [
                'printer_id' => $printerId,
                'name' => (string) ($printer['name'] ?? ''),
                'db_status' => (string) ($printer['status'] ?? ''),
                'is_online' => $isOnline,
                'total_a_p_minutes' => $totalMinutes,
                'current_print_progress' => $currentPrintProgress,
                'queue' => $queue,
            ];
        }

        return $snapshot;
    }
}
