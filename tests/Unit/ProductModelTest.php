<?php

namespace Tests\Unit;

use App\Models\Product;
use Carbon\CarbonInterface;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    public function test_stock_is_cast_to_integer(): void
    {
        $product = new Product(['stock' => '5']);

        $this->assertSame(5, $product->stock);
        $this->assertIsInt($product->stock);
    }

    public function test_visibility_fields_are_cast(): void
    {
        $product = new Product([
            'is_visible' => '0',
            'rupture_activated_at' => '2026-11-20 10:30:00',
        ]);

        $this->assertFalse($product->is_visible);
        $this->assertInstanceOf(CarbonInterface::class, $product->rupture_activated_at);
        $this->assertSame('2026-11-20 10:30:00', $product->rupture_activated_at->format('Y-m-d H:i:s'));
    }

    public function test_published_at_is_cast_to_datetime(): void
    {
        $product = new Product(['published_at' => '2026-11-15 10:30:00']);

        $this->assertInstanceOf(CarbonInterface::class, $product->published_at);
        $this->assertSame('2026-11-15 10:30:00', $product->published_at->format('Y-m-d H:i:s'));
    }

    public function test_badges_allow_new_with_manual_badges_and_rupture_is_exclusive(): void
    {
        $product = new Product([
            'stock' => 5,
            'published_at' => now(),
            'manual_badges' => ['stock_limited', 'best_seller'],
        ]);
        $this->assertSame(['Stock limité', 'Meilleure vente', 'Nouveau'], array_column($product->badges(), 'label'));

        $product->manual_badges = ['rupture', 'stock_limited', 'best_seller'];
        $product->rupture_activated_at = now();
        $this->assertSame(['Rupture de stock'], array_column($product->badges(), 'label'));

        $product->manual_badges = ['best_seller', 'stock_limited'];
        $product->rupture_activated_at = null;
        $product->published_at = now()->subDays(31);
        $this->assertSame(['Stock limité', 'Meilleure vente'], array_column($product->badges(), 'label'));
        $this->assertSame(['best_seller', 'stock_limited'], $product->manualBadges());

        $product->manual_badges = [];
        $this->assertSame([], $product->badges());
    }

    public function test_expired_rupture_is_not_rendered_as_badge(): void
    {
        $product = new Product([
            'published_at' => now(),
            'manual_badges' => ['rupture'],
            'rupture_activated_at' => now()->subDays(16),
        ]);

        $this->assertNotContains('Rupture de stock', array_column($product->badges(), 'label'));
        $this->assertTrue($product->ruptureExpired());
        $this->assertFalse($product->badgeRupture());
    }

    public function test_stock_zero_alone_does_not_activate_rupture(): void
    {
        $product = new Product(['stock' => 0, 'published_at' => now()]);

        $this->assertFalse($product->ruptureActive());
        $this->assertFalse($product->badgeRupture());
        $this->assertSame(['Nouveau'], array_column($product->badges(), 'label'));
    }
}
