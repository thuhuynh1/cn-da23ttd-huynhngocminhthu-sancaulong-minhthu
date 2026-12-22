<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class LegacyDeleteRedirect extends BaseController
{
    public function users($id)
    {
        return $this->redirectToList('admin/users');
    }

    public function courts($id)
    {
        return $this->redirectToList('admin/courts');
    }

    public function services($id)
    {
        return $this->redirectToList('admin/services');
    }

    public function closures($id)
    {
        return $this->redirectToList('admin/closures');
    }

    public function closuresBulk($courtId)
    {
        return $this->redirectToList('admin/closures');
    }

    private function redirectToList(string $url)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return redirect()->to(site_url($url));
    }
}
