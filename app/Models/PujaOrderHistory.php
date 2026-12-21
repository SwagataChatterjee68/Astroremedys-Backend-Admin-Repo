<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PujaOrderHistory extends Model
{
    use HasFactory;

    protected $table = 'puja_order_histories';

    protected $fillable = [
        'puja_order_id',
        'action',
        'performed_by_type',
        'performed_by_id',
        'previous_status',
        'new_status',
        'notes',
    ];

    public function order()
    {
        return $this->belongsTo(PujaOrder::class, 'puja_order_id');
    }
}

