<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sj_hrc_receipt_images', function (Blueprint $table): void {
            $table->string('original_path')->nullable()->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('sj_hrc_receipt_images', function (Blueprint $table): void {
            $table->dropColumn('original_path');
        });
    }
};
