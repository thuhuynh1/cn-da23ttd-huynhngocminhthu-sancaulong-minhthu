<?php

namespace App\Models;

/**
 * SystemConfigModel - cấu hình hệ thống (giờ mở/đóng cửa, giữ chỗ...).
 */
class SystemConfigModel extends BaseModel
{
    protected $table      = 'system_configs';
    protected $primaryKey = 'id';
    protected $allowedFields = ['config_key', 'config_value', 'description'];

    /**
     * Trả về mảng key => value cho mọi cấu hình.
     */
    public function allAsKeyed(): array
    {
        $rows  = $this->findAll();
        $pairs = [];

        foreach ($rows as $row) {
            $pairs[$row['config_key']] = $row['config_value'];
        }

        foreach ([
            'business_phone' => 'contact_phone',
            'business_email' => 'contact_email',
            'business_address' => 'contact_address',
            'cancel_refund_full_hours' => 'cancel_refund_hours',
        ] as $key => $legacyKey) {
            if (trim((string) ($pairs[$key] ?? '')) === '' && trim((string) ($pairs[$legacyKey] ?? '')) !== '') {
                $pairs[$key] = $pairs[$legacyKey];
            }
        }

        return $pairs;
    }

    /**
     * Lấy giá trị một cấu hình kèm giá trị mặc định.
     */
    public function getValue(string $key, ?string $default = null): ?string
    {
        $row = $this->where('config_key', $key)->first();

        return $row ? $row['config_value'] : $default;
    }

    public function getIdForKey(string $key): ?int
    {
        $row = $this->select('id')->where('config_key', $key)->first();

        return $row ? (int) $row['id'] : null;
    }

    public function updateChangedValues(array $values): array
    {
        $changed = [];
        $this->db->transBegin();

        foreach ($values as $key => $value) {
            $row = $this->where('config_key', $key)->first();
            $oldValue = $row['config_value'] ?? null;
            if ($oldValue === $value) {
                continue;
            }

            if ($row) {
                $saved = $this->update($row['id'], ['config_value' => $value]);
            } else {
                $saved = $this->insert(['config_key' => $key, 'config_value' => $value]);
            }
            if ($saved === false) {
                $this->db->transRollback();
                throw new \RuntimeException('Không thể lưu cấu hình ' . $key . '.');
            }
            $changed[$key] = ['old' => $oldValue, 'new' => $value];
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new \RuntimeException('Không thể lưu cấu hình.');
        }
        $this->db->transCommit();

        return $changed;
    }
}
