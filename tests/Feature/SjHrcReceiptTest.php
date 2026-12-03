<?php

namespace Tests\Feature;

use App\Models\M_Permission;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_Supplier;
use App\Models\M_User;
use App\Models\M_UserPermissionAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SjHrcReceiptTest extends TestCase
{
    use RefreshDatabase;

    private const MODULE_SLUG = 'input-penerimaan-sj-hrc-tml';

    private const REPORT_MODULE_SLUG = 'laporan-penerimaan-sj-hrc';

    public function test_user_and_supplier_tables_have_no_account_link_columns(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'supplier_id'));
        $this->assertFalse(Schema::hasColumn('suppliers', 'user_id'));
    }

    public function test_authorized_mitra_can_render_the_receipt_form(): void
    {
        [$user] = $this->createModuleUser('mitrakerja', ['create' => true]);

        $this->actingAs($user)
            ->get(route('sj-hrc.create'))
            ->assertOk()
            ->assertSee('Rincian batch')
            ->assertSee('Tambah foto')
            ->assertSee('Pilih sumber foto')
            ->assertSee('Buka kamera')
            ->assertSee('Pilih dari perangkat')
            ->assertSee('sj-hrc-crop-preview-dialog')
            ->assertSee('id="sj-hrc-images"', false)
            ->assertSee('id="sj-hrc-image-status"', false)
            ->assertSee('data-camera-dialog', false)
            ->assertSee('data-image-viewer', false)
            ->assertSee('data-row-input="Batch"', false);
    }

    public function test_mitrakerja_dashboard_only_monitors_receipts_created_by_the_signed_in_user(): void
    {
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['create' => true]);
        $this->grantDashboardAccess($user);

        $ownReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-MITRA-OWN',
            'arrival_date' => '2026-12-03',
        ]);
        $ownReceipt->images()->create([
            'page_number' => 1,
            'path' => 'sj-hrc/own/page-1.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1,
        ]);

        $otherUser = M_User::create([
            'name' => 'Mitra Lain',
            'email' => uniqid('other-mitra.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $user->role_id,
            'is_active' => true,
        ]);
        $otherReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $otherUser->id,
            'document_number' => 'SJ-MITRA-OTHER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($user)
            ->get(route('mitrakerja.dashboard'))
            ->assertOk()
            ->assertSee('SJ-MITRA-OWN')
            ->assertDontSee('SJ-MITRA-OTHER')
            ->assertViewHas('totalReceipts', 1)
            ->assertViewHas('totalScanPages', 1)
            ->assertViewHas('recentReceipts', fn ($receipts) => $receipts->contains('id', $ownReceipt->id)
                && ! $receipts->contains('id', $otherReceipt->id));
    }

    public function test_admin_dashboard_monitors_receipts_across_users(): void
    {
        [$admin, $adminSupplier] = $this->createModuleUser('admin', ['create' => true]);
        [$mitra, $mitraSupplier] = $this->createModuleUser('mitrakerja', ['create' => true]);
        $this->grantDashboardAccess($admin);

        M_SjHrcReceipt::create([
            'supplier_id' => $adminSupplier->id,
            'created_by' => $admin->id,
            'document_number' => 'SJ-ADMIN-DASHBOARD',
            'arrival_date' => '2026-12-03',
        ]);
        M_SjHrcReceipt::create([
            'supplier_id' => $mitraSupplier->id,
            'created_by' => $mitra->id,
            'document_number' => 'SJ-MITRA-DASHBOARD',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('SJ-ADMIN-DASHBOARD')
            ->assertSee('SJ-MITRA-DASHBOARD')
            ->assertViewHas('totalReceipts', 2);
    }

    public function test_admin_dashboard_chart_switches_between_daily_and_monthly_receipt_totals(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        [$admin, $supplier] = $this->createModuleUser('admin', ['create' => true]);
        $this->grantDashboardAccess($admin);

        foreach ([
            ['SJ-CHART-TODAY-1', '2026-12-15 09:00:00'],
            ['SJ-CHART-TODAY-2', '2026-12-15 10:00:00'],
            ['SJ-CHART-YESTERDAY', '2026-12-14 10:00:00'],
            ['SJ-CHART-LAST-MONTH', '2026-11-20 10:00:00'],
            ['SJ-CHART-THIS-MONTH', '2026-12-01 10:00:00'],
            ['SJ-CHART-OLD', '2025-11-20 10:00:00'],
        ] as [$documentNumber, $createdAt]) {
            $receipt = M_SjHrcReceipt::create([
                'supplier_id' => $supplier->id,
                'created_by' => $admin->id,
                'document_number' => $documentNumber,
                'arrival_date' => substr($createdAt, 0, 10),
            ]);
            $receipt->forceFill(['created_at' => $createdAt])->save();
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Harian · 7 hari')
            ->assertSee('Bulanan · 12 bulan')
            ->assertViewHas('dailyReceiptLabels', ['09 Dec', '10 Dec', '11 Dec', '12 Dec', '13 Dec', '14 Dec', '15 Dec'])
            ->assertViewHas('dailyReceiptCounts', [0, 0, 0, 0, 0, 1, 2])
            ->assertViewHas('monthlyReceiptLabels', [
                'Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026', 'May 2026', 'Jun 2026',
                'Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026',
            ])
            ->assertViewHas('monthlyReceiptCounts', [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 4]);
    }

    public function test_report_permission_also_enables_admin_dashboard_recap(): void
    {
        [$admin, $supplier] = $this->createReportUser();
        $this->grantDashboardAccess($admin);
        $this->assertFalse($admin->hasModuleAccess(self::MODULE_SLUG));

        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'document_number' => 'SJ-REPORT-DASHBOARD',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('SJ-REPORT-DASHBOARD')
            ->assertSee('Buka laporan')
            ->assertSee(route('sj-hrc.report.index'), false)
            ->assertSee(route('sj-hrc.report.receipts.show', $receipt), false)
            ->assertViewHas('canMonitorReceipts', true)
            ->assertViewHas('totalReceipts', 1);
    }

    public function test_report_permission_keeps_mitra_dashboard_data_limited_to_own_receipts(): void
    {
        [$mitra, $supplier] = $this->createReportUser([], 'mitrakerja');
        $this->grantDashboardAccess($mitra);
        $ownReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $mitra->id,
            'document_number' => 'SJ-REPORT-MITRA-OWN',
            'arrival_date' => '2026-12-03',
        ]);

        $otherUser = M_User::create([
            'name' => 'Mitra Lain',
            'email' => uniqid('other-report-mitra.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $mitra->role_id,
            'is_active' => true,
        ]);
        M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $otherUser->id,
            'document_number' => 'SJ-REPORT-MITRA-OTHER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($mitra)
            ->get(route('mitrakerja.dashboard'))
            ->assertOk()
            ->assertSee('SJ-REPORT-MITRA-OWN')
            ->assertDontSee('SJ-REPORT-MITRA-OTHER')
            ->assertSee(route('sj-hrc.report.index'), false)
            ->assertViewHas('totalReceipts', 1)
            ->assertViewHas('dailyReceiptCounts', fn ($counts) => array_sum($counts) === 1)
            ->assertViewHas('monthlyReceiptCounts', fn ($counts) => array_sum($counts) === 1)
            ->assertViewHas('recentReceipts', fn ($receipts) => $receipts->contains('id', $ownReceipt->id));
    }

    public function test_dashboard_hides_receipt_data_when_module_access_is_disabled(): void
    {
        [$admin, $supplier] = $this->createModuleUser('admin', ['create' => true]);
        $this->grantDashboardAccess($admin);
        $modulePermission = M_Permission::where('slug', self::MODULE_SLUG)->firstOrFail();
        $admin->role()->firstOrFail()->permissions()->detach($modulePermission->id);

        M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'document_number' => 'SJ-HIDDEN-WITHOUT-ACCESS',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('SJ-HIDDEN-WITHOUT-ACCESS')
            ->assertDontSee('sj-hrc-trend-chart')
            ->assertViewHas('canMonitorReceipts', false)
            ->assertViewHas('totalReceipts', 0)
            ->assertViewHas('recentReceipts', fn ($receipts) => $receipts->isEmpty());
    }

    public function test_saved_scan_images_can_be_opened_in_the_image_viewer(): void
    {
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['update' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-ZOOM',
            'arrival_date' => '2026-12-03',
        ]);
        $receipt->items()->create([
            'line_number' => 1,
            'batch' => 'B-ZOOM',
            'size_a' => '10',
            'size_b' => '20',
            'weight' => '100',
        ]);
        $receipt->images()->create([
            'page_number' => 1,
            'path' => 'sj-hrc/1/page-1.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.edit', $receipt))
            ->assertOk()
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-image-viewer', false);

        $this->get(route('sj-hrc.show', $receipt))
            ->assertOk()
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-image-viewer', false)
            ->assertSee('Ukuran')
            ->assertDontSee('Ukuran (A × B)');

        $this->get(route('sj-hrc.index'))
            ->assertOk()
            ->assertSee('data-dialog-open="sj-hrc-detail-'.$receipt->id.'"', false)
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-image-viewer', false)
            ->assertSee('Ukuran')
            ->assertDontSee('Ukuran (A × B)');
    }

    public function test_receipt_list_search_filters_and_paginates_twenty_rows(): void
    {
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['update' => true]);
        $receipts = [];

        for ($number = 1; $number <= 21; $number++) {
            $receipts[] = M_SjHrcReceipt::create([
                'supplier_id' => $supplier->id,
                'created_by' => $user->id,
                'document_number' => sprintf('SJ-FILTER-%02d', $number),
                'arrival_date' => '2026-12-03',
            ]);
        }

        $otherSupplier = M_Supplier::create(['company_name' => 'Supplier Lain']);
        M_SjHrcReceipt::create([
            'supplier_id' => $otherSupplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-OTHER-SUPPLIER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.index', [
                'supplier_id' => $supplier->id,
                'arrival_from' => '2026-12-03',
                'arrival_to' => '2026-12-03',
            ]))
            ->assertOk()
            ->assertSee('Penerimaan SJ-HRC')
            ->assertSee('data-dialog-open="sj-hrc-detail-', false)
            ->assertSee('data-filter-toggle', false)
            ->assertSee('aria-controls="sj-hrc-filter-panel"', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('id="sj-hrc-filter-panel" data-filter-panel', false)
            ->assertViewHas('receipts', function ($results) {
                $this->assertSame(20, $results->perPage());
                $this->assertSame(21, $results->total());

                return true;
            });

        $this->get(route('sj-hrc.index', ['search' => 'PT Contoh']))
            ->assertOk()
            ->assertViewHas('receipts', fn ($results) => $results->total() === 21);

        $this->get(route('sj-hrc.index', ['search' => 'SJ-FILTER-01']))
            ->assertOk()
            ->assertViewHas('receipts', fn ($results) => $results->total() === 1);
    }

    public function test_receipt_list_rejects_an_invalid_arrival_date_range(): void
    {
        [$user] = $this->createModuleUser('mitrakerja', ['update' => true]);

        $this->actingAs($user)
            ->get(route('sj-hrc.index', [
                'arrival_from' => '2026-12-04',
                'arrival_to' => '2026-12-03',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('arrival_to');
    }

    public function test_mitra_can_create_receipt_with_items_and_private_scan(): void
    {
        Storage::fake('local');
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['create' => true]);
        $this->actingAs($user);

        $this->post(route('sj-hrc.store'), [
            'supplier_id' => $supplier->id,
            'document_number' => 'SJ-001',
            'arrival_date' => '2026-12-03',
            'items' => [
                ['batch' => 'B-1', 'size_a' => '10', 'size_b' => '20', 'weight' => '100'],
                ['batch' => 'B-2', 'size_a' => '12', 'size_b' => '24', 'weight' => '120'],
            ],
            'images' => [UploadedFile::fake()->image('scan.jpg', 20, 20)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $receipt = M_SjHrcReceipt::where('document_number', 'SJ-001')->firstOrFail();
        $this->assertSame($supplier->id, $receipt->supplier_id);
        $this->assertDatabaseHas('sj_hrc_receipt_items', [
            'receipt_id' => $receipt->id,
            'line_number' => 2,
            'batch' => 'B-2',
            'size_a' => '12',
            'size_b' => '24',
        ]);
        $this->assertDatabaseHas('sj_hrc_receipt_images', ['receipt_id' => $receipt->id]);
        Storage::disk('local')->assertExists($receipt->images()->firstOrFail()->path);
    }

    public function test_mitra_can_access_receipts_for_any_supplier(): void
    {
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['update' => true]);
        $otherSupplier = M_Supplier::create(['company_name' => 'Supplier Lain']);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $otherSupplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-OTHER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.show', $receipt))
            ->assertOk();

        $this->put(route('sj-hrc.update', $receipt), [
            'supplier_id' => $supplier->id,
            'document_number' => 'SJ-MOVED',
            'arrival_date' => '2026-12-03',
            'items' => [[
                'batch' => 'B-1',
                'size_a' => '10',
                'size_b' => '20',
                'weight' => '100',
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('sj_hrc_receipts', [
            'id' => $receipt->id,
            'supplier_id' => $supplier->id,
            'document_number' => 'SJ-MOVED',
        ]);
    }

    public function test_user_without_create_action_cannot_submit_receipt(): void
    {
        [$user] = $this->createModuleUser('mitrakerja', []);

        $this->actingAs($user)
            ->post(route('sj-hrc.store'), [])
            ->assertForbidden();
    }

    public function test_superadmin_is_excluded_even_if_module_and_actions_are_granted(): void
    {
        [$user] = $this->createModuleUser('superadmin', [
            'create' => true,
            'update' => true,
            'delete' => true,
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.index'))
            ->assertForbidden();
    }

    public function test_delete_archives_receipt_without_removing_its_rows(): void
    {
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['delete' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-ARCHIVE',
            'arrival_date' => '2026-12-03',
        ]);
        $item = $receipt->items()->create([
            'line_number' => 1,
            'batch' => 'B-1',
            'size_a' => '10',
            'size_b' => '20',
            'weight' => '100',
        ]);

        $this->actingAs($user)
            ->delete(route('sj-hrc.destroy', $receipt))
            ->assertRedirect(route('sj-hrc.index'));

        $this->assertSoftDeleted('sj_hrc_receipts', ['id' => $receipt->id]);
        $this->assertDatabaseHas('sj_hrc_receipt_items', ['id' => $item->id]);
    }

    public function test_update_cannot_exceed_ten_total_scan_pages(): void
    {
        [$user, $supplier] = $this->createModuleUser('mitrakerja', ['update' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-TEN-PAGES',
            'arrival_date' => '2026-12-03',
        ]);
        $item = $receipt->items()->create([
            'line_number' => 1,
            'batch' => 'B-1',
            'size_a' => '10',
            'size_b' => '20',
            'weight' => '100',
        ]);

        for ($page = 1; $page <= 10; $page++) {
            $receipt->images()->create([
                'page_number' => $page,
                'path' => "sj-hrc/{$receipt->id}/page-{$page}.jpg",
                'mime_type' => 'image/jpeg',
                'file_size' => 1,
            ]);
        }

        $this->actingAs($user)
            ->put(route('sj-hrc.update', $receipt), [
                'document_number' => $receipt->document_number,
                'arrival_date' => '2026-12-03',
                'items' => [[
                    'id' => $item->id,
                    'batch' => 'B-1',
                    'size_a' => '10',
                    'size_b' => '20',
                    'weight' => '100',
                ]],
                'images' => [UploadedFile::fake()->image('page-11.jpg', 20, 20)],
            ])
            ->assertSessionHasErrors('images');
    }

    public function test_report_shows_batch_and_receipt_modes_with_searchable_batch_details(): void
    {
        [$user, $supplier] = $this->createReportUser();
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-REPORT-001',
            'arrival_date' => '2026-12-03',
        ]);
        $receipt->items()->createMany([
            ['line_number' => 1, 'batch' => 'BATCH-ALPHA', 'size_a' => '10', 'size_b' => '20', 'weight' => '100'],
            ['line_number' => 2, 'batch' => 'BATCH-BETA', 'size_a' => '30', 'size_b' => '40', 'weight' => '200'],
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.report.index', ['mode' => 'batch', 'search' => 'BATCH-ALPHA']))
            ->assertOk()
            ->assertSee('Per Batch')
            ->assertSee('Per Surat Jalan')
            ->assertSee('BATCH-ALPHA')
            ->assertDontSee('BATCH-BETA');

        $this->get(route('sj-hrc.report.index', ['mode' => 'receipt', 'search' => 'BATCH-ALPHA']))
            ->assertOk()
            ->assertSee('SJ-REPORT-001')
            ->assertSee('BATCH-ALPHA')
            ->assertSee('BATCH-BETA')
            ->assertSee('Lihat surat jalan');

        $this->get(route('sj-hrc.report.receipts.show', $receipt))
            ->assertOk()
            ->assertSee('Ukuran')
            ->assertSee('10 × 20')
            ->assertDontSee('Ukuran (A × B)')
            ->assertDontSee('Ukuran A')
            ->assertDontSee('Ukuran B');
    }

    public function test_report_permission_is_required(): void
    {
        $role = M_Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user = M_User::create([
            'name' => 'Tanpa Akses Laporan',
            'email' => uniqid('no-report.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.report.index'))
            ->assertForbidden();
    }

    public function test_user_access_settings_expose_report_access_and_edit_delete_actions(): void
    {
        $superadminRole = M_Role::firstOrCreate(
            ['slug' => 'superadmin'],
            ['name' => 'Superadmin', 'role_type' => M_Role::TYPE_SUPERADMIN]
        );
        $adminRole = M_Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'role_type' => M_Role::TYPE_ADMIN]
        );
        $reportPermission = M_Permission::where('slug', self::REPORT_MODULE_SLUG)->firstOrFail();
        $adminRole->permissions()->syncWithoutDetaching([$reportPermission->id]);
        $superadmin = M_User::create([
            'name' => 'Superadmin Pengujian',
            'email' => uniqid('superadmin-report.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $superadminRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('Laporan Penerimaan SJ-HRC')
            ->assertSee('module_actions['.self::REPORT_MODULE_SLUG.'][update]', false)
            ->assertSee('module_actions['.self::REPORT_MODULE_SLUG.'][delete]', false)
            ->assertDontSee('module_actions['.self::REPORT_MODULE_SLUG.'][create]', false);
    }

    public function test_report_batch_edit_and_archive_use_report_action_permissions(): void
    {
        [$user, $supplier] = $this->createReportUser(['update' => true, 'delete' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-REPORT-EDIT',
            'arrival_date' => '2026-12-03',
        ]);
        $firstItem = $receipt->items()->create([
            'line_number' => 1,
            'batch' => 'B-EDIT',
            'size_a' => '10',
            'size_b' => '20',
            'weight' => '100',
        ]);
        $secondItem = $receipt->items()->create([
            'line_number' => 2,
            'batch' => 'B-ARCHIVE',
            'size_a' => '30',
            'size_b' => '40',
            'weight' => '200',
        ]);

        [$readOnlyUser] = $this->createReportUser();
        $this->actingAs($readOnlyUser)
            ->put(route('sj-hrc.report.items.update', $firstItem), [
                'batch' => 'B-NO-ACCESS',
                'size_a' => '10',
                'size_b' => '20',
                'weight' => '100',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('sj-hrc.report.items.update', $firstItem), [
                'batch' => 'B-UPDATED',
                'size_a' => '11',
                'size_b' => '21',
                'weight' => '110',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sj_hrc_receipt_items', [
            'id' => $firstItem->id,
            'batch' => 'B-UPDATED',
            'size_a' => '11',
        ]);

        $this->delete(route('sj-hrc.report.items.destroy', $secondItem))
            ->assertRedirect();

        $this->assertSoftDeleted('sj_hrc_receipt_items', ['id' => $secondItem->id]);
        $this->assertDatabaseHas('sj_hrc_receipt_items', ['id' => $secondItem->id]);

        $this->delete(route('sj-hrc.report.items.destroy', $firstItem))
            ->assertSessionHasErrors('batch');
        $this->assertDatabaseHas('sj_hrc_receipt_items', [
            'id' => $firstItem->id,
            'deleted_at' => null,
        ]);
    }

    public function test_report_exports_filtered_batch_rows_as_formatted_xlsx(): void
    {
        [$user, $supplier] = $this->createReportUser();
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-XLSX-001',
            'arrival_date' => '2026-12-03',
        ]);
        $receipt->items()->create([
            'line_number' => 1,
            'batch' => 'BATCH-XLSX',
            'size_a' => '12',
            'size_b' => '24',
            'weight' => '120',
        ]);

        $response = $this->actingAs($user)
            ->get(route('sj-hrc.report.export', ['mode' => 'batch', 'search' => 'BATCH-XLSX']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporaryFile = tempnam(sys_get_temp_dir(), 'sjhrc-report-');
        try {
            file_put_contents($temporaryFile, $response->streamedContent());
            $workbook = IOFactory::load($temporaryFile);
            $sheet = $workbook->getActiveSheet();

            $this->assertSame('LAPORAN PENERIMAAN SJ-HRC', $sheet->getCell('A1')->getValue());
            $this->assertSame('No. Surat Jalan', $sheet->getCell('C5')->getValue());
            $this->assertSame('SJ-XLSX-001', $sheet->getCell('C6')->getValue());
            $this->assertSame('BATCH-XLSX', $sheet->getCell('E6')->getValue());
            $this->assertSame('Ukuran', $sheet->getCell('F5')->getValue());
            $this->assertSame('12 × 24', $sheet->getCell('F6')->getValue());
            $this->assertSame('120', $sheet->getCell('G6')->getValue());
            $this->assertSame('FF486581', $sheet->getStyle('A5')->getFill()->getStartColor()->getARGB());
            $this->assertSame('A6', $sheet->getFreezePane());
            $this->assertSame('A5:H6', $sheet->getAutoFilter()->getRange());

            $workbook->disconnectWorksheets();
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_report_can_preview_scans_and_download_them_as_a_named_pdf(): void
    {
        [$user, $supplier] = $this->createReportUser();
        Storage::fake('local');
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-PDF-001',
            'arrival_date' => '2026-12-03',
        ]);
        $scan = UploadedFile::fake()->image('page-1.webp', 40, 60);
        $path = "sj-hrc/{$receipt->id}/page-1.webp";
        Storage::disk('local')->put($path, $scan->getContent());
        $image = $receipt->images()->create([
            'page_number' => 1,
            'path' => $path,
            'mime_type' => 'image/webp',
            'file_size' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.report.receipts.show', $receipt))
            ->assertOk()
            ->assertSee(route('sj-hrc.report.images.show', [$receipt, $image]), false)
            ->assertSee(route('sj-hrc.report.receipts.pdf', $receipt), false);

        $this->get(route('sj-hrc.report.images.show', [$receipt, $image]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $otherReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-PDF-OTHER',
            'arrival_date' => '2026-12-03',
        ]);
        $this->get(route('sj-hrc.report.images.show', [$otherReceipt, $image]))
            ->assertNotFound();

        $response = $this->get(route('sj-hrc.report.receipts.pdf', $receipt))->assertOk();

        $this->assertStringContainsString('SJ-HRC_SJ-PDF-001.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
    }

    private function grantDashboardAccess(M_User $user): void
    {
        $dashboard = M_Permission::firstOrCreate(
            ['slug' => 'dashboard'],
            ['name' => 'Dashboard']
        );
        $user->role()->firstOrFail()->permissions()->syncWithoutDetaching([$dashboard->id]);
    }

    private function createModuleUser(string $roleSlug, array $actions): array
    {
        $roleType = $roleSlug === 'mitrakerja' ? M_Role::TYPE_MITRAKERJA : M_Role::TYPE_ADMIN;
        $role = M_Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => str($roleSlug)->headline()->toString(), 'role_type' => $roleType]
        );
        $permission = M_Permission::firstOrCreate(
            ['slug' => self::MODULE_SLUG],
            ['name' => 'Input Penerimaan SJ-HRC TML']
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        $supplier = M_Supplier::create(['company_name' => 'PT Contoh']);
        $user = M_User::create([
            'name' => 'Pengguna Modul',
            'email' => uniqid('module.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        M_UserPermissionAction::create([
            'user_id' => $user->id,
            'permission_id' => $permission->id,
            'can_create' => $actions['create'] ?? false,
            'can_update' => $actions['update'] ?? false,
            'can_delete' => $actions['delete'] ?? false,
        ]);

        return [$user, $supplier];
    }

    private function createReportUser(array $actions = [], string $roleSlug = 'admin'): array
    {
        $roleType = $roleSlug === 'mitrakerja' ? M_Role::TYPE_MITRAKERJA : M_Role::TYPE_ADMIN;
        $role = M_Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => str($roleSlug)->headline()->toString(), 'role_type' => $roleType]
        );
        $permission = M_Permission::firstOrCreate(
            ['slug' => self::REPORT_MODULE_SLUG],
            ['name' => 'Laporan Penerimaan SJ-HRC']
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        $supplier = M_Supplier::create(['company_name' => 'Supplier Laporan']);
        $user = M_User::create([
            'name' => 'Pengguna Laporan',
            'email' => uniqid('report.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        M_UserPermissionAction::create([
            'user_id' => $user->id,
            'permission_id' => $permission->id,
            'can_create' => false,
            'can_update' => $actions['update'] ?? false,
            'can_delete' => $actions['delete'] ?? false,
        ]);

        return [$user, $supplier];
    }
}
