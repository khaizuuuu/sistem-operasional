<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Archives\ArchiveIndex;
use App\Livewire\Dashboard\DashboardIndex;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Position;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use App\Services\PayslipService;
use Database\Seeders\TaxAndBpjsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Phase6ArchiveAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_upload_versioning_search_retention_and_delete(): void
    {
        Storage::fake('private');

        $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $catOps = DocumentCategory::create(['name' => 'Dokumen Operasional', 'retention_years' => 2]);

        $fileV1 = UploadedFile::fake()->create('sop-gudang.pdf', 100, 'application/pdf');

        Livewire::actingAs($gudang)
            ->test(ArchiveIndex::class)
            ->call('openUpload')
            ->set('title', 'SOP Penerimaan Barang')
            ->set('document_category_id', (string) $catOps->id)
            ->set('file', $fileV1)
            ->call('save')
            ->assertHasNoErrors();

        $docV1 = Document::query()->firstOrFail();
        $this->assertSame(1, $docV1->version);
        $this->assertSame('active', $docV1->retentionStatus());
        Storage::disk('private')->assertExists($docV1->file_path);

        // Upload new version v2
        $fileV2 = UploadedFile::fake()->create('sop-gudang-v2.pdf', 120, 'application/pdf');
        Livewire::actingAs($gudang)
            ->test(ArchiveIndex::class)
            ->call('openNewVersion', $docV1->id)
            ->set('file', $fileV2)
            ->call('save')
            ->assertHasNoErrors();

        $docV2 = Document::query()->where('version', 2)->firstOrFail();
        $this->assertSame(Document::class, $docV2->documentable_type);
        $this->assertSame($docV1->id, $docV2->documentable_id);
        Storage::disk('private')->assertExists($docV2->file_path);

        // Check expiring (<= 90 days) and expired (> 2 years old) retention boundaries
        $docV2->forceFill(['created_at' => now()->subYears(2)->addDays(30)])->save();
        $this->assertSame('expiring', $docV2->fresh()->retentionStatus());

        $docV1->forceFill(['created_at' => now()->subYears(3)])->save();
        $this->assertSame('expired', $docV1->fresh()->retentionStatus());

        Livewire::actingAs($gudang)
            ->test(ArchiveIndex::class)
            ->set('retentionFilter', 'expired')
            ->assertSee('SOP Penerimaan Barang')
            ->assertSee('v1')
            ->assertDontSee('v2');

        // Download works for authorized user
        $this->actingAs($admin)
            ->get(route('archives.download', $docV2))
            ->assertOk();

        // Deleting v2 removes its private file cleanly
        $v2Path = $docV2->file_path;
        Livewire::actingAs($gudang)
            ->test(ArchiveIndex::class)
            ->call('delete', $docV2->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('documents', ['id' => $docV2->id]);
        Storage::disk('private')->assertMissing($v2Path);
    }

    public function test_archive_access_control_isolates_payslips_and_invoices_by_role(): void
    {
        Storage::fake('private');
        $this->seed(TaxAndBpjsSeeder::class);

        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $keuangan = User::factory()->withRole(UserRole::Keuangan)->create();
        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $userA = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Pegawai Satu']);
        $userB = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Pegawai Dua']);

        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);

        $empA = Employee::create([
            'user_id' => $userA->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1111000011119999',
            'ptkp_status' => 'TK/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        Employee::create([
            'user_id' => $userB->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '2222000022229999',
            'ptkp_status' => 'TK/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        $period = PayrollPeriod::create(['month' => 5, 'year' => 2026, 'status' => 'disetujui']);
        $payrollA = Payroll::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $empA->id,
            'gross' => '6000000.00',
            'pph21' => '47043.00',
            'total_deduction' => '287043.00',
            'net_pay' => '5712957.00',
            'status' => 'disetujui',
        ]);

        $slipDoc = app(PayslipService::class)->ensureArchivePdf($payrollA, $hr);

        $customer = Customer::create(['name' => 'PT Klien Rahasia']);
        $product = Product::create(['sku' => 'ARC-01', 'name' => 'Barang Arsip', 'unit' => 'pcs', 'price' => '100000.00', 'min_stock' => 1]);
        app(InventoryService::class)->recordMovement($product->id, 'in', 10, $gudang);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->createDraft($customer->id, '2026-05-01', '2026-05-10', 0, [['product_id' => $product->id, 'qty' => 2, 'price' => '100000.00']], $keuangan);
        $invoiceService->send($invoice, $keuangan);
        $invDoc = Document::query()->where('documentable_type', $invoice->getMorphClass())->where('documentable_id', $invoice->id)->firstOrFail();

        // Pegawai Satu sees own Slip Gaji, does NOT see Invoice
        $this->actingAs($userA)->get(route('archives.download', $slipDoc))->assertOk();
        $this->actingAs($userA)->get(route('archives.download', $invDoc))->assertForbidden();

        // Pegawai Dua & Gudang & Keuangan CANNOT download Pegawai Satu's Slip Gaji
        $this->actingAs($userB)->get(route('archives.download', $slipDoc))->assertForbidden();
        $this->actingAs($gudang)->get(route('archives.download', $slipDoc))->assertForbidden();
        $this->actingAs($keuangan)->get(route('archives.download', $slipDoc))->assertForbidden();

        // Gudang & HR CANNOT download Invoice PDF; Keuangan CAN
        $this->actingAs($gudang)->get(route('archives.download', $invDoc))->assertForbidden();
        $this->actingAs($hr)->get(route('archives.download', $invDoc))->assertForbidden();
        $this->actingAs($keuangan)->get(route('archives.download', $invDoc))->assertOk();

        // Karyawan cannot upload or delete
        Livewire::actingAs($userA)
            ->test(ArchiveIndex::class)
            ->assertSee($slipDoc->title)
            ->assertDontSee($invDoc->title)
            ->call('openUpload')
            ->assertForbidden();
    }

    public function test_dashboard_displays_role_appropriate_payroll_low_stock_and_overdue_ar_summaries(): void
    {
        Storage::fake('private');

        $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $keuangan = User::factory()->withRole(UserRole::Keuangan)->create();
        $karyawan = User::factory()->withRole(UserRole::Karyawan)->create();

        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);
        $emp = Employee::create([
            'user_id' => $karyawan->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '3333000033330003',
            'ptkp_status' => 'TK/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        $period = PayrollPeriod::create(['month' => 6, 'year' => 2026, 'status' => 'dibayar']);
        Payroll::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $emp->id,
            'gross' => '6000000.00',
            'pph21' => '47043.00',
            'total_deduction' => '287043.00',
            'net_pay' => '5712957.00',
            'status' => 'dibayar',
        ]);

        $lowProd = Product::create(['sku' => 'LOW-01', 'name' => 'Tinta Kritis', 'unit' => 'pcs', 'price' => '100000.00', 'min_stock' => 10]);
        app(InventoryService::class)->recordMovement($lowProd->id, 'in', 8, $gudang);

        $customer = Customer::create(['name' => 'PT Telat Bayar']);
        $invoiceService = app(InvoiceService::class);
        $overdueInv = $invoiceService->createDraft(
            $customer->id,
            now()->subDays(20)->format('Y-m-d'),
            now()->subDays(3)->format('Y-m-d'),
            0,
            [['product_id' => $lowProd->id, 'qty' => 2, 'price' => '100000.00']],
            $keuangan,
        );
        $invoiceService->send($overdueInv, $keuangan);

        // Super Admin sees all three summaries
        Livewire::actingAs($admin)
            ->test(DashboardIndex::class)
            ->assertSee('5.712.957,00')
            ->assertSee('Tinta Kritis')
            ->assertSee($overdueInv->number)
            ->assertSee('200.000,00');

        // Gudang sees low stock only, not payroll total or overdue invoices
        Livewire::actingAs($gudang)
            ->test(DashboardIndex::class)
            ->assertSee('Tinta Kritis')
            ->assertDontSee('Ringkasan Gaji Terakhir')
            ->assertDontSee($overdueInv->number);

        // Karyawan sees own latest slip, not low stock or overdue invoices
        Livewire::actingAs($karyawan)
            ->test(DashboardIndex::class)
            ->assertSee('Slip Gaji Terakhir')
            ->assertSee('5.712.957,00')
            ->assertDontSee('Tinta Kritis')
            ->assertDontSee($overdueInv->number);
    }
}
