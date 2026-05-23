<?php

namespace App\Controllers;

use App\Models\EventModel;

class Events extends AdminBaseController
{
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', lang('App.events_admin_only'));
        }

        $entityType = trim((string) $this->request->getGet('type'));
        $level      = strtoupper(trim((string) $this->request->getGet('level')));
        $search     = trim((string) $this->request->getGet('q'));
        $from       = trim((string) $this->request->getGet('from'));
        $to         = trim((string) $this->request->getGet('to'));

        if (! in_array($level, ['INFO', 'WARN', 'ERROR'], true)) {
            $level = '';
        }

        $filters = [
            'entity_type' => $entityType !== '' ? $entityType : null,
            'level'       => $level !== '' ? $level : null,
            'search'      => $search !== '' ? $search : null,
            'from'        => $from !== '' ? $from : null,
            'to'          => $to !== '' ? $to : null,
        ];

        $model  = new EventModel();
        $events = $model->searchAuditTrail($filters, 500);

        $types  = ['auth', 'user', 'printer', 'webhook', 'sync', 'order', 'product'];
        $levels = ['INFO', 'WARN', 'ERROR'];

        return view('events/index', [
            'events'        => $events,
            'selectedType'  => $entityType,
            'selectedLevel' => $level,
            'searchTerm'    => $search,
            'fromDate'      => $from,
            'toDate'        => $to,
            'types'         => $types,
            'levels'        => $levels,
        ]);
    }
}
