<?php

use App\Support\CustomerIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('name_key')->nullable()->after('name');
            $table->string('mobile_key')->nullable()->after('mobile');
            $table->index(['created_by', 'name_key', 'mobile_key'], 'customers_identity_index');
        });

        DB::table('customers')->orderBy('id')->chunkById(500, function ($customers) {
            foreach ($customers as $customer) {
                DB::table('customers')->where('id', $customer->id)->update([
                    'name_key' => CustomerIdentity::nameKey($customer->name),
                    'mobile_key' => CustomerIdentity::mobileKey($customer->mobile),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_identity_index');
            $table->dropColumn(['name_key', 'mobile_key']);
        });
    }
};
