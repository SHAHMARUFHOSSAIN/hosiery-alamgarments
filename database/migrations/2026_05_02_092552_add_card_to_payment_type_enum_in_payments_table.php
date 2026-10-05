<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if ($this->isSqlite()) {
            // SQLite has no MODIFY COLUMN. Laravel rebuilds the table and its
            // CHECK constraint when a column definition changes, which is what
            // actually adds "card" to the allowed values here.
            Schema::table('payments', function (Blueprint $table) {
                $table->enum('payment_type', ['cash', 'check', 'tt', 'card', 'due'])
                    ->nullable(false)
                    ->change();
            });

            return;
        }

        DB::statement("ALTER TABLE payments MODIFY COLUMN payment_type ENUM('cash', 'check', 'tt', 'card', 'due') NOT NULL");
    }

    public function down(): void
    {
        if ($this->isSqlite()) {
            Schema::table('payments', function (Blueprint $table) {
                $table->enum('payment_type', ['cash', 'check', 'tt', 'due'])
                    ->nullable(false)
                    ->change();
            });

            return;
        }

        DB::statement("ALTER TABLE payments MODIFY COLUMN payment_type ENUM('cash', 'check', 'tt', 'due') NOT NULL");
    }

    private function isSqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }
};