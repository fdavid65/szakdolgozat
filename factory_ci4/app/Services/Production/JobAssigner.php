<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Models\PrinterModel;
use App\Models\ProductionJobModel;
use App\Services\JobAssignmentEvaluator;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class JobAssigner
{
    public function __construct(
        private readonly ?ProductionJobModel $jobModel = null,
        private readonly ?PrinterModel $printerModel = null,
        private readonly ?JobAssignmentEvaluator $jobAssignmentEvaluator = null,
        private readonly ?BaseConnection $db = null,
    ) {
    }

    public function assignJob(int $jobId): array
    {
        if ($jobId <= 0) {
            return [
                'assigned' => false,
                'job_id' => null,
                'printer_id' => null,
                'printer_name' => null,
                'message' => 'Invalid job id.',
            ];
        }

        $jobModel = $this->jobModel ?? new ProductionJobModel();
        $printerModel = $this->printerModel ?? new PrinterModel();

        $job = $jobModel->find($jobId);
        if (! is_array($job)) {
            return [
                'assigned' => false,
                'job_id' => $jobId,
                'printer_id' => null,
                'printer_name' => null,
                'message' => 'Job not found.',
            ];
        }

        if (! empty($job['printer_id'])) {
            return [
                'assigned' => false,
                'job_id' => $jobId,
                'printer_id' => (int) $job['printer_id'],
                'printer_name' => null,
                'message' => 'Job already assigned.',
            ];
        }

        $evaluator = $this->jobAssignmentEvaluator ?? service('jobAssignmentEvaluator');
        $evaluation = $evaluator->evaluate($jobId);
        $rationale = is_array($evaluation['rationale'] ?? null) ? $evaluation['rationale'] : [];

        $selectedPrinterId = (int) ($evaluation['selected_printer_id'] ?? 0);

        if ($selectedPrinterId <= 0) {
            $jobModel->update($jobId, [
                'status' => 'WAITING_FOR_RESOURCES',
                'assignment_rationale' => $rationale,
            ]);

            return [
                'assigned' => false,
                'job_id' => $jobId,
                'printer_id' => null,
                'printer_name' => null,
                'message' => 'No compatible printer available.',
            ];
        }

        $printer = $printerModel->find($selectedPrinterId);
        if (! is_array($printer)) {
            $jobModel->update($jobId, [
                'status' => 'WAITING_FOR_RESOURCES',
                'assignment_rationale' => $rationale,
            ]);

            return [
                'assigned' => false,
                'job_id' => $jobId,
                'printer_id' => null,
                'printer_name' => null,
                'message' => 'Selected printer not found.',
            ];
        }

        $db = $this->db ?? Database::connect();
        $db->transStart();

        $jobModel->update($jobId, [
            'printer_id' => $selectedPrinterId,
            'status' => 'ASSIGNED',
            'assignment_rationale' => $rationale,
        ]);

        $printerStatus = strtolower(trim((string) ($printer['status'] ?? '')));
        $printerUpdate = ['current_job_id' => $jobId];
        if ($printerStatus === 'idle') {
            $printerUpdate['status'] = 'ASSIGNED';
        }

        $printerModel->update($selectedPrinterId, $printerUpdate);

        $db->transComplete();

        if (! $db->transStatus()) {
            return [
                'assigned' => false,
                'job_id' => $jobId,
                'printer_id' => null,
                'printer_name' => null,
                'message' => 'Assignment transaction failed.',
            ];
        }

        return [
            'assigned' => true,
            'job_id' => $jobId,
            'printer_id' => $selectedPrinterId,
            'printer_name' => (string) ($printer['name'] ?? ''),
            'message' => 'Job assigned successfully.',
        ];
    }
}
