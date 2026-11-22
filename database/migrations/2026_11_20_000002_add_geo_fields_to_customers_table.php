<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('geo_division_id')->nullable()->after('location')->constrained('geo_divisions')->nullOnDelete();
            $table->foreignId('geo_district_id')->nullable()->after('geo_division_id')->constrained('geo_districts')->nullOnDelete();
            $table->foreignId('geo_upazila_id')->nullable()->after('geo_district_id')->constrained('geo_upazilas')->nullOnDelete();
            $table->string('address')->nullable()->after('geo_upazila_id');
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['geo_division_id']);
            $table->dropForeign(['geo_district_id']);
            $table->dropForeign(['geo_upazila_id']);
            $table->dropColumn([
                'geo_division_id',
                'geo_district_id',
                'geo_upazila_id',
                'address',
                'latitude',
                'longitude',
            ]);
        });
    }
};
