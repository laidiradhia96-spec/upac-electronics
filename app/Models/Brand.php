<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'status',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function logoUrl(): ?string
    {
        return filled($this->logo_path)
            ? route('media.brand', $this->id)
            : null;
    }

    public function hasLogo(): bool
    {
        return filled($this->logo_path)
            && str_starts_with((string) $this->logo_path, 'brands/')
            && Storage::disk('public')->exists((string) $this->logo_path);
    }
}
