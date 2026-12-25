<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Master\MasterResource;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\BpjsRate;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Employee;
use App\Models\EmployeeSalaryComponent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Payment;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PayslipDelivery;
use App\Models\Position;
use App\Models\Product;
use App\Models\PtkpRate;
use App\Models\SalaryComponent;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\TaxBracket;
use App\Models\TaxTerRate;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2SchemaAndMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_twenty_seven_prd_tables_exist(): void
    {
        $tables = [
            'users', 'departments', 'positions', 'employees', 'attendances',
            'leave_requests', 'overtimes', 'salary_components', 'employee_salary_components',
            'payroll_periods', 'payrolls', 'payroll_items', 'payslip_deliveries',
            'suppliers', 'products', 'stock_movements', 'customers', 'invoices',
            'invoice_items', 'payments', 'document_categories', 'documents',
            'tax_ter_rates', 'tax_brackets', 'ptkp_rates', 'bpjs_rates', 'activity_logs',
        ];

        $this->assertCount(27, $tables);

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} belum ada.");
        }
    }

    public function test_all_twenty_seven_models_have_registered_policies(): void
    {
        $models = [
            User::class, ActivityLog::class, Department::class, Position::class,
            Employee::class, Attendance::class, LeaveRequest::class, Overtime::class,
            SalaryComponent::class, EmployeeSalaryComponent::class, PayrollPeriod::class,
            Payroll::class, PayrollItem::class, PayslipDelivery::class, TaxTerRate::class,
            TaxBracket::class, PtkpRate::class, BpjsRate::class, Supplier::class,
            Product::class, StockMovement::class, Customer::class, Invoice::class,
            InvoiceItem::class, Payment::class, DocumentCategory::class, Document::class,
        ];

        foreach ($models as $modelClass) {
            $this->assertNotNull(Gate::getPolicyFor($modelClass), "Policy untuk {$modelClass} tidak ditemukan.");
        }
    }

    public function test_sensitive_employee_and_customer_fields_are_encrypted_at_rest(): void
    {
        $dept = Department::create(['name' => 'IT']);
        $pos = Position::create(['name' => 'Developer']);

        $employee = Employee::create([
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '3174012345678901',
            'npwp' => '091234567890000',
            'ptkp_status' => 'TK/0',
            'bank_account' => '1234567890',
            'base_salary' => '8500000.00',
            'join_date' => '2026-01-01',
        ]);

        $rawEmployee = DB::table('employees')->where('id', $employee->id)->first();
        $this->assertNotSame('3174012345678901', $rawEmployee->nik);
        $this->assertNotSame('091234567890000', $rawEmployee->npwp);
        $this->assertNotSame('1234567890', $rawEmployee->bank_account);

        $freshEmployee = $employee->fresh();
        $this->assertSame('3174012345678901', $freshEmployee->nik);
        $this->assertSame('091234567890000', $freshEmployee->npwp);
        $this->assertSame('1234567890', $freshEmployee->bank_account);

        $customer = Customer::create([
            'name' => 'PT Klien Rahasia',
            'npwp' => '887766554433221',
        ]);

        $rawCustomer = DB::table('customers')->where('id', $customer->id)->first();
        $this->assertNotSame('887766554433221', $rawCustomer->npwp);
        $this->assertSame('887766554433221', $customer->fresh()->npwp);
    }

    public function test_employee_and_payroll_policies_enforce_isolation_and_locking(): void
    {
        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);

        $userA = User::factory()->withRole(UserRole::Karyawan)->create();
        $userB = User::factory()->withRole(UserRole::Karyawan)->create();
        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();

        $empA = Employee::create([
            'user_id' => $userA->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1111222233334444',
            'ptkp_status' => 'TK/0',
            'base_salary' => '5000000.00',
            'join_date' => '2026-01-01',
        ]);

        $empB = Employee::create([
            'user_id' => $userB->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '5555666677778888',
            'ptkp_status' => 'K/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        $this->assertTrue($userA->can('view', $empA));
        $this->assertFalse($userA->can('view', $empB));
        $this->assertTrue($hr->can('view', $empB));

        $period = PayrollPeriod::create(['month' => 1, 'year' => 2026, 'status' => 'draft']);
        $approvedPeriod = PayrollPeriod::create(['month' => 2, 'year' => 2026, 'status' => 'disetujui']);

        $draftPayroll = Payroll::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $empA->id,
            'gross' => '5000000.00',
            'pph21' => '0.00',
            'total_deduction' => '0.00',
            'net_pay' => '5000000.00',
            'status' => 'draft',
        ]);

        $approvedPayroll = Payroll::create([
            'payroll_period_id' => $approvedPeriod->id,
            'employee_id' => $empA->id,
            'gross' => '5000000.00',
            'pph21' => '0.00',
            'total_deduction' => '0.00',
            'net_pay' => '5000000.00',
            'status' => 'disetujui',
        ]);

        $this->assertTrue($hr->can('update', $draftPayroll));
        $this->assertFalse($hr->can('update', $approvedPayroll));
        $this->assertFalse($hr->can('delete', $approvedPayroll));
        $this->assertFalse($hr->can('update', $approvedPeriod));
        $this->assertTrue($userA->can('view', $approvedPayroll));
        $this->assertFalse($userB->can('view', $approvedPayroll));
    }

    public function test_master_data_seeder_runs_idempotently(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertDatabaseCount('departments', 4);
        $this->assertDatabaseCount('positions', 4);
        $this->assertDatabaseCount('salary_components', 3);
        $this->assertDatabaseCount('document_categories', 4);
        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseCount('suppliers', 2);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_master_resource_crud_respects_policies_and_logs_activity(): void
    {
        $gudang = User::factory()->withRole(UserRole::Gudang)->create();
        $keuangan = User::factory()->withRole(UserRole::Keuangan)->create();
        $karyawan = User::factory()->withRole(UserRole::Karyawan)->create();

        $this->actingAs($gudang)
            ->get(route('master.index', 'products'))
            ->assertOk()
            ->assertSee('Master Produk');

        Livewire::actingAs($gudang)
            ->test(MasterResource::class, ['resource' => 'products'])
            ->call('openCreate')
            ->set('form.sku', 'SKU-TEST-1')
            ->set('form.name', 'Lakban Bening')
            ->set('form.unit', 'roll')
            ->set('form.price', '15000.50')
            ->set('form.min_stock', 10)
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('sku', 'SKU-TEST-1')->firstOrFail();
        $this->assertSame('15000.50', $product->price);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $gudang->id,
            'action' => 'master.products.created',
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);

        // Keuangan can view products but cannot create/edit/delete
        $this->actingAs($keuangan)
            ->get(route('master.index', 'products'))
            ->assertOk();

        Livewire::actingAs($keuangan)
            ->test(MasterResource::class, ['resource' => 'products'])
            ->call('openCreate')
            ->assertForbidden();

        // Karyawan cannot access products
        $this->actingAs($karyawan)
            ->get(route('master.index', 'products'))
            ->assertForbidden();

        // Unknown resource returns 404
        $this->actingAs($gudang)
            ->get(route('master.index', 'unknown-table'))
            ->assertNotFound();
    }
}
