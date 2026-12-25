<?php

namespace App\Livewire\Dashboard;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Dashboard — Sistem Operasional')]
class DashboardIndex extends Component
{
    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $canViewUsers = $user->can('viewAny', User::class);
        $canViewLogs = $user->can('viewAny', ActivityLog::class);
        $canViewPayrollSummary = $user->hasRole(UserRole::SuperAdmin, UserRole::HrPayroll, UserRole::Keuangan);
        $canViewLowStock = $user->can('viewAny', Product::class);
        $canViewOverdueInvoices = $user->can('viewAny', Invoice::class);

        $latestPeriod = null;
        $payrollSummary = null;
        if ($canViewPayrollSummary) {
            $latestPeriod = PayrollPeriod::query()->orderByDesc('year')->orderByDesc('month')->first();
            if ($latestPeriod !== null) {
                $payrollSummary = Payroll::query()
                    ->where('payroll_period_id', $latestPeriod->id)
                    ->selectRaw('COUNT(*) as total_employees, COALESCE(SUM(gross), 0) as total_gross, COALESCE(SUM(pph21), 0) as total_pph21, COALESCE(SUM(net_pay), 0) as total_net_pay')
                    ->first();
            }
        }

        $myLatestSlip = null;
        if (! $canViewPayrollSummary) {
            $employeeId = Employee::query()->where('user_id', $user->id)->value('id');
            if ($employeeId !== null) {
                $myLatestSlip = Payroll::query()
                    ->with('payrollPeriod')
                    ->where('employee_id', $employeeId)
                    ->whereIn('status', ['disetujui', 'dibayar'])
                    ->latest('id')
                    ->first();
            }
        }

        $lowStockProducts = $canViewLowStock
            ? Product::query()
                ->withCurrentStock()
                ->orderBy('name')
                ->get()
                ->filter(fn (Product $p) => (int) $p->current_stock <= $p->min_stock)
                ->values()
            : collect();

        $overdueInvoices = $canViewOverdueInvoices
            ? Invoice::query()
                ->with('customer')
                ->withSum('payments', 'amount')
                ->whereIn('status', ['terkirim', 'sebagian'])
                ->whereDate('due_date', '<=', now()->toDateString())
                ->orderBy('due_date')
                ->get()
            : collect();

        $overdueTotal = $overdueInvoices->sum(fn (Invoice $inv) => max(0.0, (float) $inv->total - (float) ($inv->payments_sum_amount ?? 0)));

        $roleCounts = [];
        if ($canViewUsers) {
            $countsByRole = User::query()
                ->selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role');

            foreach (UserRole::cases() as $role) {
                $roleCounts[] = [
                    'role' => $role,
                    'total' => (int) ($countsByRole[$role->value] ?? 0),
                ];
            }
        }

        return view('livewire.dashboard.dashboard-index', [
            'user' => $user,
            'canViewUsers' => $canViewUsers,
            'canViewLogs' => $canViewLogs,
            'canViewPayrollSummary' => $canViewPayrollSummary,
            'canViewLowStock' => $canViewLowStock,
            'canViewOverdueInvoices' => $canViewOverdueInvoices,
            'latestPeriod' => $latestPeriod,
            'payrollSummary' => $payrollSummary,
            'myLatestSlip' => $myLatestSlip,
            'lowStockProducts' => $lowStockProducts->take(5),
            'lowStockCount' => $lowStockProducts->count(),
            'overdueInvoices' => $overdueInvoices->take(5),
            'overdueCount' => $overdueInvoices->count(),
            'overdueTotal' => $overdueTotal,
            'accessibleDocumentsCount' => Document::query()->visibleTo($user)->count(),
            'totalUsers' => $canViewUsers ? User::query()->count() : null,
            'totalActivityLogs' => $canViewLogs ? ActivityLog::query()->count() : null,
            'recentLogs' => $canViewLogs
                ? ActivityLog::query()->with('user')->latest()->limit(5)->get()
                : collect(),
            'roleCounts' => $roleCounts,
        ]);
    }
}
