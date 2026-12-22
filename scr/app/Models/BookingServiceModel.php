<?php

namespace App\Models;

class BookingServiceModel extends BaseModel
{
    protected $table      = 'booking_services';
    protected $primaryKey = 'id';
    protected $allowedFields = ['booking_id', 'service_id', 'quantity', 'price_snapshot'];
}
