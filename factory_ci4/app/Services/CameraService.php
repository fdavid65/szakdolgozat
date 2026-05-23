<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PrinterCameraModel;
use App\Models\PrinterModel;

class CameraService
{
    private const SOURCE_PRINTER = 'printer';
    private const SOURCE_EXTERNAL = 'external';
    private const OFFLINE_STATUS = 'offline';

    public function getUnifiedCameraList(): array
    {
        $printerCameras = $this->buildVirtualPrinterCameras();
        $externalCameras = $this->loadExternalCameras();
        $statusLookup = $this->buildPrinterStatusLookup();
        $gatewayAvailable = ! empty($statusLookup);

        $all = array_merge($printerCameras, $externalCameras);
        $all = $this->hydrateCameraOnlineStatus($all, $statusLookup, $gatewayAvailable);

        usort($all, static function (array $left, array $right): int {
            $leftAuto = ! empty($left['is_virtual']) ? 0 : 1;
            $rightAuto = ! empty($right['is_virtual']) ? 0 : 1;

            if ($leftAuto !== $rightAuto) {
                return $leftAuto <=> $rightAuto;
            }

            return strcasecmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''));
        });

        return $all;
    }

    /**
     * @return array<string, array{is_online:bool,status:string}>
     */
    public function getLiveStatusMap(): array
    {
        $statusMap = [];

        foreach ($this->getUnifiedCameraList() as $camera) {
            $cameraKey = (string) ($camera['id'] ?? '');
            if ($cameraKey === '') {
                continue;
            }

            $statusMap[$cameraKey] = [
                'is_online' => (bool) ($camera['is_online'] ?? false),
                'status' => (string) ($camera['gateway_status'] ?? self::OFFLINE_STATUS),
            ];
        }

        return $statusMap;
    }

    private function buildVirtualPrinterCameras(): array
    {
        $printerModel = new PrinterModel();
        $printers = $printerModel
            ->select('id, name, network_serial')
            ->orderBy('name', 'ASC')
            ->findAll();

        $cameras = [];

        foreach ($printers as $printer) {
            $serial = $this->resolvePrinterSerial($printer);
            if ($serial === '') {
                continue;
            }

            $printerName = trim((string) ($printer['name'] ?? ''));
            $cameras[] = [
                'id' => 'printer-' . (int) $printer['id'],
                'source_type' => self::SOURCE_PRINTER,
                'type' => 'built-in',
                'name' => $printerName !== '' ? $printerName . ' Camera' : 'Printer Camera',
                'serial' => $serial,
                'stream_url' => $this->buildPrinterStreamUrl($serial),
                'is_enabled' => 1,
                'printer_id' => (int) $printer['id'],
                'printer_name' => $printerName,
                'is_virtual' => true,
                'can_edit' => false,
                'can_delete' => false,
            ];
        }

        return $cameras;
    }

    private function loadExternalCameras(): array
    {
        $cameraModel = new PrinterCameraModel();
        $rows = $cameraModel
            ->select('cameras.*, printers.name AS printer_name')
            ->join('printers', 'printers.id = cameras.printer_id', 'left')
            ->orderBy('cameras.id', 'DESC')
            ->findAll();

        foreach ($rows as &$row) {
            $row['source_type'] = self::SOURCE_EXTERNAL;
            $row['is_virtual'] = false;
            $row['can_edit'] = true;
            $row['can_delete'] = true;
            $row['name'] = trim((string) ($row['name'] ?? '')) !== ''
                ? $row['name']
                : ((string) ($row['type'] ?? 'External Camera'));
        }

        unset($row);

        return $rows;
    }

    private function buildPrinterStreamUrl(string $serial): string
    {
        return base_url('proxy/camera/internal/' . rawurlencode($serial));
    }

    private function resolvePrinterSerial(array $printer): string
    {
        return trim((string) ($printer['network_serial'] ?? ''));
    }

    /**
     * @return array<string, string>
     */
    private function buildPrinterStatusLookup(): array
    {
        $middlewareService = new PrinterMiddlewareService();
        $gatewayPrinters = $middlewareService->getAllPrinters();

        if (! is_array($gatewayPrinters) || $gatewayPrinters === []) {
            return [];
        }

        if (isset($gatewayPrinters['data']) && is_array($gatewayPrinters['data'])) {
            $gatewayPrinters = $gatewayPrinters['data'];
        }

        $lookup = [];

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
                $lookup['serial:' . $serial] = $status;
            }

            $printerId = isset($gatewayPrinter['printer_id']) && is_numeric($gatewayPrinter['printer_id'])
                ? (int) $gatewayPrinter['printer_id']
                : 0;
            if ($printerId > 0) {
                $lookup['id:' . $printerId] = $status;
            }
        }

        return $lookup;
    }

    /**
     * @param array<int, array<string, mixed>> $cameras
     * @param array<string, string> $statusLookup
     * @return array<int, array<string, mixed>>
     */
    private function hydrateCameraOnlineStatus(array $cameras, array $statusLookup, bool $gatewayAvailable): array
    {
        foreach ($cameras as &$camera) {
            $printerId = isset($camera['printer_id']) && is_numeric($camera['printer_id'])
                ? (int) $camera['printer_id']
                : 0;
            $serial = trim((string) ($camera['serial'] ?? ''));

            $gatewayStatus = $this->resolveGatewayStatus($printerId, $serial, $statusLookup);
            $camera['gateway_status'] = $gatewayStatus;

            if ($printerId > 0) {
                $camera['is_online'] = $gatewayAvailable
                    && $gatewayStatus !== ''
                    && strtolower($gatewayStatus) !== self::OFFLINE_STATUS;
                continue;
            }

            $camera['is_online'] = ! empty($camera['is_enabled']);
        }

        unset($camera);

        return $cameras;
    }

    /**
     * @param array<string, string> $statusLookup
     */
    private function resolveGatewayStatus(int $printerId, string $serial, array $statusLookup): string
    {
        if ($serial !== '' && isset($statusLookup['serial:' . $serial])) {
            return $statusLookup['serial:' . $serial];
        }

        if ($printerId > 0 && isset($statusLookup['id:' . $printerId])) {
            return $statusLookup['id:' . $printerId];
        }

        return self::OFFLINE_STATUS;
    }
}
