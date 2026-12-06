<?php

namespace Tests\Unit;

use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\ProductRequest;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;
use Tests\TestCase;

class CatalogRulesTest extends TestCase
{
    public function test_product_request_declares_expected_rules(): void
    {
        $rules = (new ProductRequest)->rules();

        $expected = [
            'category_id', 'brand_id', 'name', 'slug', 'sku', 'description', 'status',
            'stock', 'is_visible', 'meta_title', 'meta_description', 'published_at',
            'images', 'images.*', 'alts', 'alts.*', 'specs', 'specs.*.label',
            'specs.*.value', 'manual_badges', 'manual_badges.*', 'datasheet',
            'remove_datasheet',
        ];

        $this->assertSame($expected, array_keys($rules));

        $this->assertContains('required', $rules['category_id']);
        $this->assertContains('exists:categories,id', $rules['category_id']);
        $this->assertContains('nullable', $rules['brand_id']);
        $this->assertContains('exists:brands,id', $rules['brand_id']);
        $this->assertContains('max:3', $rules['manual_badges']);
        $this->assertTrue(collect($rules['manual_badges.*'])->contains(fn ($r) => $r instanceof In));
        $this->assertContains('integer', $rules['stock']);
        $this->assertContains('min:0', $rules['stock']);
        $this->assertContains('boolean', $rules['is_visible']);
        $this->assertContains('in:draft,active,archived', $rules['status']);

        $this->assertTrue(collect($rules['slug'])->contains(fn ($r) => $r instanceof Unique));
        $this->assertTrue(collect($rules['sku'])->contains(fn ($r) => $r instanceof Unique));
    }

    public function test_category_request_declares_expected_rules(): void
    {
        $rules = (new CategoryRequest)->rules();

        $this->assertSame(
            ['name', 'slug', 'description', 'parent_id', 'status', 'display_order'],
            array_keys($rules)
        );

        $this->assertContains('in:active,inactive', $rules['status']);
        $this->assertContains('integer', $rules['display_order']);
        $this->assertContains('min:0', $rules['display_order']);

        $this->assertTrue(collect($rules['slug'])->contains(fn ($r) => $r instanceof Unique));
        $this->assertContains('exists:categories,id', $rules['parent_id']);
    }
}
