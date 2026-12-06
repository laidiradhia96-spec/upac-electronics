<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class HeroMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'path',
        'original_name',
        'alt',
        'mime_type',
        'size_bytes',
        'checksum',
        'width',
        'height',
        'duration_seconds',
        'uploaded_by',
        'is_active',
        'is_previous',
        'activated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_previous' => 'boolean',
        'activated_at' => 'datetime',
        'size_bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePrevious(Builder $query): Builder
    {
        return $query->where('is_previous', true);
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function url(): string
    {
        return route('media.hero.show', $this);
    }

    public function fileExists(): bool
    {
        return str_starts_with((string) $this->path, 'hero-media/')
            && Storage::disk('local')->exists((string) $this->path);
    }
}
