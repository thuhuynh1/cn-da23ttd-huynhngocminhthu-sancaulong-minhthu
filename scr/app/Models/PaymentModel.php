<?php

namespace App\Models;

class PaymentModel extends BaseModel
{
    protected $table      = 'payments';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'booking_id', 'method', 'payment_type', 'status', 'amount', 
        'paid_at', 'confirmed_by', 'reference_code', 'refund_of_payment_id'
    ];
}
