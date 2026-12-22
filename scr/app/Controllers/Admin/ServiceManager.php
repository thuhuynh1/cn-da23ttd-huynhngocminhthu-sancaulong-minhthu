<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Admin/ServiceManager - Quản lý dịch vụ (nước, vợt, cầu ...).
 * - Phân biệt hàng hóa (có tồn kho) vs dịch vụ thuê
 * - Upload ảnh tương tự courts
 * - Nhập thêm tồn kho, cảnh báo sắp hết
 * - Ghi nhật ký thao tác
 */
class ServiceManager extends BaseController
{
    protected $serviceModel;
    protected \App\Services\ImageUploadService $imageUploadService;
    protected $perPage = 10;

    public function __construct()
    {
        $this->serviceModel = new \App\Models\ServiceModel();
        $this->imageUploadService = new \App\Services\ImageUploadService();
    }

    /**
     * Danh sách dịch vụ với tìm kiếm & phân trang
     */
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $search = $this->request->getGet('search') ?? '';
        $page = (int) ($this->request->getGet('page') ?? 1);

        $total = $this->serviceModel->countSearch($search);
        $offset = ($page - 1) * $this->perPage;
        $services = $this->serviceModel->search($search, $this->perPage, $offset);

        // Thêm cảnh báo tồn kho
        foreach ($services as &$service) {
            if ($service['is_inventory'] && $service['stock_quantity'] < 20) {
                $service['stock_warning'] = true;
            }
        }

        $totalPages = ceil($total / $this->perPage);

