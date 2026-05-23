<?php

use App\Models\EventModel;

if (! function_exists('log_event')) {
    function log_event(string $type, $id, string $level, string $code, string $message, $payload = null): bool
    {
        try {
            $createdBy = session()->get('user_id');
            $createdBy = is_numeric($createdBy) ? (int) $createdBy : null;

            $model = new EventModel();

            return $model->logAuditEvent($type, $id, $level, $code, $message, $payload, $createdBy);
        } catch (Throwable $e) {
            log_message('error', 'Event logging failed: {message}', ['message' => $e->getMessage()]);

            return false;
        }
    }
}
