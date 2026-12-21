<?php

namespace App\Models\AdminModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AiReadingBanner extends Model
{
    use HasFactory;

    protected $table = 'ai_reading_banners';

    protected $fillable = [
        'banner_type',
        'image',
        'title',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    protected $appends = [
        'image_url',
        'bannerImage',
        'full_image_url',
    ];

    public function getImageUrlAttribute()
    {
        if (empty($this->image)) return null;
        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }
        $clean = ltrim($this->image, '/');
        return Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
    }

    public function getBannerImageAttribute()
    {
        return $this->image;
    }

    public function getFullImageUrlAttribute()
    {
        return $this->getImageUrlAttribute();
    }
}

