<?php

namespace App\Models;

class CancellationModel extends BaseModel
{
    protected $table      = 'cancellations';
    protected $primaryKey = 'id';
    protected $allowedFields = ['booking_id', 'reason', 'cancelled_by', 'cancelled_at', 'venue_fault', 'customer_cancelled'];
}
