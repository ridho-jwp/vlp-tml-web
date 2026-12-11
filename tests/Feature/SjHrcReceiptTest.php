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

    public function test_authorized_vendor_can_render_the_receipt_form_without_batch_fields(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 23:15:00', 'UTC'));
        [$user] = $this->createModuleUser('vendor', ['create' => true]);

        $this->actingAs($user)
            ->get(route('sj-hrc.create'))
            ->assertOk()
            ->assertSee('No. Dokumen / Surat Jalan (opsional)')
            ->assertSee('Tanggal & Waktu Kedatangan')
            ->assertSee('WIB')
            ->assertSee('value="04/12/2026 · 06:15"', false)
            ->assertSee('Pilih supplier pengirim surat jalan.')
            ->assertSee('Tambah foto')
            ->assertSee('Pilih sumber foto')
            ->assertSee('Buka kamera')
            ->assertSee('Pilih dari perangkat')
            ->assertSee('sj-hrc-crop-preview-dialog')
            ->assertSee('id="sj-hrc-images"', false)
            ->assertSee('id="sj-hrc-image-status"', false)
            ->assertSee('data-camera-dialog', false)
            ->assertSee('data-image-viewer', false)
            ->assertDontSee('Rincian batch')
            ->assertDontSee('data-row-input="Batch"', false);
    }

    public function test_receipt_details_convert_recorded_time_to_jakarta_timezone(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 23:15:00', 'UTC'));
        [$user, $supplier] = $this->createModuleUser('vendor', ['update' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-TIMEZONE',
            'arrival_date' => '2026-12-04',
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.edit', $receipt))
            ->assertOk()
            ->assertSee('value="04/12/2026 · 06:15"', false);

        $this->get(route('sj-hrc.show', $receipt))
            ->assertOk()
            ->assertSee('04/12/2026 · 06:15 WIB');

        $this->get(route('sj-hrc.index'))
            ->assertOk()
            ->assertSee('04/12/2026 · 06:15 WIB');
    }

    public function test_vendor_dashboard_only_monitors_receipts_created_by_the_signed_in_user(): void
    {
        [$user, $supplier] = $this->createModuleUser('vendor', ['create' => true]);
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
            'name' => 'Vendor Lain',
            'email' => uniqid('other-vendor.', true).'@example.test',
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
            ->get(route('vendor.dashboard'))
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
        [$vendor, $vendorSupplier] = $this->createModuleUser('vendor', ['create' => true]);
        $this->grantDashboardAccess($admin);

        M_SjHrcReceipt::create([
            'supplier_id' => $adminSupplier->id,
            'created_by' => $admin->id,
            'document_number' => 'SJ-ADMIN-DASHBOARD',
            'arrival_date' => '2026-12-03',
        ]);
        M_SjHrcReceipt::create([
            'supplier_id' => $vendorSupplier->id,
            'created_by' => $vendor->id,
            'document_number' => 'SJ-VENDOR-DASHBOARD',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('SJ-ADMIN-DASHBOARD')
            ->assertSee('SJ-VENDOR-DASHBOARD')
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

    public function test_report_permission_keeps_vendor_dashboard_data_limited_to_own_receipts(): void
    {
        [$vendor, $supplier] = $this->createReportUser([], 'vendor');
        $this->grantDashboardAccess($vendor);
        $ownReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $vendor->id,
            'document_number' => 'SJ-REPORT-VENDOR-OWN',
            'arrival_date' => '2026-12-03',
        ]);

        $otherUser = M_User::create([
            'name' => 'Vendor Lain',
            'email' => uniqid('other-report-vendor.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $vendor->role_id,
            'is_active' => true,
        ]);
        M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $otherUser->id,
            'document_number' => 'SJ-REPORT-VENDOR-OTHER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('SJ-REPORT-VENDOR-OWN')
            ->assertDontSee('SJ-REPORT-VENDOR-OTHER')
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

    public function test_saved_scan_images_open_in_viewers_without_batch_details(): void
    {
        [$user, $supplier] = $this->createModuleUser('vendor', ['update' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-ZOOM',
            'arrival_date' => '2026-12-03',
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
            ->assertDontSee('Rincian batch')
            ->assertDontSee('Ukuran');

        $this->get(route('sj-hrc.index'))
            ->assertOk()
            ->assertSee('data-dialog-open="sj-hrc-detail-'.$receipt->id.'"', false)
            ->assertSee('data-image-zoom', false)
            ->assertSee('data-image-viewer', false)
            ->assertDontSee('Rincian batch')
            ->assertDontSee('Ukuran');
    }

    public function test_receipt_list_search_filters_and_paginates_twenty_rows(): void
    {
        [$user, $supplier] = $this->createModuleUser('vendor', ['update' => true]);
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
        [$user] = $this->createModuleUser('vendor', ['update' => true]);

        $this->actingAs($user)
            ->get(route('sj-hrc.index', [
                'arrival_from' => '2026-12-04',
                'arrival_to' => '2026-12-03',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('arrival_to');
    }

    public function test_vendor_receipt_pages_and_reports_are_limited_to_its_own_records(): void
    {
        [$vendor, $supplier] = $this->createModuleUser('vendor', ['update' => true]);
        $reportPermission = M_Permission::firstOrCreate(
            ['slug' => self::REPORT_MODULE_SLUG],
            ['name' => 'Laporan Penerimaan SJ-HRC']
        );
        $vendor->role()->firstOrFail()->permissions()->syncWithoutDetaching([$reportPermission->id]);

        $ownReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $vendor->id,
            'document_number' => 'SJ-VENDOR-OWN',
            'arrival_date' => '2026-12-03',
        ]);
        $otherUser = M_User::create([
            'name' => 'Vendor Lain',
            'email' => uniqid('vendor-scope.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $vendor->role_id,
            'is_active' => true,
        ]);
        $otherReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $otherUser->id,
            'document_number' => 'SJ-VENDOR-OTHER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($vendor)
            ->get(route('sj-hrc.index'))
            ->assertOk()
            ->assertSee('SJ-VENDOR-OWN')
            ->assertDontSee('SJ-VENDOR-OTHER')
            ->assertViewHas('receipts', fn ($receipts) => $receipts->total() === 1);

        $this->get(route('sj-hrc.show', $otherReceipt))->assertNotFound();
        $this->get(route('sj-hrc.edit', $otherReceipt))->assertNotFound();

        $this->get(route('sj-hrc.report.index'))
            ->assertOk()
            ->assertSee('SJ-VENDOR-OWN')
            ->assertDontSee('SJ-VENDOR-OTHER');
        $this->get(route('sj-hrc.report.receipts.show', $otherReceipt))->assertNotFound();
        $this->assertNotNull($ownReceipt->fresh());
    }

    public function test_vendor_can_login_to_mobile_and_api_receipts_are_owner_scoped(): void
    {
        [$vendor, $supplier] = $this->createModuleUser('vendor', [
            'create' => true,
            'update' => true,
            'delete' => true,
        ]);
        $this->grantDashboardAccess($vendor);

        $this->postJson('/api/v1/login', [
            'email' => $vendor->email,
            'password' => 'password123',
            'device_name' => 'test-device',
        ])->assertOk()
            ->assertJsonPath('user.role', 'vendor')
            ->assertJsonPath('user.role_type', M_Role::TYPE_VENDOR);

        $ownReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $vendor->id,
            'document_number' => 'SJ-API-OWN',
            'arrival_date' => '2026-12-03',
        ]);
        $otherUser = M_User::create([
            'name' => 'Vendor API Lain',
            'email' => uniqid('vendor-api.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $vendor->role_id,
            'is_active' => true,
        ]);
        $otherReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $otherUser->id,
            'document_number' => 'SJ-API-OTHER',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($vendor, 'sanctum')
            ->getJson('/api/v1/sj-hrc')
            ->assertOk()
            ->assertJsonPath('data.0.document_number', 'SJ-API-OWN')
            ->assertJsonPath('actions.create', true)
            ->assertJsonPath('actions.update', true)
            ->assertJsonPath('actions.delete', true)
            ->assertJsonMissing(['document_number' => 'SJ-API-OTHER']);

        $this->getJson("/api/v1/sj-hrc/{$ownReceipt->id}")
            ->assertOk()
            ->assertJsonPath('receipt.document_number', 'SJ-API-OWN')
            ->assertJsonPath('actions.create', true);
        $this->getJson("/api/v1/sj-hrc/{$otherReceipt->id}")->assertNotFound();
        $this->putJson("/api/v1/sj-hrc/{$otherReceipt->id}", [
            'supplier_id' => $supplier->id,
            'document_number' => 'SJ-API-CHANGED',
        ])->assertNotFound();
        $this->deleteJson("/api/v1/sj-hrc/{$otherReceipt->id}")->assertNotFound();

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.total_receipts', 1)
            ->assertJsonMissing(['document_number' => 'SJ-API-OTHER']);
    }

    public function test_mobile_can_fetch_receipt_images_as_authenticated_binary_only_for_owned_receipts(): void
    {
        Storage::fake('local');
        [$vendor, $supplier] = $this->createModuleUser('vendor', ['create' => true]);
        $ownReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $vendor->id,
            'document_number' => 'SJ-IMAGE-OWN',
            'arrival_date' => '2026-12-03',
        ]);
        $validJpeg = UploadedFile::fake()->image('scan.jpg', 20, 20)->getContent();
        $externalRoot = Storage::disk('local')->path('external-root');
        $ownImages = [];
        foreach ([15 * 1024, 70 * 1024, 259 * 1024] as $page => $size) {
            $imageBytes = str_pad($validJpeg, $size, "\0");
            $imagePath = "sj-hrc/{$ownReceipt->id}/page-".($page + 1).'.jpg';
            $storagePath = $page === 0 ? "external-root/{$imagePath}" : $imagePath;
            Storage::disk('local')->put($storagePath, $imageBytes);
            $ownImages[] = [
                'record' => $ownReceipt->images()->create([
                    'page_number' => $page + 1,
                    'path' => $imagePath,
                    'storage_root' => $page === 0 ? $externalRoot : null,
                    'mime_type' => 'image/jpeg',
                    'file_size' => strlen($imageBytes),
                ]),
                'bytes' => $imageBytes,
            ];
        }

        $otherVendor = M_User::create([
            'name' => 'Vendor Lain',
            'email' => uniqid('image-owner.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $vendor->role_id,
            'is_active' => true,
        ]);
        $otherReceipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $otherVendor->id,
            'document_number' => 'SJ-IMAGE-OTHER',
            'arrival_date' => '2026-12-03',
        ]);
        $otherImageBytes = $ownImages[0]['bytes'];
        $otherImagePath = "sj-hrc/{$otherReceipt->id}/page-1.jpg";
        Storage::disk('local')->put($otherImagePath, $otherImageBytes);
        $otherImage = $otherReceipt->images()->create([
            'page_number' => 1,
            'path' => $otherImagePath,
            'mime_type' => 'image/jpeg',
            'file_size' => strlen($otherImageBytes),
        ]);

        $this->actingAs($vendor, 'sanctum');
        foreach ($ownImages as $image) {
            $response = $this->get("/api/v1/sj-hrc/images/{$image['record']->id}")
                ->assertOk()
                ->assertHeader('Content-Type', 'image/jpeg')
                ->assertHeader('Content-Length', (string) strlen($image['bytes']));
            $this->assertSame($image['bytes'], $response->baseResponse->getFile()->getContent());
        }

        $this->get("/api/v1/sj-hrc/images/{$otherImage->id}")
            ->assertNotFound();
    }

    public function test_mobile_receipt_api_uses_optional_document_and_server_arrival_timestamp(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-03 23:15:00', 'UTC'));
        [$vendor, $supplier] = $this->createModuleUser('vendor', ['create' => true]);

        $response = $this->actingAs($vendor, 'sanctum')
            ->post('/api/v1/sj-hrc', [
                'supplier_id' => $supplier->id,
                'document_number' => '',
                'arrival_date' => '2000-01-01',
                'items' => [['batch' => 'must-not-be-persisted']],
                'images' => [UploadedFile::fake()->image('scan.jpg', 20, 20)],
            ])
            ->assertCreated()
            ->assertJsonPath('document_number', null)
            ->assertJsonPath('arrival_date', '2026-12-04')
            ->assertJsonPath('created_at', '2026-12-03T23:15:00+00:00');

        $receipt = M_SjHrcReceipt::findOrFail($response->json('id'));
        $this->assertSame('2026-12-04', $receipt->arrival_date->format('Y-m-d'));
        $this->assertSame('2026-12-03 23:15:00', $receipt->created_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('sj_hrc_receipt_images', ['receipt_id' => $receipt->id]);
        $this->assertFalse(Schema::hasTable('sj_hrc_receipt_items'));
    }

    public function test_vendor_can_create_receipt_without_document_number_and_server_sets_arrival_time(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-03 23:15:00', 'UTC'));
        [$user, $supplier] = $this->createModuleUser('vendor', ['create' => true]);
        $this->actingAs($user);

        $this->post(route('sj-hrc.store'), [
            'supplier_id' => $supplier->id,
            'images' => [UploadedFile::fake()->image('scan.jpg', 20, 20)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $receipt = M_SjHrcReceipt::whereNull('document_number')->firstOrFail();
        $this->assertSame($supplier->id, $receipt->supplier_id);
        $this->assertSame('2026-12-04', $receipt->arrival_date->format('Y-m-d'));
        $this->assertSame('2026-12-03 23:15:00', $receipt->created_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('sj_hrc_receipt_images', ['receipt_id' => $receipt->id]);
        Storage::disk('local')->assertExists($receipt->images()->firstOrFail()->path);

        $this->post(route('sj-hrc.store'), [
            'supplier_id' => $supplier->id,
            'document_number' => '',
            'images' => [UploadedFile::fake()->image('scan-2.jpg', 20, 20)],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, M_SjHrcReceipt::whereNull('document_number')->count());
    }

    public function test_vendor_can_access_receipts_for_any_supplier_that_it_created(): void
    {
        [$user, $supplier] = $this->createModuleUser('vendor', ['update' => true]);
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
        ])->assertRedirect();

        $this->assertDatabaseHas('sj_hrc_receipts', [
            'id' => $receipt->id,
            'supplier_id' => $supplier->id,
            'document_number' => 'SJ-MOVED',
        ]);
    }

    public function test_user_without_create_action_cannot_submit_receipt(): void
    {
        [$user] = $this->createModuleUser('vendor', []);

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

    public function test_delete_archives_receipt(): void
    {
        [$user, $supplier] = $this->createModuleUser('vendor', ['delete' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-ARCHIVE',
            'arrival_date' => '2026-12-03',
        ]);
        $this->actingAs($user)
            ->delete(route('sj-hrc.destroy', $receipt))
            ->assertRedirect(route('sj-hrc.index'));

        $this->assertSoftDeleted('sj_hrc_receipts', ['id' => $receipt->id]);
    }

    public function test_update_cannot_exceed_ten_total_scan_pages(): void
    {
        [$user, $supplier] = $this->createModuleUser('vendor', ['update' => true]);
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-TEN-PAGES',
            'arrival_date' => '2026-12-03',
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
                'images' => [UploadedFile::fake()->image('page-11.jpg', 20, 20)],
            ])
            ->assertSessionHasErrors('images');
    }

    public function test_report_lists_receipts_without_batch_details(): void
    {
        [$user, $supplier] = $this->createReportUser();
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-REPORT-001',
            'arrival_date' => '2026-12-03',
        ]);

        $this->actingAs($user)
            ->get(route('sj-hrc.report.index', ['search' => 'SJ-REPORT-001']))
            ->assertOk()
            ->assertSee('SJ-REPORT-001')
            ->assertSee('Halaman scan')
            ->assertDontSee('Per Batch')
            ->assertDontSee('Rincian batch');

        $this->get(route('sj-hrc.report.receipts.show', $receipt))
            ->assertOk()
            ->assertDontSee('Rincian batch');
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

    public function test_batch_table_and_report_item_endpoints_are_removed(): void
    {
        [$user] = $this->createReportUser();

        $this->assertFalse(Schema::hasTable('sj_hrc_receipt_items'));
        $this->actingAs($user)
            ->put('/sj-hrc/report/items/1', [])
            ->assertNotFound();
    }

    public function test_report_exports_filtered_receipts_as_formatted_xlsx(): void
    {
        [$user, $supplier] = $this->createReportUser();
        $receipt = M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'document_number' => 'SJ-XLSX-001',
            'arrival_date' => '2026-12-03',
        ]);
        $response = $this->actingAs($user)
            ->get(route('sj-hrc.report.export', ['search' => 'SJ-XLSX-001']))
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
            $this->assertSame('Supplier', $sheet->getCell('D5')->getValue());
            $this->assertSame('Halaman Scan', $sheet->getCell('F5')->getValue());
            $this->assertSame(0, $sheet->getCell('F6')->getValue());
            $this->assertSame('FF486581', $sheet->getStyle('A5')->getFill()->getStartColor()->getARGB());
            $this->assertSame('A6', $sheet->getFreezePane());
            $this->assertSame('A5:F6', $sheet->getAutoFilter()->getRange());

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
        $roleType = $roleSlug === 'vendor' ? M_Role::TYPE_VENDOR : M_Role::TYPE_ADMIN;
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
        $roleType = $roleSlug === 'vendor' ? M_Role::TYPE_VENDOR : M_Role::TYPE_ADMIN;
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
