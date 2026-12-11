<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            $mitraRole = DB::table('roles')->where('slug', 'mitrakerja')->first();
            $vendorRole = DB::table('roles')->where('slug', 'vendor')->first();

            if ($mitraRole !== null && $vendorRole !== null && $mitraRole->id !== $vendorRole->id) {
                throw new RuntimeException('Role vendor dan mitrakerja sama-sama ada. Satukan role sebelum menjalankan migrasi.');
            }

            if ($mitraRole !== null) {
                DB::table('roles')->where('id', $mitraRole->id)->update([
                    'slug' => 'vendor',
                    'name' => 'Vendor',
                    'role_type' => 'vendor',
                ]);
            } elseif ($vendorRole !== null) {
                DB::table('roles')->where('id', $vendorRole->id)->update([
                    'name' => 'Vendor',
                    'role_type' => 'vendor',
                ]);
            }
        }

        Schema::dropIfExists('sj_hrc_receipt_items');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('slug', 'vendor')->update([
                'slug' => 'mitrakerja',
                'name' => 'Mitra Kerja',
                'role_type' => 'mitrakerja',
            ]);
        }

        if (! Schema::hasTable('sj_hrc_receipt_items')) {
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
        }
    }
};
