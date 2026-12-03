<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'supplier_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('supplier_id');
            });
        }

        if (Schema::hasColumn('suppliers', 'user_id')) {
            Schema::table('suppliers', function (Blueprint $table): void {
                $table->dropColumn('user_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('suppliers', 'user_id')) {
            Schema::table('suppliers', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'supplier_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            });
        }
    }
};
