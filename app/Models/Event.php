<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'description', 'content',
        'start_time', 'end_time', 'location', 'thumbnail', 'color',
        'is_public', 'allowed_roles', 'allowed_genders', 'status',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'is_public' => 'boolean',
        'allowed_roles' => 'array',
        'allowed_genders' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->slug)) {
                $event->slug = Str::slug($event->title).'-'.Str::random(5);
            }
            if (empty($event->color)) {
                // Генерируем цвет из случайной строки
                $event->color = '#'.substr(Str::random(6), 0, 6);
            }
        });
    }

    public function isPast(): bool
    {
        $end = $this->end_time ?? $this->start_time;

        return $end !== null && $end->isPast();
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_attendances')->withTimestamps();
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->thumbnail) {
                    return null;
                }

                // Пытаемся получить URL через диск
                $disk = Storage::disk('yandex');

                // Если у диска есть метод url — используем его
                if (method_exists($disk, 'url')) {
                    return $disk->url($this->thumbnail);
                }

                // Иначе собираем вручную из конфига
                $baseUrl = config('filesystems.disks.yandex.url');

                return $baseUrl ? rtrim($baseUrl, '/').'/'.ltrim($this->thumbnail, '/') : null;
            },
        );
    }
}
