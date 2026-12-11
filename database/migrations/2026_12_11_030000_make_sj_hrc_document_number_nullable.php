<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sj_hrc_receipts', function (Blueprint $table): void {
            $table->string('document_number', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('sj_hrc_receipts')->whereNull('document_number')->exists()) {
            throw new RuntimeException('Nomor dokumen kosong harus diisi sebelum rollback migration.');
        }

        Schema::table('sj_hrc_receipts', function (Blueprint $table): void {
            $table->string('document_number', 100)->nullable(false)->change();
        });
    }
};
