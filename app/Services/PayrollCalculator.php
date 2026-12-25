<?php

namespace App\Services;

use App\Models\BpjsRate;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\PtkpRate;
use App\Models\TaxBracket;
use App\Models\TaxTerRate;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollCalculator
{
    private const JOB_EXPENSE_RATE = 0.05;

    private const JOB_EXPENSE_MONTHLY_CAP = 500000.0;

    private const JOB_EXPENSE_ANNUAL_CAP = 6000000.0;

    /**
     * Generate or recalculate draft payroll records for a period inside a transaction.
     *
     * @return Collection<int, Payroll>
     */
    public function generateForPeriod(PayrollPeriod $period): Collection
    {
        if ($period->status !== 'draft') {
            throw new RuntimeException('Periode payroll sudah terkunci dan tidak dapat dihitung ulang.');
        }

        return DB::transaction(function () use ($period): Collection {
            $lockedPeriod = PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            if ($lockedPeriod->status !== 'draft') {
                throw new RuntimeException('Periode payroll sudah terkunci dan tidak dapat dihitung ulang.');
            }

            $effectiveDate = Carbon::create($lockedPeriod->year, $lockedPeriod->month, 1)->endOfMonth()->toDateString();
            $bpjsRates = $this->activeBpjsRates($effectiveDate);
            $ptkpRates = $this->activePtkpRates($effectiveDate);
            $terRates = $lockedPeriod->month < 12 ? $this->activeTerRates($effectiveDate) : collect();
            $taxBrackets = $lockedPeriod->month === 12 ? $this->activeTaxBrackets($effectiveDate) : collect();

            $employees = Employee::query()
                ->with(['salaryComponents.salaryComponent', 'user'])
                ->get();

            $payrolls = collect();

            foreach ($employees as $employee) {
                $existing = Payroll::query()
                    ->where('payroll_period_id', $lockedPeriod->id)
                    ->where('employee_id', $employee->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null && $existing->status !== 'draft') {
                    throw new RuntimeException("Payroll karyawan #{$employee->id} sudah disetujui dan terkunci.");
                }

                $computed = $this->calculateEmployee(
                    $employee,
                    $lockedPeriod,
                    $bpjsRates,
                    $ptkpRates,
                    $terRates,
                    $taxBrackets,
                );

                $payroll = Payroll::query()->updateOrCreate(
                    [
                        'payroll_period_id' => $lockedPeriod->id,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'gross' => $this->money($computed['gross']),
                        'pph21' => $this->money($computed['pph21']),
                        'total_deduction' => $this->money($computed['total_deduction']),
                        'net_pay' => $this->money($computed['net_pay']),
                        'status' => 'draft',
                    ],
                );

                $payroll->items()->delete();
                $payroll->items()->createMany($computed['items']);

                $payrolls->push($payroll->fresh(['items', 'employee.user']));
            }

            return $payrolls;
        });
    }

    /**
     * @param  Collection<string, BpjsRate>  $bpjsRates
     * @param  Collection<string, PtkpRate>  $ptkpRates
     * @param  Collection<string, Collection<int, TaxTerRate>>  $terRates
     * @param  Collection<int, TaxBracket>  $taxBrackets
     * @return array<string, mixed>
     */
    private function calculateEmployee(
        Employee $employee,
        PayrollPeriod $period,
        Collection $bpjsRates,
        Collection $ptkpRates,
        Collection $terRates,
        Collection $taxBrackets,
    ): array {
        $baseSalary = (float) $employee->base_salary;
        $gross = $baseSalary;
        $taxableCash = $baseSalary;
        $otherDeductions = 0.0;

        $items = [
            ['name' => 'Gaji Pokok', 'type' => 'earning', 'amount' => $this->money($baseSalary)],
        ];

        foreach ($employee->salaryComponents as $esc) {
            $component = $esc->salaryComponent;
            $amount = (float) $esc->amount;

            if ($component->type === 'earning') {
                $gross += $amount;
                if ($component->is_taxable) {
                    $taxableCash += $amount;
                }
                $items[] = ['name' => $component->name, 'type' => 'earning', 'amount' => $this->money($amount)];
            } else {
                $otherDeductions += $amount;
                $items[] = ['name' => $component->name, 'type' => 'deduction', 'amount' => $this->money($amount)];
            }
        }

        $bpjsCompanyTaxable = 0.0;
        $bpjsEmployeeTotal = 0.0;
        $pensionEmployeeThisMonth = 0.0;

        foreach (['Kesehatan', 'JHT', 'JP', 'JKK', 'JKM'] as $program) {
            $rate = $bpjsRates->get($program);
            if ($rate === null) {
                continue;
            }

            $wageBase = $rate->wage_cap !== null ? min($gross, (float) $rate->wage_cap) : $gross;
            $companyAmount = round($wageBase * (float) $rate->company_rate, 0);
            $employeeAmount = round($wageBase * (float) $rate->employee_rate, 0);

            if ($companyAmount > 0) {
                $items[] = [
                    'name' => "BPJS {$program} (Perusahaan)",
                    'type' => 'benefit',
                    'amount' => $this->money($companyAmount),
                ];

                if (in_array($program, ['Kesehatan', 'JKK', 'JKM'], true)) {
                    $bpjsCompanyTaxable += $companyAmount;
                }
            }

            if ($employeeAmount > 0) {
                $bpjsEmployeeTotal += $employeeAmount;
                if (in_array($program, ['JHT', 'JP'], true)) {
                    $pensionEmployeeThisMonth += $employeeAmount;
                }

                $items[] = [
                    'name' => "BPJS {$program} (Karyawan)",
                    'type' => 'deduction',
                    'amount' => $this->money($employeeAmount),
                ];
            }
        }

        $brutoPajak = $taxableCash + $bpjsCompanyTaxable;
        $items[] = [
            'name' => 'Bruto Pajak',
            'type' => 'tax_base',
            'amount' => $this->money($brutoPajak),
        ];

        $ptkp = $ptkpRates->get($employee->ptkp_status);
        if ($ptkp === null) {
            throw new RuntimeException("Tarif PTKP '{$employee->ptkp_status}' tidak ditemukan di database.");
        }

        $pph21 = $period->month < 12
            ? $this->calculateTerPph21($brutoPajak, $ptkp, $terRates)
            : $this->calculateDecemberPasal17($employee, $period, $brutoPajak, $pensionEmployeeThisMonth, $ptkp, $taxBrackets);

        $items[] = [
            'name' => $period->month < 12 ? 'PPh 21 (TER)' : 'PPh 21 (Pasal 17)',
            'type' => 'deduction',
            'amount' => $this->money($pph21),
        ];

        $totalDeduction = $pph21 + $bpjsEmployeeTotal + $otherDeductions;
        $netPay = $gross - $totalDeduction;

        return [
            'gross' => $gross,
            'pph21' => $pph21,
            'total_deduction' => $totalDeduction,
            'net_pay' => $netPay,
            'items' => $items,
        ];
    }

    /**
     * @param  Collection<string, Collection<int, TaxTerRate>>  $terRates
     */
    private function calculateTerPph21(float $brutoPajak, PtkpRate $ptkp, Collection $terRates): float
    {
        $category = $ptkp->ter_category ?? 'A';
        $brackets = $terRates->get($category, collect());

        if ($brackets->isEmpty()) {
            throw new RuntimeException("Tabel tarif PPh 21 TER kategori '{$category}' belum tersedia.");
        }

        $matchedRate = null;
        foreach ($brackets as $bracket) {
            $min = (float) $bracket->min_income;
            $max = $bracket->max_income !== null ? (float) $bracket->max_income : INF;

            $matchesLower = $min == 0.0 ? $brutoPajak >= 0.0 : $brutoPajak > $min;
            if ($matchesLower && $brutoPajak <= $max) {
                $matchedRate = (float) $bracket->rate;
                break;
            }
        }

        if ($matchedRate === null) {
            throw new RuntimeException("Tidak ada lapisan TER kategori '{$category}' untuk bruto {$brutoPajak}.");
        }

        return round($brutoPajak * $matchedRate, 0);
    }

    /**
     * @param  Collection<int, TaxBracket>  $taxBrackets
     */
    private function calculateDecemberPasal17(
        Employee $employee,
        PayrollPeriod $period,
        float $decBrutoPajak,
        float $decPensionEmployee,
        PtkpRate $ptkp,
        Collection $taxBrackets,
    ): float {
        if ($taxBrackets->isEmpty()) {
            throw new RuntimeException('Tabel lapisan tarif Pasal 17 belum tersedia.');
        }

        $priorPayrolls = Payroll::query()
            ->where('employee_id', $employee->id)
            ->whereHas('payrollPeriod', fn ($q) => $q->where('year', $period->year)->where('month', '<', 12))
            ->with('items')
            ->get();

        $priorPph21 = 0.0;
        $priorBruto = 0.0;
        $priorPension = 0.0;

        foreach ($priorPayrolls as $prior) {
            $priorPph21 += (float) $prior->pph21;

            $taxBaseItem = $prior->items->firstWhere('type', 'tax_base');
            $priorBruto += $taxBaseItem !== null ? (float) $taxBaseItem->amount : (float) $prior->gross;

            foreach ($prior->items as $item) {
                if ($item->type === 'deduction' && in_array($item->name, ['BPJS JHT (Karyawan)', 'BPJS JP (Karyawan)'], true)) {
                    $priorPension += (float) $item->amount;
                }
            }
        }

        $activeMonths = max(1, $priorPayrolls->count() + 1);
        $annualBruto = $priorBruto + $decBrutoPajak;
        $maxJobExpense = min(self::JOB_EXPENSE_ANNUAL_CAP, self::JOB_EXPENSE_MONTHLY_CAP * $activeMonths);
        $jobExpense = min(round($annualBruto * self::JOB_EXPENSE_RATE, 0), $maxJobExpense);
        $annualPension = $priorPension + $decPensionEmployee;

        $netIncome = max(0.0, $annualBruto - $jobExpense - $annualPension);
        $rawPkp = max(0.0, $netIncome - (float) $ptkp->amount);
        $pkp = floor($rawPkp / 1000.0) * 1000.0;

        $annualTax = 0.0;
        foreach ($taxBrackets as $bracket) {
            $min = (float) $bracket->min_income;
            $max = $bracket->max_income !== null ? (float) $bracket->max_income : INF;

            if ($pkp <= $min) {
                break;
            }

            $annualTax += (min($pkp, $max) - $min) * (float) $bracket->rate;
        }

        return round($annualTax, 0) - $priorPph21;
    }

    /**
     * @return Collection<string, BpjsRate>
     */
    private function activeBpjsRates(string $effectiveDate): Collection
    {
        return BpjsRate::query()
            ->whereDate('effective_from', '<=', $effectiveDate)
            ->orderByDesc('effective_from')
            ->get()
            ->groupBy('program')
            ->map(fn (Collection $group) => $group->first());
    }

    /**
     * @return Collection<string, PtkpRate>
     */
    private function activePtkpRates(string $effectiveDate): Collection
    {
        return PtkpRate::query()
            ->whereDate('effective_from', '<=', $effectiveDate)
            ->orderByDesc('effective_from')
            ->get()
            ->groupBy('status')
            ->map(fn (Collection $group) => $group->first());
    }

    /**
     * @return Collection<string, Collection<int, TaxTerRate>>
     */
    private function activeTerRates(string $effectiveDate): Collection
    {
        $rows = TaxTerRate::query()
            ->whereDate('effective_from', '<=', $effectiveDate)
            ->orderByDesc('effective_from')
            ->orderBy('min_income')
            ->get();

        return $rows->groupBy('category')->map(function (Collection $catRows): Collection {
            $latestDate = $catRows->first()?->effective_from?->format('Y-m-d');

            return $catRows->filter(fn (TaxTerRate $r) => $r->effective_from?->format('Y-m-d') === $latestDate)->values();
        });
    }

    /**
     * @return Collection<int, TaxBracket>
     */
    private function activeTaxBrackets(string $effectiveDate): Collection
    {
        $rows = TaxBracket::query()
            ->whereDate('effective_from', '<=', $effectiveDate)
            ->orderByDesc('effective_from')
            ->orderBy('min_income')
            ->get();

        $latestDate = $rows->first()?->effective_from?->format('Y-m-d');
        if ($latestDate === null) {
            return collect();
        }

        return $rows
            ->filter(fn (TaxBracket $bracket) => $bracket->effective_from?->format('Y-m-d') === $latestDate)
            ->values();
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
