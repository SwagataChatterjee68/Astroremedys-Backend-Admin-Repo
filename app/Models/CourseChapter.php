<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseChapter extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'chapter_name',
        'chapter_description',
        'chapter_images',
        'youtube_link',
        'chapter_video',
        'chapter_document',
        'isActive',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'chapter_images' => 'array',

    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function getChapterDocumentAttribute($value)
    {
        if (empty($value)) {
            return $value;
        }

        // ensure "public/" prefix exists
        if (strpos($value, 'public/') !== 0) {
            return 'public/' . $value;
        }

        return $value;
    }

    public function getChapterVideoAttribute($value)
    {
        if (empty($value)) {
            return $value;
        }

        // ensure "public/" prefix exists
        if (strpos($value, 'public/') !== 0) {
            return 'public/' . $value;
        }

        return $value;
    }
}
