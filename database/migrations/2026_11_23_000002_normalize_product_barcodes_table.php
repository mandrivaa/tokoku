<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Product::where('barcode', 'like', '8900000000%')->orderBy('id')->cursor() as $product) {
            $product->update([
                'barcode' => (string) (8996001600269 + $product->id - 1),
            ]);
        }
    }

    public function down(): void
    {
        // Barcode values are intentionally retained.
    }
};
