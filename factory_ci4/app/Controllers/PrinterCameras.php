<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PrinterCameraModel;
use App\Models\PrinterModel;
use App\Services\CameraService;
use CodeIgniter\HTTP\ResponseInterface;

class PrinterCameras extends AdminBaseController
{
    private array $manageRoles = ['admin', 'operator'];

    public function index(): string
    {
        $cameraService = new CameraService();
        $cameras = $cameraService->getUnifiedCameraList();

        return view('cameras/index', [
            'cameras' => $cameras,
        ]);
    }

    public function liveStatus(): ResponseInterface
    {
        $cameraService = new CameraService();

        return $this->response->setJSON([
            'data' => $cameraService->getLiveStatusMap(),
        ]);
    }

    public function create(): string
    {
        $this->ensureManageAccess();

        return view('printer_cameras/create', [
            'printers' => $this->getPrinterOptions(),
        ]);
    }

    public function store()
    {
        $this->ensureManageAccess();

        $rules = [
            'printer_id' => 'permit_empty|integer',
            'name' => 'required|min_length[2]|max_length[120]',
            'ip' => 'required|valid_ip|max_length[255]',
            'username' => 'required|min_length[1]|max_length[255]',
            'password' => 'required|min_length[1]|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.cameras_validation_error'));
        }

        $cameraModel = new PrinterCameraModel();

        $newData = [
            'printer_id' => $this->request->getPost('printer_id') !== null && $this->request->getPost('printer_id') !== ''
                ? (int) $this->request->getPost('printer_id')
                : null,
            'name' => trim((string) $this->request->getPost('name')),
            'ip' => trim((string) $this->request->getPost('ip')),
            'username' => trim((string) $this->request->getPost('username')),
            'password' => trim((string) $this->request->getPost('password')),
            'is_enabled' => $this->request->getPost('is_enabled') ? 1 : 0,
            'type' => 'external',
        ];

        $cameraModel->insert($newData);
        $cameraId = (int) $cameraModel->getInsertID();
        $cameraName = (string) ($newData['name'] ?? '');

        log_event(
            'camera',
            $cameraId,
            'INFO',
            'camera_created',
            'Camera created: ' . $cameraName,
            [
                'camera_id' => $cameraId,
                'type' => (string) ($newData['type'] ?? 'external'),
                'ip' => (string) ($newData['ip'] ?? ''),
            ]
        );

        return redirect()->to('/cameras')->with('success', lang('App.cameras_created'));
    }

    public function edit($id): string
    {
        $this->ensureManageAccess();

        $cameraModel = new PrinterCameraModel();
        $camera = $cameraModel
            ->where('id', (int) $id)
            ->first();

        if (! $camera) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('printer_cameras/edit', [
            'camera' => $camera,
            'printers' => $this->getPrinterOptions(),
        ]);
    }

    public function update($id)
    {
        $this->ensureManageAccess();

        $rules = [
            'printer_id' => 'permit_empty|integer',
            'name' => 'required|min_length[2]|max_length[120]',
            'ip' => 'required|valid_ip|max_length[255]',
            'username' => 'required|min_length[1]|max_length[255]',
            'password' => 'required|min_length[1]|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.cameras_validation_error'));
        }

        $cameraModel = new PrinterCameraModel();
        $before = $cameraModel
            ->where('id', (int) $id)
            ->first();

        if (! $before) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $newData = [
            'printer_id' => $this->request->getPost('printer_id') !== null && $this->request->getPost('printer_id') !== ''
                ? (int) $this->request->getPost('printer_id')
                : null,
            'name' => trim((string) $this->request->getPost('name')),
            'ip' => trim((string) $this->request->getPost('ip')),
            'username' => trim((string) $this->request->getPost('username')),
            'password' => trim((string) $this->request->getPost('password')),
            'is_enabled' => $this->request->getPost('is_enabled') ? 1 : 0,
            'type' => (string) ($before['type'] ?? 'external'),
        ];
        $cameraName = (string) ($newData['name'] ?? ($before['name'] ?? ''));

        $cameraModel->update((int) $id, $newData);

        log_event(
            'camera',
            (int) $id,
            'INFO',
            'camera_updated',
            'Camera updated: ' . $cameraName,
            [
                'camera_id' => (int) $id,
                'type' => (string) ($newData['type'] ?? ($before['type'] ?? 'external')),
                'ip' => (string) ($newData['ip'] ?? ($before['ip'] ?? '')),
            ]
        );

        return redirect()->to('/cameras')->with('success', lang('App.cameras_updated'));
    }

    public function delete($id)
    {
        $this->ensureManageAccess();

        $cameraModel = new PrinterCameraModel();
        $before = $cameraModel
            ->where('id', (int) $id)
            ->first();

        if ($before) {
            $cameraName = (string) ($before['name'] ?? '');
            $cameraModel->delete((int) $id);

            log_event(
                'camera',
                (int) $id,
                'WARN',
                'camera_deleted',
                'Camera deleted: ' . $cameraName,
                [
                    'camera_id' => (int) $id,
                    'type' => (string) ($before['type'] ?? 'external'),
                    'ip' => (string) ($before['ip'] ?? ''),
                ]
            );
        }

        return redirect()->to('/cameras')->with('success', lang('App.cameras_deleted'));
    }

    private function getPrinterOptions(): array
    {
        $printerModel = new PrinterModel();

        return $printerModel
            ->select('id, name')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    private function ensureManageAccess(): void
    {
        $role = (string) session()->get('role');

        if (! in_array($role, $this->manageRoles, true)) {
            redirect()->to('/cameras')->with('error', lang('App.cameras_manage_denied'))->send();
            exit;
        }
    }
}
