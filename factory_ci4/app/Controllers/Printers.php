<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PrinterModel;
use App\Services\PrinterMiddlewareService;

class Printers extends AdminBaseController
{
    public function index(): string
    {
        $model = new PrinterModel();
        $printers = $model->orderBy('id', 'DESC')->findAll();

        // Load live state from middleware
        $middlewareService = new PrinterMiddlewareService();
        foreach ($printers as &$printer) {
            $serial = trim((string) ($printer['network_serial'] ?? ''));
            $state = $serial !== '' ? $middlewareService->getPrinterState($serial) : null;
            $printer['effective_serial'] = $serial;
            $printer['live_status'] = $state['status'] ?? 'offline';
            $printer['live_progress'] = $state['progress'] ?? 0;
            $printer['live_nozzle_temp'] = $state['nozzle_temp'] ?? ($state['nozzle'] ?? null);
            $printer['live_bed_temp'] = $state['bed_temp'] ?? ($state['bed'] ?? null);
            $printer['live_ams_status'] = $state['ams_status'] ?? ($state['ams'] ?? null);
        }

        return view('printers/index', ['printers' => $printers]);
    }

    public function create(): string
    {
        return view('printers/create', [
            'printerModelOptions' => $this->getPrinterModelOptions(),
        ]);
    }

