<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\BrandSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBrandsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }

    private function customer(): User
    {
        return User::forceCreate([
            'name' => 'Customer',
            'email' => 'customer-'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    private function category(): Category
    {
        return Category::create([
            'name' => 'Cuisson',
            'slug' => 'cuisson',
            'status' => 'active',
            'display_order' => 1,
        ]);
    }

    private function product(Category $category, ?int $brandId = null): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'brand_id' => $brandId,
            'name' => 'Cuisinière professionnelle',
            'slug' => 'cuisiniere-professionnelle',
            'sku' => 'SKU-'.uniqid(),
            'stock' => 5,
            'status' => 'active',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.brands.index'))
            ->assertRedirect(route('admin.login.show'));
    }

    public function test_customer_is_forbidden(): void
    {
        $this->actingAs($this->customer())
            ->get(route('admin.brands.index'))
            ->assertForbidden();
    }

    public function test_admin_can_list_brands(): void
    {
        Brand::create(['name' => 'Arthur Martin', 'slug' => 'arthur-martin', 'status' => 'active', 'display_order' => 10]);

        $this->actingAs($this->admin())
            ->get(route('admin.brands.index'))
            ->assertOk()
            ->assertSee('Arthur Martin');
    }

    public function test_store_creates_brand_with_auto_slug(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.brands.store'), [
                'name' => 'Zass Turbo',
                'slug' => '',
                'status' => 'active',
                'display_order' => 20,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['name' => 'Zass Turbo', 'slug' => 'zass-turbo']);
    }

    public function test_store_rejects_duplicate_name(): void
    {
        Brand::create(['name' => 'Arthur Martin', 'slug' => 'arthur-martin', 'status' => 'active', 'display_order' => 10]);

        $this->actingAs($this->admin())
            ->post(route('admin.brands.store'), [
                'name' => 'Arthur Martin',
                'status' => 'active',
                'display_order' => 20,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_logo_is_stored_on_public_disk(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.brands.store'), [
                'name' => 'Kenwood',
                'status' => 'active',
                'display_order' => 30,
                'logo' => UploadedFile::fake()->image('logo.png', 640, 240),
            ])
            ->assertRedirect();

        $brand = Brand::firstWhere('slug', 'kenwood');
        $this->assertNotNull($brand->logo_path);
        Storage::disk('public')->assertExists($brand->logo_path);
    }

    public function test_logo_replacement_removes_old_file_after_success(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.brands.store'), [
                'name' => 'Kenwood',
                'status' => 'active',
                'display_order' => 30,
                'logo' => UploadedFile::fake()->image('old.png', 200, 100),
            ]);

        $brand = Brand::firstWhere('slug', 'kenwood');
        $oldPath = $brand->logo_path;

        $this->actingAs($this->admin())
            ->put(route('admin.brands.update', $brand), [
                'name' => 'Kenwood',
                'status' => 'active',
                'display_order' => 30,
                'logo' => UploadedFile::fake()->image('new.png', 300, 120),
            ])
            ->assertRedirect();

        $brand->refresh();
        $this->assertNotSame($oldPath, $brand->logo_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($brand->logo_path);
    }

    public function test_product_selected_brand_is_persisted_and_redisplayed_on_edit(): void
    {
        $brandA = Brand::create(['name' => 'Artinox', 'slug' => 'artinox', 'status' => 'active', 'display_order' => 10]);
        $brandB = Brand::create(['name' => 'Kumtel', 'slug' => 'kumtel', 'status' => 'active', 'display_order' => 20]);
        $category = Category::create(['name' => 'Cuisson', 'slug' => 'cuisson', 'status' => 'active', 'display_order' => 1]);

        $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'brand_id' => $brandA->id,
            'name' => 'Cuisinière Artinox',
            'slug' => '',
            'sku' => 'SKU-BR-001',
            'status' => 'active',
            'stock' => 4,
        ])->assertRedirect();

        $product = Product::firstWhere('sku', 'SKU-BR-001');
        $this->assertSame($brandA->id, (int) $product->brand_id);

        $this->actingAs($this->admin())->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Artinox')
            ->assertSee('value="'.$brandA->id.'" selected', false);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'brand_id' => $brandB->id,
            'name' => 'Cuisinière Artinox',
            'slug' => $product->slug,
            'sku' => 'SKU-BR-001',
            'status' => 'active',
            'stock' => 4,
        ])->assertRedirect();

        $this->assertSame($brandB->id, (int) $product->refresh()->brand_id);
    }

    public function test_destroy_is_blocked_when_products_are_linked(): void
    {
        Storage::fake('public');

        $brand = Brand::create(['name' => 'Kumtel', 'slug' => 'kumtel', 'status' => 'active', 'display_order' => 50]);
        $this->product($this->category(), $brand->id);

        $this->actingAs($this->admin())
            ->delete(route('admin.brands.destroy', $brand))
            ->assertSessionHasErrors('brand');

        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
    }

    public function test_destroy_succeeds_and_removes_logo_when_no_products(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.brands.store'), [
                'name' => 'Artinox',
                'status' => 'active',
                'display_order' => 40,
                'logo' => UploadedFile::fake()->image('logo.png', 200, 100),
            ]);

        $brand = Brand::firstWhere('slug', 'artinox');
        $path = $brand->logo_path;

        $this->actingAs($this->admin())
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_media_brand_serves_logo_and_404s_when_missing(): void
    {
        Storage::fake('public');

        $brand = Brand::create(['name' => 'Luxell', 'slug' => 'luxell', 'status' => 'active', 'display_order' => 60]);

        $this->get(route('media.brand', $brand))->assertNotFound();

        $this->actingAs($this->admin())
            ->post(route('admin.brands.store'), [
                'name' => 'Replagé',
                'slug' => 'replage',
                'status' => 'active',
                'display_order' => 70,
                'logo' => UploadedFile::fake()->image('logo.png', 200, 100),
            ]);

        $withLogo = Brand::firstWhere('slug', 'replage');
        $this->get(route('media.brand', $withLogo))->assertOk();
    }

    public function test_public_product_page_shows_brand(): void
    {
        $brand = Brand::create(['name' => 'Arthur Martin', 'slug' => 'arthur-martin', 'status' => 'active', 'display_order' => 10]);
        $category = $this->category();
        $product = $this->product($category, $brand->id);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Arthur Martin');
    }

    public function test_brand_seeder_creates_six_brands_copying_deposited_logos(): void
    {
        Storage::fake('public');

        $sources = [
            public_path('images/brands/arthur martin.jpeg'),
            public_path('media/brands/zass-turbo-upac.png'),
            public_path('media/brands/kenwood.svg'),
            public_path('media/brands/artinox-upac.png'),
            public_path('media/brands/kumtel-upac.png'),
            public_path('images/brands/luxell.jpeg'),
        ];
        $before = array_map(fn ($src) => is_file($src) ? filemtime($src) : null, $sources);

        $this->seed(BrandSeeder::class);

        $this->assertSame(6, Brand::count());

        foreach (Brand::all() as $brand) {
            $this->assertNotNull($brand->logo_path, $brand->slug);
            Storage::disk('public')->assertExists($brand->logo_path);
        }

        foreach ($sources as $i => $src) {
            $this->assertFileExists($src);
            $this->assertSame($before[$i], filemtime($src), 'Le logo original ne doit pas être modifié');
        }
    }
}
