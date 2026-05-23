<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\PrinterMiddlewareService;
use CodeIgniter\HTTP\ResponseInterface;

class FleetController extends AdminBaseController
{
    /**
     * JSON body: { "action": "pause"|"resume"|"stop"|"home"|"light", "mode": "on"|"off" (for light) }.
     */
    public function executeAction(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Invalid JSON body',
                ]);
        }

        $action = isset($payload['action']) ? strtolower(trim((string) $payload['action'])) : '';
        $middleware = new PrinterMiddlewareService();

        if ($action === 'light') {
            $mode = isset($payload['mode']) ? strtolower(trim((string) $payload['mode'])) : '';
            $result = $middleware->setFleetLight($mode);
        } elseif (in_array($action, ['pause', 'resume', 'stop', 'home'], true)) {
            $result = $middleware->sendFleetAction($action);
        } else {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Unknown or missing action',
                ]);
        }

        $statusCode = (int) ($result['status_code'] ?? 0);
        if ($statusCode === 0) {
            $statusCode = 502;
        }

        $body = $result['body'] ?? null;
        if ($body === null) {
            return $this->response
                ->setStatusCode($statusCode >= 400 ? $statusCode : 502)
                ->setJSON([
                    'success' => false,
                    'message' => 'Gateway returned no usable JSON response',
                ]);
        }

        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON($body);
    }
}
