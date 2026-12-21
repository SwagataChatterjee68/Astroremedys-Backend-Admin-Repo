<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AstrologerPuja extends Model
{
    use HasFactory;

    protected $table = 'astrologer_pujas';

    protected $fillable = [
        'astrologer_id', 
        'puja_id', 
        'price', 
        'duration', 
        'duration_unit', 
        'is_active'
    ];

    public function puja()
    {
        return $this->belongsTo(\App\Models\Puja::class, 'puja_id');
    }

    public function astrologer()
    {
        return $this->belongsTo(\App\Models\AstrologerModel\Astrologer::class, 'astrologer_id');
    }
}
