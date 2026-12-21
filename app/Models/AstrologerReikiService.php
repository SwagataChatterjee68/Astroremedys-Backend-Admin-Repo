<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AstrologerReikiService extends Model
{
    use HasFactory;

    protected $table = 'astrologer_reiki_services';

    protected $fillable = [
        'astrologer_id', 
        'reiki_service_id', 
        'price', 
        'duration', 
        'duration_unit', 
        'is_active'
    ];

    public function reikiService()
    {
        return $this->belongsTo(\App\Models\ReikiService::class, 'reiki_service_id');
    }

    public function astrologer()
    {
        return $this->belongsTo(\App\Models\AstrologerModel\Astrologer::class, 'astrologer_id');
    }
}
