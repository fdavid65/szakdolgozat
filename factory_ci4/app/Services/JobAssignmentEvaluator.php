<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PrinterModel;
use App\Models\ProductionJobItemModel;
use App\Models\ProductionJobModel;
use Config\Manufacturing;

class JobAssignmentEvaluator
{
    public function __construct(
        private readonly ?PrinterMiddlewareService $middleware = null,
        private readonly ?ProductionJobModel $jobModel = null,
        private readonly ?PrinterModel $printerModel = null,
        private readonly ?ProductionJobItemModel $itemModel = null,
        private readonly ?JobWorkloadMinutesService $workloadMinutes = null,
    ) {
    }

    public function evaluate(int $jobId): array
    {
        $jobModel = $this->jobModel ?? new ProductionJobModel();
        $printerModel = $this->printerModel ?? new PrinterModel();
        $itemModel = $this->itemModel ?? new ProductionJobItemModel();

        $job = $jobModel->find($jobId);
        if (! is_array($job)) {
            return $this->emptyResult('Job not found.');
        }

        $items = $itemModel->where('job_id', $jobId)->findAll();

        $tJ = max(0, (int) ($job['estimated_minutes'] ?? 0));
        if ($tJ === 0 && $items !== []) {
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $unit = max(0, (int) ($item['estimated_minutes'] ?? 0));
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $tJ += $unit * $qty;
            }
        }

        if ($tJ === 0) {
            $tJ = 10;
        }

        $priorityRaw = (int) ($job['priority'] ?? 0);
        $wJ = $this->priorityWeight($priorityRaw);

        $constraints = $this->aggregateItemConstraints($items);

        $printers = $printerModel->orderBy('name', 'ASC')->findAll();

        $serialByPrinterId = [];
        foreach ($printers as $printerRow) {
            $pid = (int) ($printerRow['id'] ?? 0);
            if ($pid > 0) {
                $serialByPrinterId[$pid] = trim((string) ($printerRow['network_serial'] ?? ''));
            }
        }

        $activeJobs = $jobModel
            ->select('printer_id, estimated_minutes, status, started_at')
            ->where('id !=', $jobId)
            ->whereIn('status', ['PENDING', 'WAITING_FOR_RESOURCES', 'ASSIGNED', 'PRINTING'])
            ->where('printer_id IS NOT NULL', null, false)
            ->findAll();

        /** @var Manufacturing $mfg */
        $mfg = config(Manufacturing::class);
        $energyWeight = $mfg->energyWeight;

        $middleware = $this->middleware ?? new PrinterMiddlewareService();
        $workloadSvc = $this->workloadMinutes ?? new JobWorkloadMinutesService($middleware);

        $printStatusBySerial = [];
        $availabilityByPrinter = [];
        foreach ($activeJobs as $activeJob) {
            $printerId = (int) ($activeJob['printer_id'] ?? 0);
            if ($printerId <= 0) {
                continue;
            }

            $serial = $serialByPrinterId[$printerId] ?? '';
            $rowStatus = strtoupper(trim((string) ($activeJob['status'] ?? '')));
            $printPayload = null;
            if ($rowStatus === 'PRINTING' && $serial !== '') {
                if (! array_key_exists($serial, $printStatusBySerial)) {
                    $printStatusBySerial[$serial] = $middleware->getPrintStatus($serial);
                }
                $printPayload = $printStatusBySerial[$serial];
            }

            $minutes = $workloadSvc->effectiveMinutesForQueueContribution($activeJob, $serial, $printPayload);

            $availabilityByPrinter[$printerId] = (int) ($availabilityByPrinter[$printerId] ?? 0) + $minutes;
        }

        $evaluatedPrinters = [];
        $selectedPrinterId = null;
        $selectedCost = null;

        foreach ($printers as $printer) {
            $printerId = (int) ($printer['id'] ?? 0);
            $name = (string) ($printer['name'] ?? '');
            $aP = (int) ($availabilityByPrinter[$printerId] ?? 0);
            $printerModelName = trim((string) ($printer['printer_model'] ?? ''));
            $watts = $mfg->wattsForPrinterModel($printerModelName);

            $cSize = $this->checkBuildVolume($printer, $constraints);
            $cAms = $this->checkAms($printer, $constraints['requires_ams']);
            $serial = trim((string) ($printer['network_serial'] ?? ''));

            $materialResult = $this->checkMaterials(
                $middleware,
                $serial,
                $constraints['materials']
            );

            $compatible = $cSize['ok'] && $cAms['ok'] && $materialResult['ok'];
            $reason = null;
            if (! $cSize['ok']) {
                $reason = 'Size';
            } elseif (! $cAms['ok']) {
                $reason = 'AMS';
            } elseif (! $materialResult['ok']) {
                $reason = 'Material';
            }

            $hours = $tJ > 0 ? $tJ / 60.0 : 0.0;
            $energyKwh = ($watts / 1000.0) * $hours;
            $energyCost = $energyKwh * $energyWeight;

            $timeTerm = $aP + $tJ;
            $weightedTimeTerm = $wJ * $timeTerm;
            $cost = $compatible ? ($weightedTimeTerm + $energyCost) : null;

            if ($compatible && ($selectedCost === null || (float) $cost < (float) $selectedCost)) {
                $selectedCost = $cost;
                $selectedPrinterId = $printerId;
            }

            $evaluatedPrinters[] = [
                'id' => $printerId,
                'name' => $name,
                'status' => (string) ($printer['status'] ?? ''),
                'compatible' => $compatible,
                'reason' => $reason,
                'c_details' => [
                    'size_ok' => $cSize['ok'],
                    'ams_ok' => $cAms['ok'],
                    'material_ok' => $materialResult['ok'],
                    'size_note' => $cSize['note'],
                    'material_note' => $materialResult['note'],
                ],
                'availability_minutes' => $aP,
                'job_minutes' => $tJ,
                'time_sum_minutes' => $timeTerm,
                'priority_raw' => $priorityRaw,
                'w_j' => round($wJ, 4),
                'watts' => $watts,
                'printer_model' => $printerModelName,
                'energy_kwh' => round($energyKwh, 6),
                'energy_cost' => round($energyCost, 6),
                'weighted_time_term' => $compatible ? round($weightedTimeTerm, 4) : null,
                'cost' => $cost !== null ? round((float) $cost, 4) : null,
                'selected' => false,
            ];
        }

