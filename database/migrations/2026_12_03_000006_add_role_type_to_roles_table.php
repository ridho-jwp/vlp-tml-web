<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('role_type', 30)->default('admin')->after('slug');
        });

        DB::table('roles')
            ->where('slug', 'mitrakerja')
            ->update(['role_type' => 'mitrakerja']);
        DB::table('roles')
            ->where('slug', 'superadmin')
            ->update(['role_type' => 'superadmin']);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('role_type');
        });
    }
};
