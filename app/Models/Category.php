<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image_path',
        'parent_id',
        'status',
        'display_order',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function imageUrl(): ?string
    {
        return filled($this->image_path) && str_starts_with((string) $this->image_path, 'categories/')
            ? route('media.category', $this->id)
            : null;
    }

    public function hasImage(): bool
    {
        return filled($this->image_path)
            && str_starts_with((string) $this->image_path, 'categories/')
            && Storage::disk('public')->exists((string) $this->image_path);
    }
}
