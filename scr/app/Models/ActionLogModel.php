<?php

namespace App\Models;

/**
 * ActionLogModel - nhật ký thao tác của admin/nhân viên.
 * created_at do MySQL tự sinh, không cần đưa vào allowedFields.
 */
class ActionLogModel extends BaseModel
{
    protected $table      = 'action_logs';
    protected $primaryKey = 'id';
    protected $allowedFields = ['user_id', 'action', 'entity_type', 'entity_id', 'description', 'ip_address'];

    public function searchPage(array $filters, int $page, int $perPage = 30): array
    {
        $builder = $this->db->table('action_logs al')
            ->select('al.id, al.created_at, al.user_id, al.action, al.entity_type, al.entity_id, al.description, u.full_name, u.role')
            ->join('users u', 'u.id = al.user_id', 'left');
        if ($filters['date_from'] !== '') {
            $builder->where('al.created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if ($filters['date_to'] !== '') {
            $builder->where('al.created_at <', date('Y-m-d', strtotime($filters['date_to'] . ' +1 day')) . ' 00:00:00');
        }
        if ($filters['user_id'] > 0) {
            $builder->where('al.user_id', $filters['user_id']);
        }
        if ($filters['action'] !== '') {
            $builder->like('al.action', $filters['action']);
        }
        $total = (clone $builder)->countAllResults();
        $rows = $builder->orderBy('al.created_at', 'DESC')
            ->orderBy('al.id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        return ['rows' => $rows, 'total' => $total];
    }

    public function actors(): array
    {
        return $this->db->table('users')
            ->select('id, full_name, role')
            ->where('id IN (SELECT DISTINCT user_id FROM action_logs WHERE user_id IS NOT NULL)', null, false)
            ->orderBy('full_name', 'ASC')
            ->get()->getResultArray();
    }
}
