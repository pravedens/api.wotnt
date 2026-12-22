<?php

namespace App\Models;

use App\Models\Concerns\HasStorageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    use HasStorageUrls;

    protected $fillable = ['certificate_uuid', 'course_id', 'user_id', 'issued_at', 'pdf_path'];

    protected $casts = ['issued_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Certificate $cert) {
            if (empty($cert->certificate_uuid)) {
                $cert->certificate_uuid = (string) Str::uuid();
            }
            if (empty($cert->issued_at)) {
                $cert->issued_at = now();
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getVerificationUrl(): string
    {
        return route('certificates.verify', ['uuid' => $this->certificate_uuid]);
    }

     // 🆕 Аксессор для PDF-ссылки
    protected function pdfUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn () => $this->storageUrl($this->pdf_path),
        );
    }
}
