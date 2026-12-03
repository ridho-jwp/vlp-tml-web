<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sj_hrc_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('document_number', 100);
            $table->date('arrival_date');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['supplier_id', 'document_number']);
        });

        Schema::create('sj_hrc_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('sj_hrc_receipts')->cascadeOnDelete();
            $table->unsignedInteger('line_number');
            $table->string('batch', 100);
            $table->string('size_a', 50);
            $table->string('size_b', 50);
            $table->string('weight', 50);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sj_hrc_receipt_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('sj_hrc_receipts')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->string('path');
            $table->string('mime_type', 50);
            $table->unsignedInteger('file_size');
            $table->timestamps();
            $table->unique(['receipt_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sj_hrc_receipt_images');
        Schema::dropIfExists('sj_hrc_receipt_items');
        Schema::dropIfExists('sj_hrc_receipts');
    }
};
