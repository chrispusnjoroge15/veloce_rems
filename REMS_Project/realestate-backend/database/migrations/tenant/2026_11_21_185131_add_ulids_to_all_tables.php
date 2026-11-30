<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['users', 'properties', 'units', 'leases', 'invoices', 'payments'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                // Add ULID column, unique, and after the id column
                $table->ulid('ulid')->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        $tables = ['users', 'properties', 'units', 'leases', 'invoices', 'payments'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('ulid');
            });
        }
    }
};