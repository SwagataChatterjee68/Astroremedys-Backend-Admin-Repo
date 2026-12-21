<?php

namespace App\Models\AdminModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiReadingContent extends Model
{
    use HasFactory;

    protected $table = 'ai_reading_contents';

    protected $fillable = [
        'type',
        'card_key',
        'title',
        'description',
        'icon',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];
}

