<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;

class Pages extends BaseController
{
    public function about()
    {
        return redirect()->to(site_url('/') . '#gioi-thieu', 301);
    }

    public function policies()
    {
        return redirect()->to(site_url('/') . '#chinh-sach', 301);
    }

}
