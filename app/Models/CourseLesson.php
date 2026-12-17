<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CourseLesson extends Model
{
    protected $fillable = [
        'course_topic_id', 'title', 'position',
        'hook', 'content', 'practice',
        'video_platform', 'video_url',
        'has_test', 'has_essay',
    ];

    protected $casts = [
        'has_test' => 'boolean',
        'has_essay' => 'boolean',
    ];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(CourseTopic::class, 'course_topic_id');
    }

    public function scriptures(): HasMany
    {
        return $this->hasMany(LessonScripture::class)->orderBy('position');
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lesson_teacher')->withTimestamps();
    }

    public function test(): HasOne
    {
        return $this->hasOne(Test::class);
    }
}
