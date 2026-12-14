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
            $table->boolean('is_validated')->default(false)->after('arrival_date');
            $table->timestamp('validated_at')->nullable()->after('is_validated');
            $table->foreignId('validated_by')->nullable()->after('validated_at')->constrained('users')->nullOnDelete();
        });

        $now = now();
        DB::table('permissions')->insertOrIgnore([
            'name' => 'Validasi SJ-HRC',
            'slug' => 'validasi-sj-hrc',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $permissionId = DB::table('permissions')->where('slug', 'validasi-sj-hrc')->value('id');
        if ($permissionId && Schema::hasTable('permission_role')) {
            $adminRoleIds = DB::table('roles')->where('slug', 'admin')->pluck('id');
            foreach ($adminRoleIds as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sj_hrc_receipts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn(['is_validated', 'validated_at']);
        });
    }
};
