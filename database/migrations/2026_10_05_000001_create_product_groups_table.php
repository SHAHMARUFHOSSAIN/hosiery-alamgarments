<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_groups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('key', 100);
            $table->string('label', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // The unique index is what actually prevents two concurrent adds
            // from overwriting each other.
            $table->unique(['type', 'key']);
        });

        $this->seedFromConfig();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_groups');
    }

    private function seedFromConfig(): void
    {
        $now = now();
        $rows = [];
        $seen = [];

        foreach ([
            'category' => 'product.categories',
            'subcategory' => 'product.subcategories',
        ] as $type => $configKey) {
            foreach ((array) config($configKey, []) as $key => $label) {
                $unique = $type . '|' . $key;

                if (isset($seen[$unique])) {
                    continue;
                }

                $seen[$unique] = true;
                $rows[] = [
                    'type' => $type,
                    'key' => (string) $key,
                    'label' => (string) $label,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('product_groups')->insert($rows);
        }
    }
};