<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Jobs\SendPayslipJob;
use App\Livewire\Payroll\PayrollIndex;
use App\Mail\PayslipMail;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\PayslipDelivery;
use App\Models\Position;
use App\Models\SalaryComponent;
use App\Models\User;
use App\Services\PayrollCalculator;
use App\Services\PayslipService;
use Database\Seeders\TaxAndBpjsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class Phase4PayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_tax_and_bpjs_seeder_seeds_official_tables_idempotently(): void
    {
        $this->seed(TaxAndBpjsSeeder::class);
        $this->seed(TaxAndBpjsSeeder::class);

        $this->assertDatabaseCount('tax_ter_rates', 125);
        $this->assertDatabaseCount('tax_brackets', 5);
        $this->assertDatabaseCount('ptkp_rates', 8);
        $this->assertDatabaseCount('bpjs_rates', 6);
    }

    public function test_payroll_calculator_matches_official_ter_bpjs_and_december_pasal17_benchmark(): void
    {
        $this->seed(TaxAndBpjsSeeder::class);

        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);

        $empK01 = Employee::create([
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1000000000000001',
            'ptkp_status' => 'TK/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        $empK03 = Employee::create([
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1000000000000003',
            'ptkp_status' => 'K/3',
            'base_salary' => '15000000.00',
            'join_date' => '2026-01-01',
        ]);

        $empK13 = Employee::create([
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1000000000000013',
            'ptkp_status' => 'TK/1',
            'base_salary' => '34800000.00',
            'join_date' => '2026-01-01',
        ]);

        $calculator = app(PayrollCalculator::class);
        $periods = [];

        for ($month = 1; $month <= 12; $month++) {
            $period = PayrollPeriod::create(['month' => $month, 'year' => 2026, 'status' => 'draft']);
            $periods[$month] = $calculator->generateForPeriod($period)->keyBy('employee_id');
        }

        // January uses JP cap 10,547,400 (105,474)
        $janK03 = $periods[1][$empK03->id];
        $this->assertSame('105474.00', $janK03->items->firstWhere('name', 'BPJS JP (Karyawan)')->amount);

        // March uses JP cap 11,086,300 (110,863) and exact TER PPh 21 + net pay
        $marK01 = $periods[3][$empK01->id];
        $this->assertSame('47043.00', $marK01->pph21);
        $this->assertSame('5712957.00', $marK01->net_pay);

        $marK03 = $periods[3][$empK03->id];
        $this->assertSame('933660.00', $marK03->pph21);
        $this->assertSame('13535477.00', $marK03->net_pay);

        $marK13 = $periods[3][$empK13->id];
        $this->assertSame('5320188.00', $marK13->pph21);
        $this->assertSame('28552949.00', $marK13->net_pay);

        // December Pasal 17 annual recalculation matches official sheet (including negative over-withholding)
        $this->assertSame('249777.00', $periods[12][$empK01->id]->pph21);
        $this->assertSame('-698460.00', $periods[12][$empK03->id]->pph21);
        $this->assertSame('-1661318.00', $periods[12][$empK13->id]->pph21);
    }

    public function test_payroll_approval_locks_period_and_archives_pdf_to_private_storage(): void
    {
        Storage::fake('private');
        $this->seed(TaxAndBpjsSeeder::class);

        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $userEmp = User::factory()->withRole(UserRole::Karyawan)->create(['name' => 'Andi Karyawan']);
        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);

        $employee = Employee::create([
            'user_id' => $userEmp->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1234567890123456',
            'ptkp_status' => 'TK/0',
            'base_salary' => '5500000.00',
            'join_date' => '2026-01-01',
        ]);

        $allowance = SalaryComponent::create(['name' => 'Tunjangan Makan', 'type' => 'earning', 'is_taxable' => true]);

        Livewire::actingAs($hr)
            ->test(PayrollIndex::class)
            ->call('openComponentModal')
            ->set('comp_employee_id', (string) $employee->id)
            ->set('comp_salary_component_id', (string) $allowance->id)
            ->set('comp_amount', '500000.00')
            ->call('saveEmployeeComponent')
            ->call('openPeriodModal')
            ->set('newMonth', 3)
            ->set('newYear', 2026)
            ->call('createPeriod')
            ->assertHasNoErrors();

        $period = PayrollPeriod::query()->where('month', 3)->where('year', 2026)->firstOrFail();

        Livewire::actingAs($hr)
            ->test(PayrollIndex::class)
            ->set('selectedPeriodId', $period->id)
            ->call('calculatePeriod', $period->id)
            ->call('approvePeriod', $period->id)
            ->assertHasNoErrors();

        $period->refresh();
        $payroll = Payroll::query()->where('payroll_period_id', $period->id)->firstOrFail();

        $this->assertSame('disetujui', $period->status);
        $this->assertSame('disetujui', $payroll->status);
        $this->assertSame('6000000.00', $payroll->gross);
        $this->assertSame('47043.00', $payroll->pph21);

        $doc = Document::query()
            ->where('documentable_type', Payroll::class)
            ->where('documentable_id', $payroll->id)
            ->firstOrFail();

        Storage::disk('private')->assertExists($doc->file_path);

        // Locked payroll cannot be mutated via policy or calculator
        $this->assertFalse($hr->can('update', $period));
        $this->assertFalse($hr->can('update', $payroll));

        $this->expectException(RuntimeException::class);
        app(PayrollCalculator::class)->generateForPeriod($period);
    }

    public function test_payslip_delivery_queue_signed_url_and_employee_isolation(): void
    {
        Storage::fake('private');
        Mail::fake();
        Queue::fake();
        $this->seed(TaxAndBpjsSeeder::class);

        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $userA = User::factory()->withRole(UserRole::Karyawan)->create(['email' => 'andi@perusahaan.test']);
        $userB = User::factory()->withRole(UserRole::Karyawan)->create(['email' => 'budi@perusahaan.test']);
        $dept = Department::create(['name' => 'Operasional']);
        $pos = Position::create(['name' => 'Staff']);

        $empA = Employee::create([
            'user_id' => $userA->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '1111111111111111',
            'ptkp_status' => 'TK/0',
            'base_salary' => '6000000.00',
            'join_date' => '2026-01-01',
        ]);

        Employee::create([
            'user_id' => $userB->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'nik' => '2222222222222222',
            'ptkp_status' => 'K/0',
            'base_salary' => '7000000.00',
            'join_date' => '2026-01-01',
        ]);

        $period = PayrollPeriod::create(['month' => 4, 'year' => 2026, 'status' => 'draft']);
        app(PayrollCalculator::class)->generateForPeriod($period);

        Livewire::actingAs($hr)
            ->test(PayrollIndex::class)
            ->set('selectedPeriodId', $period->id)
            ->call('approvePeriod', $period->id)
            ->call('markPaidPeriod', $period->id);

        $payrollA = Payroll::query()->where('payroll_period_id', $period->id)->where('employee_id', $empA->id)->firstOrFail();
        $this->assertSame('dibayar', $payrollA->status);

        // Queue send & resend
        Livewire::actingAs($hr)
            ->test(PayrollIndex::class)
            ->set('selectedPeriodId', $period->id)
            ->call('sendPayslip', $payrollA->id);

        Queue::assertPushed(SendPayslipJob::class);

        $delivery = PayslipDelivery::query()->where('payroll_id', $payrollA->id)->firstOrFail();
        $this->assertSame('queued', $delivery->status);

        // Execute queued job synchronously
        (new SendPayslipJob($payrollA->id, $delivery->id))->handle(app(PayslipService::class));

        $delivery->refresh();
        $this->assertSame('sent', $delivery->status);
        $this->assertNotNull($delivery->sent_at);
        Mail::assertSent(PayslipMail::class, fn (PayslipMail $mail) => $mail->hasTo('andi@perusahaan.test'));

        // Signed URL works for owning employee, blocks other employee, blocks expired URL
        $signedUrl = app(PayslipService::class)->signedDownloadUrl($payrollA, 1);

        $this->actingAs($userA)
            ->get($signedUrl)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($userB)
            ->get($signedUrl)
            ->assertForbidden();

        $expiredUrl = URL::temporarySignedRoute('payslips.download', now()->subMinute(), ['payroll' => $payrollA->id]);
        $this->actingAs($userA)
            ->get($expiredUrl)
            ->assertForbidden();

        // Employee UI isolation: Karyawan B sees only own row
        Livewire::actingAs($userB)
            ->test(PayrollIndex::class)
            ->assertSee($userB->name)
            ->assertDontSee($userA->name);
    }
}
