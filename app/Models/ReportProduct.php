<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\UserModel\ReportType;

class ReportProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'price',
        'pdf_file_path',
        'image',
        'is_active',
    ];

    protected $casts = [
        'pdf_file_path' => 'array',
    ];

    public function getPdfFilePathAttribute($value)
    {
        if (empty($value)) {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $paths = is_array($decoded) ? $decoded : [$value];
        } else if (is_array($value)) {
            $paths = $value;
        } else {
            $paths = [];
        }

        foreach ($paths as $key => $path) {
            if (is_string($path) && strpos($path, 'public/') !== 0) {
                $paths[$key] = 'public/' . $path;
            }
        }

        return array_values($paths);
    }
}
