@php
    use App\Enums\UserRole;
    use App\Models\ActivityLog;
    use App\Models\BpjsRate;
    use App\Models\Customer;
    use App\Models\Department;
    use App\Models\DocumentCategory;
    use App\Models\Invoice;
    use App\Models\Position;
    use App\Models\Product;
    use App\Models\PtkpRate;
    use App\Models\SalaryComponent;
    use App\Models\StockMovement;
    use App\Models\Supplier;
    use App\Models\TaxBracket;
    use App\Models\TaxTerRate;
    use App\Models\User;

    $authUser = auth()->user();

    $buildMasterItems = fn (array $defs) => collect($defs)
        ->filter(fn (array $item) => $authUser?->can('viewAny', $item['model']))
        ->map(fn (array $item) => [
            'label' => $item['label'],
            'href' => route('master.index', $item['resource']),
            'active' => request()->is('master/'.$item['resource']),
        ])->values()->all();

    $masterItems = $buildMasterItems([
        ['resource' => 'departments', 'label' => 'Departemen', 'model' => Department::class],
        ['resource' => 'positions', 'label' => 'Jabatan', 'model' => Position::class],
        ['resource' => 'salary-components', 'label' => 'Komponen Gaji', 'model' => SalaryComponent::class],
        ['resource' => 'suppliers', 'label' => 'Supplier', 'model' => Supplier::class],
        ['resource' => 'products', 'label' => 'Produk', 'model' => Product::class],
        ['resource' => 'customers', 'label' => 'Pelanggan', 'model' => Customer::class],
        ['resource' => 'document-categories', 'label' => 'Kategori Arsip', 'model' => DocumentCategory::class],
    ]);

    $referenceItems = $buildMasterItems([
        ['resource' => 'tax-ter-rates', 'label' => 'Tarif PPh 21 TER', 'model' => TaxTerRate::class],
        ['resource' => 'tax-brackets', 'label' => 'Lapisan Pasal 17', 'model' => TaxBracket::class],
        ['resource' => 'ptkp-rates', 'label' => 'Tarif PTKP', 'model' => PtkpRate::class],
        ['resource' => 'bpjs-rates', 'label' => 'Tarif BPJS', 'model' => BpjsRate::class],
    ]);

    $sidebarGroups = collect([
        [
            'label' => 'HRIS',
            'icon' => 'bi-people',
            'items' => [
                ['label' => $authUser?->canManageHris() ? 'Karyawan' : 'Profil Kepegawaian', 'href' => route('hris.employees.index'), 'active' => request()->routeIs('hris.employees.*')],
                ['label' => 'Absensi', 'href' => route('hris.attendances.index'), 'active' => request()->routeIs('hris.attendances.*')],
                ['label' => 'Cuti', 'href' => route('hris.leave-requests.index'), 'active' => request()->routeIs('hris.leave-requests.*')],
                ['label' => 'Lembur', 'href' => route('hris.overtimes.index'), 'active' => request()->routeIs('hris.overtimes.*')],
            ],
        ],
        [
            'label' => 'Payroll',
            'icon' => 'bi-cash-stack',
            'items' => [
                [
                    'label' => $authUser?->hasRole(UserRole::SuperAdmin, UserRole::HrPayroll, UserRole::Keuangan) ? 'Payroll & Slip Gaji' : 'Slip Gaji Saya',
                    'href' => route('payroll.index'),
                    'active' => request()->routeIs('payroll.*'),
                ],
            ],
        ],
        [
            'label' => 'Operasional',
            'icon' => 'bi-boxes',
            'items' => array_values(array_filter([
                $authUser?->can('viewAny', StockMovement::class) ? ['label' => 'Stok Produk', 'href' => route('inventory.stocks.index'), 'active' => request()->routeIs('inventory.*')] : null,
                $authUser?->can('viewAny', Invoice::class) ? ['label' => 'Invoice & Piutang', 'href' => route('invoices.index'), 'active' => request()->routeIs('invoices.*')] : null,
            ])),
        ],
        [
            'label' => 'Arsip',
            'icon' => 'bi-folder2-open',
            'items' => [
                ['label' => 'Arsip Dokumen', 'href' => route('archives.index'), 'active' => request()->routeIs('archives.*')],
            ],
        ],
        [
            'label' => 'Master Data',
            'icon' => 'bi-database',
            'items' => $masterItems,
        ],
        [
            'label' => 'Referensi Tarif',
            'icon' => 'bi-percent',
            'items' => $referenceItems,
        ],
        [
            'label' => 'Sistem',
            'icon' => 'bi-gear',
            'items' => array_values(array_filter([
                $authUser?->can('viewAny', User::class) ? ['label' => 'Manajemen Pengguna', 'href' => route('users.index'), 'active' => request()->routeIs('users.*')] : null,
                $authUser?->can('viewAny', ActivityLog::class) ? ['label' => 'Activity Log', 'href' => route('activity-logs.index'), 'active' => request()->routeIs('activity-logs.*')] : null,
                ['label' => 'Profil Saya', 'href' => route('profile.edit'), 'active' => request()->routeIs('profile.*')],
            ])),
        ],
    ])->filter(fn (array $group) => $group['items'] !== [])
        ->map(fn (array $group) => [
            'label' => $group['label'],
            'icon' => $group['icon'],
            'items' => $group['items'],
            'active' => collect($group['items'])->contains('active', true),
        ])->values()->all();
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Sistem Operasional') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-light min-vh-100 d-flex flex-column">
    <nav class="navbar navbar-dark bg-primary shadow-sm sticky-top">
        <div class="container-fluid px-3 px-md-4">
            <div class="d-flex align-items-center gap-2">
                <button
                    type="button"
                    id="sidebarToggle"
                    class="btn btn-outline-light btn-sm border-0"
                    aria-controls="sidebarNav"
                    aria-expanded="true"
                    aria-label="Toggle sidebar"
                >
                    <i class="bi bi-list fs-5"></i>
                </button>
                <a class="navbar-brand fw-bold mb-0" href="{{ route('dashboard') }}">
                    <i class="bi bi-box-seam me-2"></i>{{ config('app.name', 'Sistem Operasional') }}
                </a>
            </div>

            <div class="d-none d-md-flex align-items-center ms-auto gap-3 text-white">
                <span class="small opacity-75 d-none d-lg-inline">{{ $title ?? 'Dashboard' }}</span>

                @if ($authUser)
                    <span class="vr bg-white opacity-25 d-none d-lg-inline"></span>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-circle"></i>
                        <span class="small fw-semibold">{{ $authUser->name }}</span>
                        <span class="badge rounded-pill border border-light-subtle {{ $authUser->role?->badgeClasses() ?? 'text-bg-secondary' }}">
                            {{ $authUser->roleLabel() }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Keluar
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </nav>

    <div id="appShell" class="app-shell d-flex flex-grow-1">
        <aside id="sidebarNav" class="app-sidebar bg-white border-end shadow-sm">
            <div class="p-3">
                <div class="d-flex d-md-none align-items-center justify-content-between border-bottom pb-2 mb-3">
                    <span class="fw-bold text-primary small">
                        <i class="bi bi-box-seam me-1"></i>{{ config('app.name', 'Sistem Operasional') }}
                    </span>
                    <button type="button" id="sidebarClose" class="btn-close" aria-label="Tutup sidebar"></button>
                </div>

                @if ($authUser)
                    <div class="d-flex d-md-none align-items-center justify-content-between border-bottom pb-3 mb-3">
                        <div>
                            <div class="fw-semibold small">{{ $authUser->name }}</div>
                            <span class="badge rounded-pill {{ $authUser->role?->badgeClasses() ?? 'text-bg-secondary' }}">
                                {{ $authUser->roleLabel() }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="mb-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Keluar</button>
                        </form>
                    </div>
                @endif

                <nav class="nav nav-pills flex-column gap-1">
                    <a
                        href="{{ route('dashboard') }}"
                        class="nav-link d-flex align-items-center gap-2 {{ request()->routeIs('dashboard') ? 'active fw-semibold' : 'text-dark' }}"
                    >
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>

                    @foreach ($sidebarGroups as $group)
                        <details class="sidebar-group"{{ $group['active'] ? ' open' : '' }}>
                            <summary class="d-flex align-items-center justify-content-between rounded-2 px-3 py-2 small fw-semibold {{ $group['active'] ? 'bg-primary-subtle text-primary' : 'text-secondary' }}">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi {{ $group['icon'] }}"></i>
                                    <span>{{ $group['label'] }}</span>
                                </span>
                                <i class="bi bi-chevron-right sidebar-chevron small"></i>
                            </summary>
                            <div class="nav nav-pills flex-column gap-1 border-start ms-3 ps-2 mt-1">
                                @foreach ($group['items'] as $item)
                                    <a
                                        href="{{ $item['href'] }}"
                                        class="nav-link py-1 px-2 small {{ $item['active'] ? 'active fw-semibold' : 'text-body-secondary' }}"
                                    >
                                        {{ $item['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </nav>
            </div>
        </aside>

        <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

        <main class="flex-grow-1 min-w-0 p-3 p-md-4">
            {{ $slot }}
        </main>
    </div>
    <script>
        if (window.innerWidth >= 768 && localStorage.getItem('sidebar_collapsed') === '1') {
            document.getElementById('appShell')?.classList.add('sidebar-collapsed');
            document.getElementById('sidebarToggle')?.setAttribute('aria-expanded', 'false');
        }
    </script>

    @livewireScripts
</body>
</html>
