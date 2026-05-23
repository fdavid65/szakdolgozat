<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table = 'events';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    private ?array $columnMap = null;

    public function getColumnMap(): array
    {
        if ($this->columnMap !== null) {
            return $this->columnMap;
        }

        $db = \Config\Database::connect();
        if (! $db->tableExists($this->table)) {
            return $this->columnMap = [];
        }

        $fields = $db->getFieldNames($this->table);

        $pick = static function (array $candidates) use ($fields): ?string {
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $fields, true)) {
                    return $candidate;
                }
            }

            return null;
        };

        $this->columnMap = [
            'id' => $pick(['id']),
            'entity_type' => $pick(['entity_type', 'type', 'event_type']),
            'entity_id' => $pick(['entity_id', 'reference_id', 'item_id']),
            'level' => $pick(['level', 'severity']),
            'code' => $pick(['code', 'operation_code', 'event_code']),
            'message' => $pick(['message', 'system_message', 'description']),
            'payload_json' => $pick(['payload_json', 'payload', 'data_json']),
            'created_by' => $pick(['created_by', 'user_id']),
            'created_at' => $pick(['created_at', 'occurred_at', 'event_time', 'logged_at']),
        ];

        return $this->columnMap;
    }

    public function logAuditEvent(string $type, $entityId, string $level, string $code, string $message, $payload = null, ?int $createdBy = null): bool
    {
        $map = $this->getColumnMap();
        if ($map === []) {
            return false;
        }

        $data = [];

        if ($map['entity_type']) {
            $data[$map['entity_type']] = $type;
        }
        if ($map['entity_id']) {
            $data[$map['entity_id']] = $entityId;
        }
        if ($map['level']) {
            $data[$map['level']] = strtoupper($level);
        }
        if ($map['code']) {
            $data[$map['code']] = $code;
        }
        if ($map['message']) {
            $data[$map['message']] = $message;
        }
        if ($map['payload_json']) {
            $payloadArray = [];
            if (is_array($payload)) {
                $payloadArray = $payload;
            } elseif ($payload !== null) {
                $payloadArray = ['raw_payload' => $payload];
            }

            // Keep metadata in payload for schemas that do not have dedicated columns.
            $payloadArray['_audit'] = [
                'entity_type' => $type,
                'entity_id' => $entityId,
                'level' => strtoupper($level),
                'code' => $code,
                'message' => $message,
                'created_by' => $createdBy,
            ];

            $data[$map['payload_json']] = json_encode(
                $payloadArray,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }
        if ($map['created_by']) {
            $data[$map['created_by']] = $createdBy;
        }
        if ($map['created_at']) {
            $data[$map['created_at']] = date('Y-m-d H:i:s');
        }

        if ($data === []) {
            return false;
        }

        return (bool) $this->db->table($this->table)->insert($data);
    }

    public function getAuditTrail(?string $entityType = null, int $limit = 300): array
    {
        return $this->searchAuditTrail([
            'entity_type' => $entityType,
        ], $limit);
    }

    public function searchAuditTrail(array $filters = [], int $limit = 300): array
    {
        $map = $this->getColumnMap();
        if ($map === []) {
            return [];
        }

        $builder = $this->db->table($this->table . ' e');

        if ($map['id']) {
            $builder->select('e.' . $map['id'] . ' AS id');
        }
        if ($map['entity_type']) {
            $builder->select('e.' . $map['entity_type'] . ' AS entity_type');
        }
        if ($map['entity_id']) {
            $builder->select('e.' . $map['entity_id'] . ' AS entity_id');
        }
        if ($map['level']) {
            $builder->select('e.' . $map['level'] . ' AS level');
        }
        if ($map['code']) {
            $builder->select('e.' . $map['code'] . ' AS code');
        }
        if ($map['message']) {
            $builder->select('e.' . $map['message'] . ' AS message');
        }
        if ($map['payload_json']) {
            $builder->select('e.' . $map['payload_json'] . ' AS payload_json');
        }
        if ($map['created_by']) {
            $builder->select('e.' . $map['created_by'] . ' AS created_by');
        }
        if ($map['created_at']) {
            $builder->select('e.' . $map['created_at'] . ' AS created_at');
        }

        if ($map['created_by'] && $this->db->tableExists('users')) {
            $builder->join('users u', 'u.id = e.' . $map['created_by'], 'left');
            $builder->select('u.email AS actor_email, u.name AS actor_name');
        }

        $entityType = (string) ($filters['entity_type'] ?? '');
        if ($entityType !== '' && $map['entity_type']) {
            $builder->where('e.' . $map['entity_type'], $entityType);
        }

        $level = strtoupper((string) ($filters['level'] ?? ''));
        if ($level !== '' && $map['level']) {
            $builder->where('e.' . $map['level'], $level);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart();
            if ($map['message']) {
                $builder->like('e.' . $map['message'], $search);
            }
            if ($map['code']) {
                $builder->orLike('e.' . $map['code'], $search);
            }
            if ($map['payload_json']) {
                $builder->orLike('e.' . $map['payload_json'], $search);
            }
            $builder->groupEnd();
        }

        $from = trim((string) ($filters['from'] ?? ''));
        $to   = trim((string) ($filters['to'] ?? ''));
        if ($map['created_at']) {
            if ($from !== '') {
                $builder->where('e.' . $map['created_at'] . ' >=', $from . ' 00:00:00');
            }
            if ($to !== '') {
                $builder->where('e.' . $map['created_at'] . ' <=', $to . ' 23:59:59');
            }
        }

        if ($map['created_at']) {
            $builder->orderBy('e.' . $map['created_at'], 'DESC');
        } elseif ($map['id']) {
            $builder->orderBy('e.' . $map['id'], 'DESC');
        }

        $rows = $builder->limit($limit)->get()->getResultArray();

        foreach ($rows as &$row) {
            $this->hydrateFallbackFieldsFromPayload($row);
        }
        unset($row);

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateFallbackFieldsFromPayload(array &$row): void
    {
        $payload = $row['payload_json'] ?? null;
        if (! is_string($payload) || trim($payload) === '') {
            return;
        }

        $decoded = json_decode($payload, true);
        if (! is_array($decoded)) {
            return;
        }

        $audit = $decoded['_audit'] ?? null;
        if (! is_array($audit)) {
            return;
        }

        if (($row['level'] ?? '') === '' && isset($audit['level'])) {
            $row['level'] = (string) $audit['level'];
        }
        if (($row['code'] ?? '') === '' && isset($audit['code'])) {
            $row['code'] = (string) $audit['code'];
        }
        if (($row['message'] ?? '') === '' && isset($audit['message'])) {
            $row['message'] = (string) $audit['message'];
        }
        if (($row['entity_type'] ?? '') === '' && isset($audit['entity_type'])) {
            $row['entity_type'] = (string) $audit['entity_type'];
        }
        if (($row['entity_id'] ?? '') === '' && isset($audit['entity_id'])) {
            $row['entity_id'] = (string) $audit['entity_id'];
        }

        if (($row['created_by'] ?? '') === '' && isset($audit['created_by']) && is_numeric($audit['created_by'])) {
            $row['created_by'] = (int) $audit['created_by'];
        }
        if (($row['actor_name'] ?? '') === '' && ! empty($row['created_by'])) {
            $row['actor_name'] = 'User #' . (string) $row['created_by'];
        }
    }
}
