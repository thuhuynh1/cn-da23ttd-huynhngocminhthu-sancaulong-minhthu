<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * BaseModel - cha của các model trong ứng dụng.
 *
 * Lưu ý: created_at/updated_at do MySQL tự quản lý (DEFAULT CURRENT_TIMESTAMP
 * và ON UPDATE CURRENT_TIMESTAMP trong schema.sql), nên KHÔNG bật
 * $useTimestamps của CI4 để tránh ghi đè giá trị.
 */
abstract class BaseModel extends Model
{
    /** Không dùng soft delete (xóa vật lý theo nghiệp vụ). */
    protected $useSoftDeletes = false;

    /** Trả dữ liệu dạng mảng (dễ dùng trong view, tránh phụ thuộc entity). */
    protected $returnType = 'array';

    /**
     * Lấy nhiều dòng theo điều kiện kèm sắp xếp - tiện cho danh sách.
     *
     * @param array $where   điều kiện WHERE
     * @param array $orderBy ['column' => 'ASC|DESC']
     * @param int   $limit    giới hạn dòng
     */
    public function getWhere(array $where = [], array $orderBy = [], int $limit = 0): array
    {
        $builder = $this->where($where);

        foreach ($orderBy as $column => $dir) {
            $builder = $builder->orderBy($column, $dir);
        }

        if ($limit > 0) {
            $builder = $builder->limit($limit);
        }

        return $builder->findAll();
    }
}
