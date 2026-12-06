<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    private const RUPTURE_WINDOW_DAYS = 15;

    private const NEW_WINDOW_DAYS = 30;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'description',
        'status',
        'stock',
        'is_visible',
        'meta_title',
        'meta_description',
        'manual_badges',
        'rupture_activated_at',
        'published_at',
    ];

    protected static function booted(): void
    {
        static::forceDeleting(function (Product $product): void {
            $product->specs()->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'is_visible' => 'boolean',
            'manual_badges' => 'array',
            'rupture_activated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('position');
    }

    public function manualBadges(): array
    {
        return array_values(array_unique(array_filter((array) $this->manual_badges)));
    }

    public function badgeNew(): bool
    {
        return $this->isNew();
    }

    public function badgeBestSeller(): bool
    {
        return in_array('best_seller', $this->manualBadges(), true);
    }

    public function badgeStockLimited(): bool
    {
        return in_array('stock_limited', $this->manualBadges(), true);
    }

    public function ruptureActive(): bool
    {
        return in_array('rupture', $this->manualBadges(), true);
    }

    public function badgeRupture(): bool
    {
        return $this->ruptureActive() && ! $this->ruptureExpired();
    }

    public function badges(): array
    {
        if ($this->badgeRupture()) {
            return [['label' => 'Rupture de stock', 'class' => 'badge-out']];
        }

        $badges = [];

        if ($this->badgeStockLimited()) {
            $badges[] = ['label' => 'Stock limité', 'class' => 'badge-limited'];
        }

        if ($this->badgeBestSeller()) {
            $badges[] = ['label' => 'Meilleure vente', 'class' => 'badge-best'];
        }

        if ($this->badgeNew()) {
            $badges[] = ['label' => 'Nouveau', 'class' => 'badge-new'];
        }

        return $badges;
    }

    public function badge(): ?array
    {
        return $this->badges()[0] ?? null;
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('position');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePublicVisible($query)
    {
        return $query
            ->where('status', 'active')
            ->where('is_visible', true)
            ->where(function ($inner) {
                $inner->whereNull('rupture_activated_at')
                    ->orWhere('rupture_activated_at', '>=', now()->subDays(self::RUPTURE_WINDOW_DAYS));
            });
    }

    public function isNew(int $days = self::NEW_WINDOW_DAYS): bool
    {
        $date = $this->published_at ?? $this->created_at;

        return $date !== null && $date->gte(now()->subDays($days));
    }

    public function ruptureExpired(): bool
    {
        return $this->rupture_activated_at !== null
            && $this->rupture_activated_at->lt(now()->subDays(self::RUPTURE_WINDOW_DAYS));
    }

    public function syncRuptureTimestamp(bool $wasActive): void
    {
        $isActive = $this->ruptureActive();

        if (! $isActive) {
            $this->rupture_activated_at = null;

            return;
        }

        if (! $wasActive || $this->rupture_activated_at === null) {
            $this->rupture_activated_at = now();
        }
    }

    public function publishIfNeeded(): void
    {
        if ($this->status === 'active' && $this->published_at === null) {
            $this->published_at = now();
        }
    }

    public function hide(): void
    {
        $this->is_visible = false;
    }

    public function unhide(): void
    {
        $this->is_visible = true;
    }
}