    public function store()
    {
        $model = new PrinterModel();

        $rules = [
            'name' => 'required|max_length[80]',
            'model' => 'required',
            'ip_address' => 'permit_empty|valid_ip',
            'network_serial' => 'permit_empty|max_length[64]',
            'access_code' => 'permit_empty|max_length[64]',
            'mqtt_port' => 'permit_empty|integer|greater_than[0]|less_than[65536]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.printers_validation_error'));
        }

        $modelChoice = substr(trim((string) $this->request->getPost('model')), 0, 100);
        $dimensions = $this->getPrinterDimensions($modelChoice);
        $newData = [
            'name' => trim((string) $this->request->getPost('name')),
            'printer_model' => $modelChoice,
            'ip_address' => trim((string) $this->request->getPost('ip_address')),
            'network_serial' => trim((string) $this->request->getPost('network_serial')),
            'access_code' => trim((string) $this->request->getPost('access_code')),
            'mqtt_port' => $this->request->getPost('mqtt_port') ? (int) $this->request->getPost('mqtt_port') : 8883,
            'build_x_mm' => $dimensions['x'],
            'build_y_mm' => $dimensions['y'],
            'build_z_mm' => $dimensions['z'],
            'status' => 'idle',
        ];

        $model->insert($newData);
        $printerId = (int) $model->getInsertID();

        log_event(
            'printer',
            $printerId,
            'INFO',
            'printer_created',
            lang('App.event_printer_created'),
            [
                'old' => null,
                'new' => array_merge(['id' => $printerId], $newData),
            ]
        );

        return redirect()->to('/printers')->with('success', lang('App.event_printer_created'));
    }

    public function edit($id): string
    {
        $model = new PrinterModel();
        $data['printer'] = $model->find($id);

        if (! $data['printer']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('printers/edit', [
            'printer' => $data['printer'],
            'printerModelOptions' => $this->getPrinterModelOptions(),
        ]);
    }

    public function update($id)
    {
        $model = new PrinterModel();
        $before = $model->find($id);

        if (! $before) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $rules = [
            'name' => 'required|max_length[80]',
            'model' => 'required',
            'ip_address' => 'permit_empty|valid_ip',
            'network_serial' => 'permit_empty|max_length[64]',
            'access_code' => 'permit_empty|max_length[64]',
            'mqtt_port' => 'permit_empty|integer|greater_than[0]|less_than[65536]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.printers_validation_error'));
        }

        $modelChoice = substr(trim((string) $this->request->getPost('model')), 0, 100);
        $dimensions = $this->getPrinterDimensions($modelChoice);
        $newData = [
            'name' => trim((string) $this->request->getPost('name')),
            'printer_model' => $modelChoice,
            'ip_address' => trim((string) $this->request->getPost('ip_address')),
            'network_serial' => trim((string) $this->request->getPost('network_serial')),
            'access_code' => trim((string) $this->request->getPost('access_code')),
            'mqtt_port' => $this->request->getPost('mqtt_port') ? (int) $this->request->getPost('mqtt_port') : 8883,
            'build_x_mm' => $dimensions['x'],
            'build_y_mm' => $dimensions['y'],
            'build_z_mm' => $dimensions['z'],
        ];

        $model->update($id, $newData);

        log_event(
            'printer',
            (int) $id,
            'INFO',
            'printer_updated',
            lang('App.event_printer_updated'),
            [
                'old' => $before,
                'new' => array_merge(['id' => (int) $id], $newData),
            ]
        );

        return redirect()->to('/printers')->with('success', lang('App.event_printer_updated'));
    }

    public function delete($id)
    {
        $model = new PrinterModel();
        $before = $model->find($id);
        $model->delete($id);

        log_event(
            'printer',
            (int) $id,
            'WARN',
            'printer_deleted',
            lang('App.event_printer_deleted'),
            [
                'old' => $before,
                'new' => null,
            ]
        );

        return redirect()->to('/printers')->with('success', lang('App.event_printer_deleted'));
    }

        /**
         * Get live printer state from middleware (AJAX)
         */
        public function state($serial = '')
        {
            if (empty($serial)) {
                return $this->response->setStatusCode(400)->setJSON(['error' => 'Serial required']);
            }

            $serial = urldecode($serial);
            $middlewareService = new PrinterMiddlewareService();
            $state = $middlewareService->getPrinterState($serial);

            return $this->response->setJSON($state ?? ['status' => 'offline', 'error' => 'unreachable']);
        }

        /**
         * Pause printer
         */
        public function pause($serial = '')
        {
            if (empty($serial) || ! $this->checkAdmin()) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Unauthorized']);
            }

            $serial = urldecode($serial);
            $middlewareService = new PrinterMiddlewareService();
            $success = $middlewareService->pause($serial);

            return $this->response->setJSON(['success' => $success]);
        }

        /**
         * Resume printer
         */
        public function resume($serial = '')
        {
            if (empty($serial) || ! $this->checkAdmin()) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Unauthorized']);
            }

            $serial = urldecode($serial);
            $middlewareService = new PrinterMiddlewareService();
            $success = $middlewareService->resume($serial);

            return $this->response->setJSON(['success' => $success]);
        }

        /**
         * Stop printer
         */
        public function stop($serial = '')
        {
            if (empty($serial) || ! $this->checkAdmin()) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Unauthorized']);
            }

            $serial = urldecode($serial);
            $middlewareService = new PrinterMiddlewareService();
            $success = $middlewareService->stop($serial);

            return $this->response->setJSON(['success' => $success]);
        }

        /**
         * Check if user is admin
         */
    protected function checkAdmin(): bool
    {
        return session('role') === 'admin';
    }

    /**
     * @return array<string, string>
     */
    private function getPrinterModelOptions(): array
    {
        return [
            'Bambu Lab X1 Carbon' => 'Bambu Lab X1 Carbon',
            'Bambu Lab P1S' => 'Bambu Lab P1S',
            'Bambu Lab P1P' => 'Bambu Lab P1P',
            'Bambu Lab A1' => 'Bambu Lab A1',
            'Bambu Lab A1 Mini' => 'Bambu Lab A1 Mini',
        ];
    }

    /**
     * @return array{x:int,y:int,z:int}
     */
    private function getPrinterDimensions(string $model): array
    {
        $normalized = trim($model);
        $smallVolumeModels = ['Bambu Lab A1 Mini'];

        if (in_array($normalized, $smallVolumeModels, true)) {
            return ['x' => 180, 'y' => 180, 'z' => 180];
        }

        return ['x' => 256, 'y' => 256, 'z' => 256];
    }
}