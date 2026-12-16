<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $guarded = [];

    public function request()
    {
        return $this->belongsTo(PaymentRequest::class, 'payment_request_id');
    }
}
