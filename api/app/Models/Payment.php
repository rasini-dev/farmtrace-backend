<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'card_name',
        'card_number_last4',
        'amount',
        'status',
        'transaction_id',
    ];
}
