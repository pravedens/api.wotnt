<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonScripture extends Model
{
    protected $fillable = [
        'course_lesson_id', 'book_id', 'book_name', 'chapter_id', 'verse_id',
        'verse_to_id', 'text', 'position',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CourseLesson::class, 'course_lesson_id');
    }
}
