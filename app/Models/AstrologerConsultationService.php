<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AstrologerConsultationService extends Model
{
    use HasFactory;

    protected $fillable = [
        'astrologer_id',
        'consultation_service_id',
        'price',
        'duration',
        'duration_unit',
        'is_active',
    ];

    public function consultationType()
    {
        return $this->belongsTo(\App\Models\AstrologerType::class, 'consultation_service_id');
    }
}
