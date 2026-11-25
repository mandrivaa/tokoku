<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 13)->nullable()->unique()->after('sku');
        });

        if (!Schema::hasTable('products')) {
            return;
        }

        foreach (Product::whereNull('barcode')->cursor() as $product) {
            $product->update([
                'barcode' => str_pad((string) (8900000000000 + $product->id), 13, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropColumn('barcode');
        });
    }
};
