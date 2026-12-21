<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReikiService extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'image',
        'subtitle',
        'about_description',
        'isActive',
    ];
}
