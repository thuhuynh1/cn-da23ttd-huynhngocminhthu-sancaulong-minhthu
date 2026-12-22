<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Admin/CourtManager - Quản lý sân cầu lông (thêm/sửa/xóa).
 * - Upload ảnh: jpg/png/webp, tối đa 2 MB, lưu ngoài thư mục thực thi mã
 * - Soft delete qua status = maintenance/inactive
 * - Kiểm tra tham chiếu (không xóa sân có đơn đặt)
 * - Ghi nhật ký thao tác
 */
class CourtManager extends BaseController
{
    protected $courtModel;
    protected $priceModel;
    protected \App\Services\ImageUploadService $imageUploadService;
    protected $perPage = 10;

    public function __construct()
    {
        $this->courtModel = new \App\Models\CourtModel();
        $this->priceModel = new \App\Models\PriceRuleModel();
        $this->imageUploadService = new \App\Services\ImageUploadService();
    }

    /**
     * Danh sách sân với tìm kiếm & phân trang
     */
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $search = $this->request->getGet('search') ?? '';
        $page = (int) ($this->request->getGet('page') ?? 1);

        $total = $this->courtModel->countSearch($search);
        $offset = ($page - 1) * $this->perPage;
        $courts = $this->courtModel->search($search, $this->perPage, $offset);

        // Thêm thông tin giá cho mỗi sân
        foreach ($courts as &$court) {
            $court['missing_prices'] = $this->priceModel->getMissingPrices($court['id']);
        }

        $totalPages = ceil($total / $this->perPage);