        if ($selectedPrinterId !== null) {
            foreach ($evaluatedPrinters as &$printerRow) {
                $printerRow['selected'] = (int) ($printerRow['id'] ?? 0) === $selectedPrinterId;
            }
            unset($printerRow);
        }

        $chosenName = null;
        foreach ($evaluatedPrinters as $row) {
            if ((int) ($row['id'] ?? 0) === (int) $selectedPrinterId) {
                $chosenName = (string) ($row['name'] ?? '');
                break;
            }
        }

        $scores = [];
        foreach ($evaluatedPrinters as $row) {
            $scores[] = [
                'printer' => $row['name'],
                'printer_id' => $row['id'],
                'compatible' => $row['compatible'],
                'reason' => $row['reason'],
                'c_details' => $row['c_details'],
                'a_p' => $row['availability_minutes'],
                't_j' => $row['job_minutes'],
                'a_p_plus_t_j' => $row['time_sum_minutes'],
                'w_j' => $row['w_j'],
                'watts' => $row['watts'],
                'energy_kwh' => $row['energy_kwh'],
                'energy_cost' => $row['energy_cost'],
                'weighted_time_term' => $row['weighted_time_term'],
                'cost' => $row['cost'],
            ];
        }

        $rationale = [
            'version' => 2,
            'computed_at' => gmdate('c'),
            'energy_weight' => round($energyWeight, 6),
            'formula' => 'total_cost = w_j * (a_p + t_j) + energy_cost; energy_cost = (watts/1000) * (t_j/60) * energy_weight',
            'formula_terms' => [
                'a_p' => 'availability_minutes: PENDING/ASSIGNED/WAITING use full estimated_minutes; PRINTING uses gateway print-status remaining_time (minutes) when available, else legacy telemetry, else max(0, estimated_minutes - elapsed since started_at)',
                't_j' => 'effective job minutes: production_jobs.estimated_minutes, else sum of item estimated_minutes * quantity, else 10',
                'w_j' => 'priority weight derived from production_jobs.priority',
                'watts' => 'Config\\Manufacturing::PRINTER_POWER_SPECS (lowercase keys), fuzzy str_contains on lowercase printer_model, longest key wins, else default',
                'energy_cost' => 'energy_kwh * energy_weight (energy_weight from Config\\Manufacturing, env PRINT_ENERGY_PRICE_PER_KWH)',
            ],
            'chosen_printer_id' => $selectedPrinterId,
            'chosen_printer' => $chosenName,
            'constraints' => $constraints,
            'scores' => $scores,
        ];

