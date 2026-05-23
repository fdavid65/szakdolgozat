<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Effective queue minutes for a single active job (used for a_p / workload board).
 */
class JobWorkloadMinutesService
{
    public function __construct(
        private readonly ?PrinterMiddlewareService $middleware = null,
    ) {
    }

    /**
     * @param array<string, mixed>      $jobRow               production_jobs row
     * @param array<string, mixed>|null $printStatusPayload   optional cached {@see PrinterMiddlewareService::getPrintStatus} result
     */
    public function effectiveMinutesForQueueContribution(
        array $jobRow,
        string $printerSerial,
        ?array $printStatusPayload = null
    ): int {
        $status = strtoupper(trim((string) ($jobRow['status'] ?? '')));
        $est = max(0, (int) ($jobRow['estimated_minutes'] ?? 0));

        if ($status !== 'PRINTING') {
            return $est;
        }

        $mw = $this->middleware ?? new PrinterMiddlewareService();

        $fromPrintStatus = PrinterMiddlewareService::remainingMinutesFromPrintStatus($printStatusPayload);
        if ($fromPrintStatus === null && $printerSerial !== '') {
            $fromPrintStatus = PrinterMiddlewareService::remainingMinutesFromPrintStatus(
                $mw->getPrintStatus($printerSerial)
            );
        }
        if ($fromPrintStatus !== null) {
            return $fromPrintStatus;
        }

        if ($printerSerial !== '') {
            $live = PrinterMiddlewareService::remainingMinutesFromState($mw->getPrinterState($printerSerial));
            if ($live !== null) {
                return $live;
            }
        }

        $started = $jobRow['started_at'] ?? null;
        if (is_string($started) && $started !== '') {
            $startTs = strtotime($started);
            if ($startTs !== false) {
                $elapsedMin = (int) floor((time() - $startTs) / 60);

                return max(0, $est - $elapsedMin);
            }
        }

        return $est;
    }
}
