<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PrinterModel;
use App\Models\ProductionJobModel;

/**
 * Syncs PRINTING jobs with gateway print-status: DONE on success, FAILED on interrupt.
 */
class PrintingJobLifecycleSyncService
{
    /**
     * Gateway may expose Bambu lifecycle as `state` (e.g. FINISH) or `status`.
     *
     * @param array<string, mixed> $payload
     */
    private function normalizeGatewayState(array $payload): string
    {
        foreach (['state', 'status'] as $key) {
            if (! array_key_exists($key, $payload)) {
                continue;
            }

            $v = strtoupper(trim((string) $payload[$key]));
            if ($v !== '') {
                return $v;
            }
        }

        return '';
    }

    public function syncCompletedFromPrinterTelemetry(): int
    {
        $jobModel = new ProductionJobModel();
        $printerModel = new PrinterModel();
        $middleware = new PrinterMiddlewareService();

        $printing = $jobModel
            ->where('status', 'PRINTING')
            ->where('printer_id IS NOT NULL', null, false)
            ->findAll();

        if ($printing === []) {
            return 0;
        }

        $printerIds = array_values(array_unique(array_filter(array_map(
            static fn (array $j): int => (int) ($j['printer_id'] ?? 0),
            $printing
        ))));

        if ($printerIds === []) {
            return 0;
        }

        $serialByPrinterId = [];
        foreach ($printerModel->whereIn('id', $printerIds)->findAll() as $row) {
            $pid = (int) ($row['id'] ?? 0);
            if ($pid > 0) {
                $serialByPrinterId[$pid] = trim((string) ($row['network_serial'] ?? ''));
            }
        }

        $updated = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($printing as $job) {
            $jid = (int) ($job['id'] ?? 0);
            $pid = (int) ($job['printer_id'] ?? 0);
            if ($jid <= 0 || $pid <= 0) {
                continue;
            }

            $serial = $serialByPrinterId[$pid] ?? '';
            if ($serial === '') {
                continue;
            }

            $ps = $middleware->getPrintStatus($serial);
            if (! is_array($ps) || empty($ps['success'])) {
                continue;
            }

            $gw = $this->normalizeGatewayState($ps);

            if (in_array($gw, ['RUNNING', 'PREPARE'], true)) {
                continue;
            }

            $progress = isset($ps['progress']) ? (int) round((float) $ps['progress']) : 0;
            $layer = array_key_exists('layer', $ps) ? (int) $ps['layer'] : null;
            $totalLayers = array_key_exists('total_layers', $ps) ? (int) $ps['total_layers'] : null;
            $layersComplete = $totalLayers !== null && $totalLayers > 0
                && $layer !== null && $layer >= $totalLayers;
            $successComplete = $progress >= 100 || $layersComplete;

            $markDone = $gw === 'FINISH'
                || $gw === 'FINISHED'
                || $gw === 'COMPLETE'
                || ($gw === 'IDLE' && $successComplete);

            if ($markDone) {
                $jobModel->update($jid, [
                    'status' => 'DONE',
                    'finished_at' => $now,
                ]);
                $updated++;

                log_event(
                    'production_job',
                    $jid,
                    'INFO',
                    'job_auto_completed',
                    'Job marked DONE from gateway print-status (completed).',
                    [
                        'job_id' => $jid,
                        'printer_id' => $pid,
                        'printer_serial' => $serial,
                        'gateway_state' => $gw,
                        'progress' => $progress,
                        'layer' => $layer,
                        'total_layers' => $totalLayers,
                    ]
                );

                continue;
            }

            if (! in_array($gw, ['IDLE', 'FAILED', 'CANCELLED'], true)) {
                continue;
            }

            $jobModel->update($jid, [
                'status' => 'FAILED',
                'finished_at' => $now,
            ]);
            $updated++;

            log_event(
                'production_job',
                $jid,
                'ERROR',
                'job_auto_failed',
                'Job marked FAILED; gateway reports print ended before completion.',
                [
                    'job_id' => $jid,
                    'printer_id' => $pid,
                    'printer_serial' => $serial,
                    'gateway_state' => $gw,
                    'progress' => $progress,
                    'layer' => $layer,
                    'total_layers' => $totalLayers,
                ]
            );
        }

        return $updated;
    }
}
