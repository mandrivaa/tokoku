<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@tokoku.test'],
            [
                'name' => 'Administrator TOKOKU',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'phone' => '081234567890',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@tokoku.test'],
            [
                'name' => 'Kasir TOKOKU',
                'password' => bcrypt('password123'),
                'role' => 'cashier',
                'phone' => '081298765432',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'pelanggan@tokoku.test'],
            [
                'name' => 'Pelanggan TOKOKU',
                'password' => bcrypt('password123'),
                'role' => 'pelanggan',
                'phone' => '081200000000',
                'is_active' => true,
            ]
        );

        $categories = [
            'Elektronik',
            'Perlengkapan Kantor',
            'Aksesoris',
        ];

        foreach ($categories as $categoryName) {
            Category::updateOrCreate(
                ['slug' => str($categoryName)->slug()->toString()],
                ['name' => $categoryName]
            );
        }

        $products = [
            ['sku' => 'ELEC-001', 'name' => 'Laptop Pro 14', 'category' => 'Elektronik', 'price' => 15990000, 'cost_price' => 12800000, 'stock' => 12],
            ['sku' => 'ELEC-002', 'name' => 'Mouse Wireless', 'category' => 'Elektronik', 'price' => 245000, 'cost_price' => 180000, 'stock' => 35],
            ['sku' => 'KANTOR-001', 'name' => 'Keyboard Mechanical', 'category' => 'Perlengkapan Kantor', 'price' => 675000, 'cost_price' => 480000, 'stock' => 18],
            ['sku' => 'AKSES-001', 'name' => 'Headset Stereo', 'category' => 'Aksesoris', 'price' => 320000, 'cost_price' => 235000, 'stock' => 22],
        ];

        foreach ($products as $product) {
            $category = Category::where('name', $product['category'])->first();

            Product::updateOrCreate(
                ['sku' => $product['sku']],
                [
                    'category_id' => $category?->id,
                    'name' => $product['name'],
                    'description' => 'Produk siap dipakai dengan kualitas standar TOKOKU.',
                    'price' => $product['price'],
                    'cost_price' => $product['cost_price'],
                    'stock' => $product['stock'],
                    'is_active' => true,
                ]
            );
        }

        $suppliers = [
            ['name' => 'PT Sinar Elektronik', 'contact_person' => 'Budi Santoso', 'phone' => '0812340001', 'email' => 'sales@sinar-elektronik.com', 'address' => 'Jakarta Pusat'],
            ['name' => 'CV Mitra Graha', 'contact_person' => 'Susi Lestari', 'phone' => '0812340002', 'email' => 'mitra@mitragraha.id', 'address' => 'Bandung'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['name' => $supplier['name']],
                $supplier
            );
        }

        $expenseCategories = [
            ['name' => 'Operasional', 'type' => 'operational'],
            ['name' => 'Marketing', 'type' => 'marketing'],
            ['name' => 'Lainnya', 'type' => 'other'],
        ];

        foreach ($expenseCategories as $category) {
            ExpenseCategory::updateOrCreate(
                ['name' => $category['name']],
                $category
            );
        }
    }
}
