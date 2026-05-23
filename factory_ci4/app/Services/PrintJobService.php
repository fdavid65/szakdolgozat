<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EventModel;
use App\Models\PrinterModel;
use App\Models\ProductSpecFileModel;
use App\Models\ProductSpecModel;

class PrintJobService
{
    public function __construct(
        private readonly ?PrinterGatewayService $printerGatewayService = null,
        private readonly ?ProductSpecModel $productSpecModel = null,
        private readonly ?ProductSpecFileModel $productSpecFileModel = null,
        private readonly ?PrinterModel $printerModel = null,
        private readonly ?PrinterMiddlewareService $printerMiddlewareService = null,
        private readonly ?EventModel $eventModel = null
    ) {
    }

    /**
     * @return array{success:bool,statusCode:int,message:string,gateway:mixed}
     */
    public function prepareAndDispatch(int $productId, int $specId, string $printerSerial, array $dispatchOverrides = []): array
    {
        $specModel = $this->productSpecModel ?? new ProductSpecModel();
        $specFileModel = $this->productSpecFileModel ?? new ProductSpecFileModel();
        $printerModel = $this->printerModel ?? new PrinterModel();
        $middlewareService = $this->printerMiddlewareService ?? new PrinterMiddlewareService();
        $gatewayService = $this->printerGatewayService ?? new PrinterGatewayService();

        $spec = $specModel->find($specId);
        if (! is_array($spec) || (int) ($spec['product_id'] ?? 0) !== $productId) {
            return $this->buildError(404, 'Specification not found for product.');
        }

        $printer = $printerModel->where('network_serial', $printerSerial)->first();
        if (! is_array($printer)) {
            return $this->buildError(404, 'Printer not found.');
        }

        // Placeholder: integrate Automated Weighted Printer Selection strategy here.
        $printerFamily = trim((string) ($printer['printer_model'] ?? ''));
        if ($printerFamily === '') {
            $printerFamily = trim((string) ($printer['name'] ?? ''));
        }
        $fileRows = $specFileModel->where('product_spec_id', $specId)->findAll();
        $selectedFile = null;

        foreach ($fileRows as $fileRow) {
            $model = trim((string) ($fileRow['printer_model'] ?? ''));
            if ($model !== '' && strcasecmp($model, $printerFamily) === 0) {
                $selectedFile = $fileRow;
                break;
            }
        }

        if (! is_array($selectedFile) && $fileRows !== []) {
            $selectedFile = $fileRows[0];
        }

        if (! is_array($selectedFile)) {
            return $this->buildError(422, 'No print file mapped for this specification.');
        }

        $relativePath = trim((string) ($selectedFile['file_path'] ?? ''));
        $absolutePath = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . ltrim($relativePath, '\\/');
        if ($relativePath === '' || ! is_file($absolutePath)) {
            return $this->buildError(404, 'Mapped print file not found on server.');
        }

        $requiredMaterial = trim((string) ($spec['required_material_type'] ?? ''));
        $state = $middlewareService->getPrinterState($printerSerial);
        if ($requiredMaterial !== '' && ! $this->printerHasMaterial($state, $requiredMaterial)) {
            return $this->buildError(422, 'Required material is not currently loaded on selected printer.');
        }

        $amsSlots = $this->resolveAmsSlots($dispatchOverrides['amsSlots'] ?? null);
        $useAms = $this->resolveUseAms($dispatchOverrides['useAms'] ?? null, $spec['ams'] ?? false, $amsSlots);

        $options = [
            'useAms' => $useAms,
            'amsSlots' => $amsSlots,
            'bedLevelling' => env('PRINT_DEFAULT_AUTO_BED_LEVELING', false),
            'flowCali' => env('PRINT_DEFAULT_FLOW_CALIBRATION', false),
            'vibrationCali' => env('PRINT_DEFAULT_VIBRATION_CALIBRATION', false),
            'layerInspect' => false,
            'timelapse' => false,
            'safety_confirmed' => true,
        ];

        $dispatchResult = $gatewayService->uploadAndPrint($printerSerial, $absolutePath, $options);

        $this->logDispatchEvent(
            $dispatchResult,
            $printerSerial,
            $specId,
            $productId,
            $relativePath
        );

        return $dispatchResult;
    }

    /**
     * @return array{success:false,statusCode:int,message:string,gateway:array<string, string>}
     */
    private function buildError(int $statusCode, string $message): array
    {
        return [
            'success' => false,
            'statusCode' => $statusCode,
            'message' => $message,
            'gateway' => ['error' => $message],
        ];
    }

    private function printerHasMaterial(?array $state, string $requiredMaterial): bool
    {
        if (! is_array($state)) {
            return false;
        }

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

    private function resolveAmsSlots(mixed $rawSlots): string
    {
        if (is_string($rawSlots) && trim($rawSlots) !== '') {
            $decoded = json_decode($rawSlots, true);
            if (is_array($decoded)) {
                $normalized = [];
                foreach ($decoded as $value) {
                    if (is_numeric($value)) {
                        $slot = (int) $value;
                        if ($slot >= 0) {
                            $normalized[] = $slot;
                        }
                    }
                }
                $normalized = array_values(array_unique($normalized));
                if ($normalized !== []) {
                    return json_encode($normalized) ?: '[0]';
                }
            }
        }

        return '[0]';
    }

    private function resolveUseAms(mixed $overrideUseAms, mixed $specUseAms, string $amsSlots): bool
    {
        $parsedOverride = filter_var($overrideUseAms, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsedOverride !== null) {
            return $parsedOverride;
        }

        if ($amsSlots !== '[0]' && $amsSlots !== '[]') {
            return true;
        }

        $parsedSpec = filter_var($specUseAms, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsedSpec !== null) {
            return $parsedSpec;
        }

        return ! empty($specUseAms);
    }

    private function logDispatchEvent(
        array $dispatchResult,
        string $printerSerial,
        int $specId,
        int $productId,
        string $relativePath
    ): void {
        $events = $this->eventModel ?? new EventModel();
        $isSuccess = (bool) ($dispatchResult['success'] ?? false);
        $level = $isSuccess ? 'INFO' : 'ERROR';
        $code = $isSuccess ? 'PRINT_DISPATCH_STARTED' : 'PRINT_DISPATCH_FAILED';
        $message = $isSuccess
            ? 'Print dispatch started successfully.'
            : (string) ($dispatchResult['message'] ?? 'Print dispatch failed.');

        $payload = [
            'printer_serial' => $printerSerial,
            'spec_id' => $specId,
            'product_id' => $productId,
            'file_path' => $relativePath,
            'gateway' => $dispatchResult['gateway'] ?? null,
        ];

        $actorId = session()->get('id');
        $createdBy = is_numeric($actorId) ? (int) $actorId : null;
        $events->logAuditEvent('printer', $printerSerial, $level, $code, $message, $payload, $createdBy);
    }
}
