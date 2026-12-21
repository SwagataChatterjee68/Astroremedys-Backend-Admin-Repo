<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\UserModel\User;

class ReportPurchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'report_product_id',
        'amount_paid',
        'payment_status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reportProduct()
    {
        return $this->belongsTo(ReportProduct::class, 'report_product_id');
    }
}