        return view('admin/courts/index', [
            'courts'      => $courts,
            'search'      => $search,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
            'currentUser' => $this->currentUser,
            'configs'     => $this->siteConfig(),
        ]);
    }

    /**
     * Form tạo sân mới
     */
    public function create()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return view('admin/courts/form', [
            'court' => null,
            'configs' => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu sân mới
     */
    public function store()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $data = $this->request->getPost(['code', 'name', 'court_type', 'status', 'description']);

        $rules = [
            'code'        => ['label' => 'Mã sân', 'rules' => 'required|regex_match[/^[A-Z0-9]+$/]|is_unique[courts.code]|max_length[20]'],
            'name'        => ['label' => 'Tên sân', 'rules' => 'required|max_length[100]'],
            'court_type'  => ['label' => 'Loại sân', 'rules' => 'required|in_list[indoor,outdoor]'],
            'status'      => ['label' => 'Trạng thái', 'rules' => 'required|in_list[active,maintenance]'],
            'description' => ['label' => 'Mô tả', 'rules' => 'max_length[500]'],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $imageUrl = $this->imageUploadService->upload($this->request->getFile('image'), 'courts');
        } catch (\RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        $courtData = [
            'code'        => strtoupper($data['code']),
            'name'        => $data['name'],
            'court_type'  => $data['court_type'],
            'status'      => $data['status'],
            'description' => $data['description'] ?? null,
            'image_url'   => $imageUrl,
        ];

        $courtId = $this->courtModel->insert($courtData);

        // Tạo giá mặc định (0 VND)
        foreach (['regular', 'peak'] as $cat) {
            foreach (['weekday', 'weekend'] as $day) {
                $this->priceModel->setPrice($courtId, $cat, $day, 0);
            }
        }

        $this->logAction('CREATE_COURT', 'courts', $courtId, "Tạo sân {$data['name']} (code={$data['code']})");

        return redirect()->to(site_url('admin/courts'))->with('success', 'Tạo sân thành công!');
    }

    /**
     * Form sửa sân
     */
    public function edit($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $court = $this->courtModel->find((int) $id);
        if (!$court) {
            return redirect()->back()->with('error', 'Sân không tồn tại.');
        }

        return view('admin/courts/form', [
            'court'   => $court,
            'configs' => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu sửa sân
     */
    public function update($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $court = $this->courtModel->find((int) $id);
        if (!$court) {
            return redirect()->back()->with('error', 'Sân không tồn tại.');
        }

        $data = $this->request->getPost(['code', 'name', 'court_type', 'status', 'description']);

        $rules = [
            'code'        => ['label' => 'Mã sân', 'rules' => 'required|regex_match[/^[A-Z0-9]+$/]|max_length[20]'],
            'name'        => ['label' => 'Tên sân', 'rules' => 'required|max_length[100]'],
            'court_type'  => ['label' => 'Loại sân', 'rules' => 'required|in_list[indoor,outdoor]'],
            'status'      => ['label' => 'Trạng thái', 'rules' => 'required|in_list[active,maintenance]'],
            'description' => ['label' => 'Mô tả', 'rules' => 'max_length[500]'],
        ];

        // Kiểm tra code trùng (ngoại trừ chính sân này)
        if ($this->courtModel->codeExists(strtoupper($data['code']), (int) $id)) {
            return redirect()->back()->with('error', 'Mã sân này đã tồn tại.');
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $updateData = [
            'code'        => strtoupper($data['code']),
            'name'        => $data['name'],
            'court_type'  => $data['court_type'],
            'status'      => $data['status'],
            'description' => $data['description'] ?? null,
        ];

        try {
            $imageUrl = $this->imageUploadService->upload($this->request->getFile('image'), 'courts');
        } catch (\RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        if ($imageUrl !== null) {
            $updateData['image_url'] = $imageUrl;
        }

        if (! $this->courtModel->update($id, $updateData)) {
            $this->imageUploadService->deleteManaged($imageUrl, 'courts');
            return redirect()->back()->withInput()->with('error', 'Không thể cập nhật sân.');
        }

        $this->logAction('UPDATE_COURT', 'courts', (int) $id, "Sửa sân {$data['name']} (code={$data['code']})");
        if ($imageUrl !== null) {
            $this->imageUploadService->deleteManaged($court['image_url'], 'courts');
        }

        return redirect()->to(site_url('admin/courts'))->with('success', 'Cập nhật sân thành công!');
    }

    /**
     * Xóa sân (kiểm tra tham chiếu trước)
     */
    public function delete($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $court = $this->courtModel->find((int) $id);
        if (!$court) {
            return redirect()->back()->with('error', 'Sân không tồn tại.');
        }

        if ($this->courtModel->hasBookings((int) $id)) {
            try {
                if (! $this->courtModel->update((int) $id, ['status' => 'maintenance'])) {
                    return redirect()->to(site_url('admin/courts'))
                        ->with('error', 'Không thể chuyển sân sang trạng thái bảo trì.');
                }
            } catch (DatabaseException $exception) {
                return $this->deleteDatabaseFailure(
                    $exception,
                    'courts',
                    (int) $id,
                    "Lỗi khi chuyển sân {$court['code']} sang bảo trì"
                );
            }

            $this->logAction('DISABLE_COURT', 'courts', (int) $id,
                "Chuyển sân {$court['name']} sang bảo trì do đã có đơn đặt");

            return redirect()->to(site_url('admin/courts'))
                ->with('success', 'Sân đã có đơn đặt nên được chuyển sang trạng thái bảo trì, không xóa dữ liệu lịch sử.');
        }

        try {
            $this->courtModel->delete((int) $id);
        } catch (DatabaseException $exception) {
            return $this->deleteDatabaseFailure(
                $exception,
                'courts',
                (int) $id,
                "Lỗi khi xóa sân {$court['code']}"
            );
        }

        $this->imageUploadService->deleteManaged($court['image_url'], 'courts');
        $this->logAction('DELETE_COURT', 'courts', (int) $id, "Xóa sân {$court['name']} (code={$court['code']})");

        return redirect()->to(site_url('admin/courts'))->with('success', 'Xóa sân thành công!');
    }

}
