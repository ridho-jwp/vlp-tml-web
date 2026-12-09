<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_settings', function (Blueprint $table) {
            $table->id();
            $table->string('target_path')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('sj_hrc_receipt_images', function (Blueprint $table) {
            $table->string('storage_root')->nullable()->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('sj_hrc_receipt_images', function (Blueprint $table) {
            $table->dropColumn('storage_root');
        });

        Schema::dropIfExists('storage_settings');
    }
};
