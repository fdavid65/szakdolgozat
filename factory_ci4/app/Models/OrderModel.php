<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    /**
     * @var array<int, string>
     */
    private array $sortableColumns = [
        'external_order_id',
        'internal_id',
        'customer_name',
        'total_amount',
        'status',
        'created_at',
    ];

    protected $table            = 'orders';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $dateFormat       = 'datetime';

    protected $allowedFields = [
        'internal_id',
        'external_source',
        'external_order_id',
        'status',
        'customer_name',
        'customer_email',
        'total_amount',
        'currency',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function getLastCreatedAt(): ?string
    {
        $row = $this->select('created_at')
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->first();

        if (! is_array($row)) {
            return null;
        }

        $createdAt = trim((string) ($row['created_at'] ?? ''));

        return $createdAt !== '' ? $createdAt : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLatestOrders(int $limit = 20): array
    {
        $safeLimit = $limit > 0 ? $limit : 20;

        return $this->orderBy('created_at', 'DESC')
            ->findAll($safeLimit);
    }

    /**
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getFilteredOrders(array $filters, int $limit = 100): array
    {
        $builder = $this->builder();
        $builder->select('id, internal_id, external_order_id, customer_name, total_amount, currency, status, created_at');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('customer_name', $search)
                ->orLike('external_order_id', $search)
                ->orLike('internal_id', $search)
                ->groupEnd();
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $builder->where('status', $status);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where('created_at <=', $dateTo . ' 23:59:59');
        }

        $sortBy = trim((string) ($filters['sort_by'] ?? ''));
        $direction = strtolower(trim((string) ($filters['direction'] ?? 'desc'))) === 'asc' ? 'ASC' : 'DESC';

        if (in_array($sortBy, $this->sortableColumns, true)) {
            $builder->orderBy($sortBy, $direction);
            if ($sortBy !== 'created_at') {
                $builder->orderBy('created_at', 'DESC');
            }
        } else {
            $builder->orderBy("CASE WHEN status = 'processing' THEN 0 ELSE 1 END", 'ASC', false)
                ->orderBy('created_at', 'DESC');
        }

        return $builder->get($limit > 0 ? $limit : 100)->getResultArray();
    }
}
