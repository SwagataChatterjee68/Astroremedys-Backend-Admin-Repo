<?php

namespace App\Models\AdminModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppHomeSection extends Model
{
    use HasFactory;
    
    protected $table = 'app_home_sections';

    protected $fillable = [
        'section_group',
        'title',
        'image_path',
        'app_route',
        'is_active',
    ];
}
