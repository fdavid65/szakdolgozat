<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PrinterModel;

class PrinterApi extends BaseController
{
    public function index()
    {
        $providedKey = (string) $this->request->getHeaderLine('x-api-key');
        $expectedKey = (string) env('middleware.apiKey', '');

        if ($expectedKey === '') {
            log_message('error', 'PrinterApi::index - middleware.apiKey is not configured');

            return $this->response
                ->setStatusCode(503)
                ->setJSON(['error' => 'service_unavailable']);
        }

        if (! hash_equals($expectedKey, $providedKey)) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON(['error' => 'unauthorized']);
        }

        $model = new PrinterModel();
        $printers = $model->select([
                'network_serial',
                'ip_address',
                'access_code',
            ])
            ->where('ip_address IS NOT NULL')
            ->where('ip_address !=', '')
            ->where('access_code IS NOT NULL')
            ->where('access_code !=', '')
            ->groupStart()
                ->where('network_serial IS NOT NULL')
                ->where('network_serial !=', '')
            ->groupEnd()
            ->findAll();

        $result = array_map(static function (array $printer): array {
            $networkSerial = trim((string) ($printer['network_serial'] ?? ''));

            return [
                'serial' => $networkSerial,
                'ip' => (string) ($printer['ip_address'] ?? ''),
                'accessCode' => (string) ($printer['access_code'] ?? ''),
            ];
        }, $printers);

        return $this->response->setJSON($result);
    }
}
