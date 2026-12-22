<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;

/**
 * Public/Contact - Trang liên hệ
 */
class Contact extends BaseController
{
    /**
     * Trang liên hệ
     */
    public function index()
    {
        $config = $this->siteConfig();

        return view('public/contact', [
            'config'      => $config,
            'currentUser' => $this->currentUser,
        ]);
    }

}
