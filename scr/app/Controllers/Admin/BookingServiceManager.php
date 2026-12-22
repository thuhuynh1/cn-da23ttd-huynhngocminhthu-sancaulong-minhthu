<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\BookingService;
use CodeIgniter\Database\Exceptions\DatabaseException;

class BookingServiceManager extends BaseController
{
    protected BookingService $bookingService;

    public function __construct()
    {
        $this->bookingService = new BookingService();
    }

    public function add()
    {
        $bookingId = (int) $this->request->getPost('booking_id');
        try {
            $this->bookingService->addService(
                $bookingId,
                (int) $this->request->getPost('service_id'),
                (int) $this->request->getPost('quantity')
            );
            $this->logAction('ADD_SERVICE', 'bookings', $bookingId, 'Thêm dịch vụ vào đơn');
            return redirect()->back()->with('success', 'Thêm dịch vụ thành công');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function update()
    {
        $bookingServiceId = (int) $this->request->getPost('booking_service_id');
        try {
            $bookingId = $this->bookingService->updateServiceQuantity(
                $bookingServiceId,
                (int) $this->request->getPost('quantity')
            );
            $this->logAction('UPDATE_SERVICE', 'bookings', $bookingId, 'Sửa số lượng dịch vụ');
            return redirect()->back()->with('success', 'Cập nhật số lượng thành công');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function remove()
    {
        $bookingServiceId = (int) $this->request->getPost('booking_service_id');
        try {
            $bookingId = $this->bookingService->removeService($bookingServiceId);
            $this->logAction('REMOVE_SERVICE', 'bookings', $bookingId, 'Xóa dịch vụ khỏi đơn');
            return redirect()->back()->with('success', 'Xóa dịch vụ thành công');
        } catch (DatabaseException $exception) {
            return $this->deleteDatabaseFailure(
                $exception,
                'booking_services',
                $bookingServiceId,
                'Lỗi khi xóa dịch vụ khỏi đơn'
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
