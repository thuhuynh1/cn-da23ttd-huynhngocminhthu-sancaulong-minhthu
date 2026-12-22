<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SystemConfigModel;
use App\Services\StaticPageContentSanitizer;
use CodeIgniter\Exceptions\PageNotFoundException;

class StaticPageManager extends BaseController
{
    private const PAGES = [
        'about' => [
            'key' => 'page_about',
            'title' => 'Giới thiệu',
        ],
        'policies' => [
            'key' => 'page_policies',
            'title' => 'Chính sách',
        ],
    ];

    protected SystemConfigModel $configModel;
    protected StaticPageContentSanitizer $contentSanitizer;

    public function __construct()
    {
        $this->configModel = new SystemConfigModel();
        $this->contentSanitizer = new StaticPageContentSanitizer();
    }

    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return view('admin/pages/index', [
            'pages' => self::PAGES,
            'currentUser' => $this->currentUser,
            'configs' => $this->siteConfig(),
        ]);
    }

    public function edit(string $slug)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $page = $this->pageInfo($slug);

        return view('admin/pages/edit', [
            'page' => $page,
            'content' => $this->configModel->getValue($page['key'], ''),
            'currentUser' => $this->currentUser,
            'configs' => $this->siteConfig(),
        ]);
    }

    public function save(string $slug)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $page = $this->pageInfo($slug);
        $content = $this->request->getPost('content');
        if (! is_string($content)) {
            $content = '';
        }

        if (trim($content) === '') {
            return redirect()->back()
                ->withInput()
                ->with('errors', ['content' => 'Nội dung trang không được để trống.']);
        }

        if (strlen($content) > 60000) {
            return redirect()->back()
                ->withInput()
                ->with('errors', ['content' => 'Nội dung không được vượt quá 60.000 byte.']);
        }

        $safeContent = $this->contentSanitizer->sanitize($content);
        $this->configModel->updateChangedValues([
            $page['key'] => $safeContent,
        ]);
        $configId = $this->configModel->getIdForKey($page['key']);
        if ($configId === null) {
            throw new \RuntimeException('Không tìm thấy cấu hình nội dung trang sau khi lưu.');
        }
        $this->logAction(
            'UPDATE_PAGE_CONTENT',
            'system_configs',
            $configId,
            'Cập nhật nội dung trang ' . $page['title']
        );

        return redirect()->to(site_url('admin/pages'))
            ->with('success', 'Đã lưu nội dung trang ' . $page['title']);
    }

    private function pageInfo(string $slug): array
    {
        if (! isset(self::PAGES[$slug])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return self::PAGES[$slug];
    }
}
