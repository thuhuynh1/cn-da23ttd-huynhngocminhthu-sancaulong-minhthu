<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Models\ServiceModel;

class Services extends BaseController
{
    public function index()
    {
        $type = trim((string) $this->request->getGet('type'));
        if (! in_array($type, ['', 'goods', 'rental'], true)) {
            $type = '';
        }
        $keyword = trim((string) $this->request->getGet('q'));
        $keyword = mb_substr($keyword, 0, 100);

        $builder = (new ServiceModel())->where('status', 'active');
        if ($type === 'goods') {
            $builder->where('is_inventory', 1);
        } elseif ($type === 'rental') {
            $builder->where('is_inventory', 0);
        }
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('description', $keyword)
                ->groupEnd();
        }

        return view('public/services', [
            'services' => $builder->orderBy('name', 'ASC')->findAll(),
            'type' => $type,
            'keyword' => $keyword,
            'lowStockThreshold' => max(0, (int) site_config('low_stock_threshold', '10')),
            'currentUser' => $this->currentUser,
            'config' => $this->siteConfig(),
        ]);
    }
}
