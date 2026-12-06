<?php

namespace Tests\Unit;

use App\Support\CompareSelection;
use PHPUnit\Framework\TestCase;

class CompareSelectionTest extends TestCase
{
    public function test_it_keeps_at_most_four_unique_valid_slugs_in_order(): void
    {
        $this->assertSame(
            ['produit-un', 'produit-deux', 'produit-trois', 'produit-quatre'],
            CompareSelection::normalize([
                ' produit-un ',
                'produit-deux',
                'produit-deux',
                '',
                'produit-trois',
                'produit-quatre',
                'produit-cinq',
            ])
        );
    }

    public function test_it_ignores_invalid_values(): void
    {
        $this->assertSame(
            ['produit-un'],
            CompareSelection::normalize([123, null, 'A_B', ['x'], ' produit-un '])
        );
    }

    public function test_it_exposes_a_strict_limit_of_four(): void
    {
        $this->assertSame(4, CompareSelection::MAX_PRODUCTS);
    }
}
