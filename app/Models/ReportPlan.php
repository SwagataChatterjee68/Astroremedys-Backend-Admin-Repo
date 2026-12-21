<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportPlan extends Model
{
    use HasFactory;

    protected $table = 'report_plans';

    protected $fillable = [
        'title',
        'report_type',
        'plan',
        'price',
        'image',
        'pdf_file',
        'description',
        'isActive',
        'isDelete',
    ];
}
