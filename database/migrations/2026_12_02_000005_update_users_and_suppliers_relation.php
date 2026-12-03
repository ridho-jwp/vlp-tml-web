<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('role_id')->constrained('suppliers')->nullOnDelete();
        });

        // Sinkronkan relasi yang sudah ada
        $suppliers = DB::table('suppliers')->whereNotNull('user_id')->get();
        foreach ($suppliers as $supplier) {
            DB::table('users')->where('id', $supplier->user_id)->update(['supplier_id' => $supplier->id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });
    }
};
