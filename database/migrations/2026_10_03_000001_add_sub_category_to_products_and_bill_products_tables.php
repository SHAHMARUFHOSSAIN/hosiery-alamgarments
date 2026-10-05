<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "boys" and "girls" used to be top level categories. They are now the
     * sub category dimension, so move them across and fall back to the
     * catch-all category for the rows that had no product type of their own.
     */
    private const LEGACY_SUB_CATEGORIES = ['boys', 'girls'];

    private const FALLBACK_CATEGORY = 'garments';

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sub_category')->nullable()->after('category');
        });

        Schema::table('bill_products', function (Blueprint $table) {
            $table->string('sub_category')->nullable()->after('category');
        });

        Schema::table('bill_products', function (Blueprint $table) {
            $table->string('product_name')->nullable()->change();
        });

        foreach (['products', 'bill_products'] as $table) {
            DB::table($table)
                ->whereIn('category', self::LEGACY_SUB_CATEGORIES)
                ->update([
                    'sub_category' => DB::raw('category'),
                    'category' => self::FALLBACK_CATEGORY,
                ]);
        }
    }

    public function down(): void
    {
        foreach (['products', 'bill_products'] as $table) {
            DB::table($table)
                ->where('sub_category', 'boys')
                ->orWhere('sub_category', 'girls')
                ->update(['category' => DB::raw('sub_category')]);
        }

        Schema::table('bill_products', function (Blueprint $table) {
            $table->dropColumn('sub_category');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sub_category');
        });
    }
};