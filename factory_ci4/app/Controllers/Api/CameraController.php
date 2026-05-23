<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PrinterCameraModel;

class CameraController extends BaseController
{
    private const ALLOWED_STREAM_EVENT_TYPES = [
        'camera_stream_opened',
        'camera_stream_error',
        'camera_stream_closed',
    ];

    public function index()
    {
        if (! $this->validateApiKey()) {
            return $this->unauthorizedResponse();
        }

        $model = new PrinterCameraModel();
        $cameras = $model
            ->where('is_enabled', 1)
            ->findAll();

        $result = array_map(function (array $camera): array {
            return $this->formatCameraResponse($camera);
        }, $cameras);

        return $this->response->setJSON($result);
    }

    public function show($id)
    {
        if (! $this->validateApiKey()) {
            return $this->unauthorizedResponse();
        }

        $model = new PrinterCameraModel();
        $camera = $model
            ->where('id', (int) $id)
            ->where('is_enabled', 1)
            ->first();

        if (! $camera) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(['error' => 'camera_not_found']);
        }

        return $this->response->setJSON($this->formatCameraResponse($camera));
    }

    public function logStreamEvent()
    {
        if (! $this->validateApiKey()) {
            return $this->unauthorizedResponse();
        }

        $data = $this->request->getJSON(true);
        if (! is_array($data)) {
            $data = $this->request->getPost();
        }

        $eventType = trim((string) ($data['event_type'] ?? ''));
        if (! in_array($eventType, self::ALLOWED_STREAM_EVENT_TYPES, true)) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(['error' => 'invalid_event_type']);
        }

        $cameraId = isset($data['camera_id']) && is_numeric($data['camera_id'])
            ? (int) $data['camera_id']
            : null;

        $serial = trim((string) ($data['serial'] ?? ''));
        $cameraName = trim((string) ($data['camera_name'] ?? ''));
        $sourceType = trim((string) ($data['source_type'] ?? ''));
        $errorMessage = trim((string) ($data['error'] ?? ''));

        $message = $this->buildStreamMessage($eventType, $sourceType, $serial, $cameraName, $errorMessage);

        $meta = [
            'camera_id' => $cameraId,
            'source_type' => $sourceType,
            'serial' => $serial,
            'camera_name' => $cameraName,
            'error' => $errorMessage,
            'client_ip' => (string) $this->request->getIPAddress(),
        ];

        try {
            log_event(
                'camera',
                $cameraId,
                $eventType === 'camera_stream_error' ? 'ERROR' : 'INFO',
                $eventType,
                $message,
                $meta
            );
        } catch (\Throwable $e) {
            // Stream logging is best-effort; never block caller on logging failures.
            log_message('error', 'Camera stream event logging failed: {message}', ['message' => $e->getMessage()]);
        }

        return $this->response->setJSON(['ok' => true]);
    }

    private function validateApiKey(): bool
    {
        $providedKey = (string) $this->request->getHeaderLine('x-api-key');
        $expectedKey = (string) env('middleware.apiKey', '');

        if ($expectedKey === '') {
            log_message('error', 'CameraController::validateApiKey - middleware.apiKey is not configured');
            return false;
        }

        return hash_equals($expectedKey, $providedKey);
    }

    private function unauthorizedResponse()
    {
        return $this->response
            ->setStatusCode(403)
            ->setJSON(['error' => 'unauthorized']);
    }

    private function buildStreamMessage(string $eventType, string $sourceType, string $serial, string $cameraName, string $errorMessage): string
    {
        if ($eventType === 'camera_stream_opened') {
            if ($sourceType === 'printer') {
                return 'Printer camera stream opened: ' . $serial;
            }

            return 'External camera stream opened: ' . $cameraName;
        }

        if ($eventType === 'camera_stream_closed') {
            if ($sourceType === 'printer') {
                return 'Printer camera stream closed: ' . $serial;
            }

            return 'External camera stream closed: ' . $cameraName;
        }

        if ($sourceType === 'printer') {
            return 'Printer camera stream error: ' . $serial . ($errorMessage !== '' ? ' - ' . $errorMessage : '');
        }

        return 'External camera stream error: ' . $cameraName . ($errorMessage !== '' ? ' - ' . $errorMessage : '');
    }

    private function formatCameraResponse(array $camera): array
    {
        $ip = (string) ($camera['ip'] ?? '');
        $username = (string) ($camera['username'] ?? '');
        $password = (string) ($camera['password'] ?? '');

        $response = [
            'id' => (int) $camera['id'],
            'name' => (string) ($camera['name'] ?? ''),
            'ip' => $ip,
            'username' => $username,
            'password' => $password,
            'camera_type' => (string) ($camera['type'] ?? 'external'),
            'printer_id' => $camera['printer_id'] ? (int) $camera['printer_id'] : null,
            'is_enabled' => (int) ($camera['is_enabled'] ?? 1),
        ];

        // Add computed RTSP URL if IP and credentials are available
        if ($ip !== '' && $username !== '' && $password !== '') {
            $response['rtsp_url'] = "rtsp://{$username}:{$password}@{$ip}:554/stream1";
        }

        return $response;
    }
}
