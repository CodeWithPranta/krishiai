<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Support\SeoSlug;
use Illuminate\Database\Seeder;

class SquareProductSeeder extends Seeder
{
    /**
     * Company name printed on every product in the Square catalog.
     */
    private const COMPANY = 'Square';

    /**
     * Seed the Square Crop Care medicines, fertilizers and seeds.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/square-products.json');
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException('The Square product data file could not be read: '.$path);
        }

        /** @var array<int, array<string, mixed>> $products */
        $products = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        foreach ($products as $product) {
            $slugBase = (string) ($product['slug_base'] ?? $product['brand_name']);
            unset($product['slug_base']);

            $existing = Medicine::query()
                ->where('company_name', self::COMPANY)
                ->where('brand_name', $product['brand_name'])
                ->first();

            if ($existing === null) {
                $product['slug'] = SeoSlug::unique($slugBase, 'medicines', 'medicine');
            }

            Medicine::updateOrCreate(
                [
                    'company_name' => self::COMPANY,
                    'brand_name' => $product['brand_name'],
                ],
                $product,
            );
        }
    }
}
