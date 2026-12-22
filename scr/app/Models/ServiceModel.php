<?php

namespace App\Models;

class ServiceModel extends BaseModel
{
    protected $table      = 'services';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name', 'description', 'unit_price', 'is_inventory', 'stock_quantity', 'image_url', 'status'];

    public function search(string $keyword = '', int $limit = 0, int $offset = 0): array
    {
        $builder = $this->builder();
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('description', $keyword)
                ->groupEnd();
        }

        if ($limit > 0) {
            $builder->limit($limit, $offset);
        }

        return $builder->orderBy('name', 'ASC')->get()->getResultArray();
    }

    public function countSearch(string $keyword = ''): int
    {
        $builder = $this->builder();
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('description', $keyword)
                ->groupEnd();
        }

        return $builder->countAllResults();
    }

    public function nameExists(string $name, int $excludeId = 0): bool
    {
        $builder = $this->builder()->where('name', trim($name));
        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    public function isUsedInBookings(int $serviceId): bool
    {
        return $this->db->table('booking_services')
            ->where('service_id', $serviceId)
            ->countAllResults() > 0;
    }

    public function addStock(int $serviceId, int $quantity): bool
    {
        $this->db->table($this->table)
            ->set('stock_quantity', "stock_quantity + $quantity", false)
            ->where('id', $serviceId)
            ->update();

        return $this->db->affectedRows() === 1;
    }
}
