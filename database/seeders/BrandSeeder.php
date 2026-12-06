<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['name' => 'Arthur Martin', 'slug' => 'arthur-martin', 'logo' => 'images/brands/arthur martin.jpeg', 'display_order' => 10],
            ['name' => 'Zass Turbo', 'slug' => 'zass-turbo', 'logo' => 'media/brands/zass-turbo-upac.png', 'display_order' => 20],
            ['name' => 'Kenwood', 'slug' => 'kenwood', 'logo' => 'media/brands/kenwood.svg', 'display_order' => 30],
            ['name' => 'Artinox', 'slug' => 'artinox', 'logo' => 'media/brands/artinox-upac.png', 'display_order' => 40],
            ['name' => 'Kumtel', 'slug' => 'kumtel', 'logo' => 'media/brands/kumtel-upac.png', 'display_order' => 50],
            ['name' => 'Luxell', 'slug' => 'luxell', 'logo' => 'images/brands/luxell.jpeg', 'display_order' => 60],
        ];

        foreach ($brands as $item) {
            $brand = Brand::updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'status' => 'active', 'display_order' => $item['display_order']]
            );

            if (filled($brand->logo_path) && Storage::disk('public')->exists($brand->logo_path)) {
                continue;
            }

            $source = public_path($item['logo']);

            if (! is_file($source)) {
                continue;
            }

            $destination = 'brands/seeded/' . $item['slug'] . '.' . pathinfo($item['logo'], PATHINFO_EXTENSION);
            Storage::disk('public')->put($destination, file_get_contents($source));
            $brand->forceFill(['logo_path' => $destination])->save();
        }
    }
}
