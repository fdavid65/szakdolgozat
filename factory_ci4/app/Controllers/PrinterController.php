<?php

namespace App\Controllers;

use App\Services\PrinterMiddlewareService;

class PrinterController extends BaseController
{
    public function state($serial = '')
    {
        $serial = trim(urldecode((string) $serial));
        if ($serial === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Serial required',
            ]);
        }

        $service = new PrinterMiddlewareService();
        $data = $service->getPrinterState($serial);

        if ($data === null) {
            log_message('warning', 'Printer offline: ' . $serial);

            return $this->response->setJSON([
                'serial' => $serial,
                'status' => 'offline',
                'progress' => 0,
                'nozzle' => null,
                'bed' => null,
                'raw' => null,
                'error' => 'unreachable',
            ]);
        }

        // Pass-through middleware payload without transformation.
        return $this->response->setJSON($data);
    }
}
