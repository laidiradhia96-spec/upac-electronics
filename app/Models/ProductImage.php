<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'path',
        'alt',
        'width',
        'height',
        'is_primary',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'is_primary' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrlAttribute(): string
    {
        if ((int) $this->id === 2) {
            return asset('media/webp/products/2/VJT7AsgTjnonFnEixJTqsfKMoLvW1Nc6reU7TpJS.webp');
        }

        return route('media.show', $this->id);
    }
}