        return view('admin/services/index', [
            'services'    => $services,
            'search'      => $search,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
            'currentUser' => $this->currentUser,
            'configs'     => $this->siteConfig(),
        ]);
    }

    /**
     * Form tạo dịch vụ mới
     */
    public function create()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return view('admin/services/form', [
            'service' => null,
            'configs' => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu dịch vụ mới
     */
    public function store()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $data = $this->request->getPost(['name', 'description', 'unit_price', 'is_inventory', 'stock_quantity', 'status']);

        $rules = [
            'name'          => ['label' => 'Tên dịch vụ', 'rules' => 'required|max_length[150]'],
            'description'   => ['label' => 'Mô tả', 'rules' => 'max_length[500]'],
            'unit_price'    => ['label' => 'Đơn giá', 'rules' => 'required|numeric|greater_than_equal_to[0]'],
            'is_inventory'  => ['label' => 'Quản lý tồn kho', 'rules' => 'required|in_list[0,1]'],
            'stock_quantity' => ['label' => 'Số lượng tồn kho', 'rules' => 'numeric|greater_than_equal_to[0]'],
            'status'        => ['label' => 'Trạng thái', 'rules' => 'required|in_list[active,inactive]'],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->serviceModel->nameExists($data['name'])) {
            return redirect()->back()->withInput()
                ->with('errors', ['name' => 'Tên dịch vụ này đã tồn tại.']);
        }

        try {
            $imageUrl = $this->imageUploadService->upload($this->request->getFile('image'), 'services');
        } catch (\RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        $serviceData = [
            'name'          => $data['name'],
            'description'   => $data['description'] ?? null,
            'unit_price'    => (float) $data['unit_price'],
            'is_inventory'  => (int) $data['is_inventory'],
            'stock_quantity' => $data['is_inventory'] ? max(0, (int) ($data['stock_quantity'] ?? 0)) : 0,
            'image_url'     => $imageUrl,
            'status'        => $data['status'],
        ];

        $serviceId = $this->serviceModel->insert($serviceData);

        $this->logAction('CREATE_SERVICE', 'services', $serviceId, "Tạo dịch vụ {$data['name']}");

        return redirect()->to(site_url('admin/services'))->with('success', 'Tạo dịch vụ thành công!');
    }

    /**
     * Form sửa dịch vụ
     */
    public function edit($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $service = $this->serviceModel->find((int) $id);
        if (!$service) {
            return redirect()->back()->with('error', 'Dịch vụ không tồn tại.');
        }

        return view('admin/services/form', [
            'service' => $service,
            'configs' => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu sửa dịch vụ
     */
    public function update($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $service = $this->serviceModel->find((int) $id);
        if (!$service) {
            return redirect()->back()->with('error', 'Dịch vụ không tồn tại.');
        }

        $data = $this->request->getPost(['name', 'description', 'unit_price', 'is_inventory', 'stock_quantity', 'status']);

        $rules = [
            'name'          => ['label' => 'Tên dịch vụ', 'rules' => 'required|max_length[150]'],
            'description'   => ['label' => 'Mô tả', 'rules' => 'max_length[500]'],
            'unit_price'    => ['label' => 'Đơn giá', 'rules' => 'required|numeric|greater_than_equal_to[0]'],
            'is_inventory'  => ['label' => 'Quản lý tồn kho', 'rules' => 'required|in_list[0,1]'],
            'stock_quantity' => ['label' => 'Số lượng tồn kho', 'rules' => 'numeric|greater_than_equal_to[0]'],
            'status'        => ['label' => 'Trạng thái', 'rules' => 'required|in_list[active,inactive]'],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->serviceModel->nameExists($data['name'], (int) $id)) {
            return redirect()->back()->withInput()
                ->with('errors', ['name' => 'Tên dịch vụ này đã tồn tại.']);
        }

        $updateData = [
            'name'          => $data['name'],
            'description'   => $data['description'] ?? null,
            'unit_price'    => (float) $data['unit_price'],
            'is_inventory'  => (int) $data['is_inventory'],
            'stock_quantity' => $data['is_inventory'] ? max(0, (int) ($data['stock_quantity'] ?? 0)) : 0,
            'status'        => $data['status'],
        ];

        try {
            $imageUrl = $this->imageUploadService->upload($this->request->getFile('image'), 'services');
        } catch (\RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        if ($imageUrl !== null) {
            $updateData['image_url'] = $imageUrl;
        }

        if (! $this->serviceModel->update($id, $updateData)) {
            $this->imageUploadService->deleteManaged($imageUrl, 'services');
            return redirect()->back()->withInput()->with('error', 'Không thể cập nhật dịch vụ.');
        }

        $this->logAction('UPDATE_SERVICE', 'services', (int) $id, "Sửa dịch vụ {$data['name']}");
        if ($imageUrl !== null) {
            $this->imageUploadService->deleteManaged($service['image_url'], 'services');
        }

        return redirect()->to(site_url('admin/services'))->with('success', 'Cập nhật dịch vụ thành công!');
    }

    /**
     * Xóa dịch vụ (kiểm tra tham chiếu)
     */
    public function delete($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $service = $this->serviceModel->find((int) $id);
        if (!$service) {
            return redirect()->back()->with('error', 'Dịch vụ không tồn tại.');
        }

        if ($this->serviceModel->isUsedInBookings((int) $id)) {
            try {
                if (! $this->serviceModel->update((int) $id, ['status' => 'inactive'])) {
                    return redirect()->to(site_url('admin/services'))
                        ->with('error', 'Không thể chuyển dịch vụ sang trạng thái ngừng kinh doanh.');
                }
            } catch (DatabaseException $exception) {
                return $this->deleteDatabaseFailure(
                    $exception,
                    'services',
                    (int) $id,
                    "Lỗi khi ngừng kinh doanh dịch vụ {$service['name']}"
                );
            }

            $this->logAction('DISCONTINUE_SERVICE', 'services', (int) $id,
                "Ngừng kinh doanh dịch vụ {$service['name']} do đã được sử dụng trong đơn");

            return redirect()->to(site_url('admin/services'))
                ->with('success', 'Dịch vụ đã từng được bán nên đã chuyển sang ngừng kinh doanh; dữ liệu đơn cũ được giữ lại.');
        }

        try {
            $this->serviceModel->delete((int) $id);
        } catch (DatabaseException $exception) {
            return $this->deleteDatabaseFailure(
                $exception,
                'services',
                (int) $id,
                "Lỗi khi xóa dịch vụ {$service['name']}"
            );
        }

        if ($service['image_url']) {
            $this->imageUploadService->deleteManaged($service['image_url'], 'services');
        }

        $this->logAction('DELETE_SERVICE', 'services', (int) $id, "Xóa dịch vụ {$service['name']}");

        return redirect()->to(site_url('admin/services'))->with('success', 'Xóa dịch vụ thành công!');
    }

    /**
     * Nhập thêm tồn kho (chỉ admin)
     */
    public function addStock($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $service = $this->serviceModel->find((int) $id);
        if (!$service) {
            return redirect()->back()->with('error', 'Dịch vụ không tồn tại.');
        }

        if (!$service['is_inventory']) {
            return redirect()->back()->with('error', 'Dịch vụ này không quản lý tồn kho.');
        }

        $quantityInput = $this->request->getPost('quantity');
        $quantity = is_string($quantityInput) ? filter_var($quantityInput, FILTER_VALIDATE_INT) : false;

        if ($quantity === false || $quantity <= 0) {
            return redirect()->back()->withInput()->with('error', 'Số lượng nhập phải là số nguyên lớn hơn 0.');
        }

        if (! $this->serviceModel->addStock((int) $id, $quantity)) {
            return redirect()->back()->with('error', 'Không thể cập nhật tồn kho.');
        }

        $this->logAction('ADD_STOCK', 'services', (int) $id, "Nhập thêm {$quantity} {$service['name']}");

        return redirect()->back()->with('success', "Nhập thêm {$quantity} cái thành công!");
    }

}