        return [
            'job' => [
                'id' => (int) ($job['id'] ?? 0),
                'status' => (string) ($job['status'] ?? ''),
                'estimated_minutes' => $tJ,
                'priority' => $priorityRaw,
                'w_j' => round($wJ, 4),
                'printer_id' => isset($job['printer_id']) ? (int) $job['printer_id'] : null,
            ],
            'printers' => $evaluatedPrinters,
            'selected_printer_id' => $selectedPrinterId,
            'rule_text' => 'total_cost = w_j * (a_p + t_j) + energy_cost; watts via Manufacturing fuzzy match on printer_model; C(p,j) checks build volume, AMS, and materials (telemetry).',
            'rationale' => $rationale,
        ];
    }

    /**
     * @return array{job: null, printers: array, selected_printer_id: null, rule_text: string, rationale: array<string, mixed>}
     */
    private function emptyResult(string $message): array
    {
        return [
            'job' => null,
            'printers' => [],
            'selected_printer_id' => null,
            'rule_text' => $message,
            'rationale' => [
                'version' => 2,
                'computed_at' => gmdate('c'),
                'error' => $message,
                'scores' => [],
            ],
        ];
    }

    private function priorityWeight(int $priority): float
    {
        return max(0.1, 1.0 + ($priority * 0.01));
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return array{max_bbox: array{x: float, y: float, z: float}, requires_ams: bool, materials: list<string>}
     */
    private function aggregateItemConstraints(array $items): array
    {
        $maxX = 0.0;
        $maxY = 0.0;
        $maxZ = 0.0;
        $requiresAms = false;
        $materials = [];

        foreach ($items as $item) {
            $dx = $this->readBBoxAxis($item, 'x');
            $dy = $this->readBBoxAxis($item, 'y');
            $dz = $this->readBBoxAxis($item, 'z');
            $maxX = max($maxX, $dx);
            $maxY = max($maxY, $dy);
            $maxZ = max($maxZ, $dz);

            if (! empty($item['requires_ams'])) {
                $requiresAms = true;
            }

            $mt = trim((string) ($item['material_type'] ?? ''));
            if ($mt !== '' && ! in_array($mt, $materials, true)) {
                $materials[] = $mt;
            }
        }

        return [
            'max_bbox' => ['x' => $maxX, 'y' => $maxY, 'z' => $maxZ],
            'requires_ams' => $requiresAms,
            'materials' => $materials,
        ];
    }

    /**
     * @param array<string, mixed> $item
     */
    private function readBBoxAxis(array $item, string $axis): float
    {
        $plain = 'bbox_' . $axis;
        $mm = 'bbox_' . $axis . '_mm';
        foreach ([$plain, $mm] as $key) {
            if (! isset($item[$key]) || $item[$key] === '' || $item[$key] === null) {
                continue;
            }

            return max(0.0, (float) $item[$key]);
        }

        return 0.0;
    }

    /**
     * @param array<string, mixed> $printer
     * @param array{max_bbox: array{x: float, y: float, z: float}, requires_ams: bool, materials: list<string>} $constraints
     * @return array{ok: bool, note: string|null}
     */
    private function checkBuildVolume(array $printer, array $constraints): array
    {
        $bx = (float) ($printer['build_x_mm'] ?? 0);
        $by = (float) ($printer['build_y_mm'] ?? 0);
        $bz = (float) ($printer['build_z_mm'] ?? 0);
        $mb = $constraints['max_bbox'];

        if ($mb['x'] <= 0 && $mb['y'] <= 0 && $mb['z'] <= 0) {
            return ['ok' => true, 'note' => 'No part dimensions on job items; size constraint skipped.'];
        }

        if ($bx <= 0 || $by <= 0 || $bz <= 0) {
            return ['ok' => false, 'note' => 'Printer build volume incomplete in database.'];
        }

        $dimsPart = [$mb['x'], $mb['y'], $mb['z']];
        $dimsBed = [$bx, $by, $bz];
        rsort($dimsPart, SORT_NUMERIC);
        rsort($dimsBed, SORT_NUMERIC);

        $ok = $dimsPart[0] <= $dimsBed[0]
            && $dimsPart[1] <= $dimsBed[1]
            && $dimsPart[2] <= $dimsBed[2];

        return [
            'ok' => $ok,
            'note' => $ok ? null : 'Part bounding box does not fit build volume (after axis sort).',
        ];
    }

    /**
     * @param array<string, mixed> $printer
     */
    private function checkAms(array $printer, bool $requiresAms): array
    {
        if (! $requiresAms) {
            return ['ok' => true, 'note' => null];
        }

        $has = ! empty($printer['has_ams']);

        return [
            'ok' => $has,
            'note' => $has ? null : 'Job requires AMS; printer has_ams is false.',
        ];
    }

    /**
     * @param list<string> $requiredMaterials
     * @return array{ok: bool, note: string|null}
     */
    private function checkMaterials(
        PrinterMiddlewareService $middleware,
        string $serial,
        array $requiredMaterials
    ): array {
        if ($requiredMaterials === []) {
            return ['ok' => true, 'note' => null];
        }

        if ($serial === '') {
            return ['ok' => false, 'note' => 'Material required but printer has no network_serial for telemetry.'];
        }

        $state = $middleware->getPrinterState($serial);
        if (! is_array($state)) {
            return ['ok' => false, 'note' => 'Material required; live printer state unavailable.'];
        }

        foreach ($requiredMaterials as $req) {
            if (! $this->printerStateHasMaterial($state, $req)) {
                return [
                    'ok' => false,
                    'note' => 'Required material not detected in loaded filaments: ' . $req,
                ];
            }
        }

        return ['ok' => true, 'note' => null];
    }

    /**
     * @param array<string, mixed> $state
     */
    private function printerStateHasMaterial(array $state, string $requiredMaterial): bool
    {
        $target = strtolower(trim($requiredMaterial));
        if ($target === '') {
            return true;
        }

        $materials = $state['materials'] ?? null;
        if (! is_array($materials) || $materials === []) {
            return false;
        }

        foreach ($materials as $loadedMaterial) {
            if (! is_array($loadedMaterial)) {
                continue;
            }

            $loadedType = strtolower(trim((string) ($loadedMaterial['type'] ?? '')));
            if ($loadedType !== '' && str_contains($loadedType, $target)) {
                return true;
            }
        }

        return false;
    }
}
