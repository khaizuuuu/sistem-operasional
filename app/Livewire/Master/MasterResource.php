<?php

namespace App\Livewire\Master;

use App\Models\ActivityLog;
use App\Models\BpjsRate;
use App\Models\Customer;
use App\Models\Department;
use App\Models\DocumentCategory;
use App\Models\Position;
use App\Models\Product;
use App\Models\PtkpRate;
use App\Models\SalaryComponent;
use App\Models\Supplier;
use App\Models\TaxBracket;
use App\Models\TaxTerRate;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

// ponytail: single config-driven CRUD for flat master/reference tables; extract dedicated Livewire component if a resource needs custom multi-table workflows
#[Layout('layouts::app')]
class MasterResource extends Component
{
    use WithPagination;

    public string $resource = '';

    public string $search = '';

    public bool $showFormModal = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(string $resource): void
    {
        $config = $this->resourceConfig($resource);
        $this->authorize('viewAny', $config['model']);
        $this->resource = $resource;
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $config = $this->currentConfig();
        $this->authorize('create', $config['model']);
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $config = $this->currentConfig();
        /** @var Model $record */
        $record = $config['model']::query()->findOrFail($id);
        $this->authorize('update', $record);

        $this->editingId = $record->getKey();
        $this->form = [];

        foreach ($config['fields'] as $key => $field) {
            $value = $record->getAttribute($key);

            if ($value instanceof CarbonInterface) {
                $value = $value->format('Y-m-d');
            } elseif (($field['type'] ?? 'text') === 'checkbox') {
                $value = (bool) $value;
            } elseif ($value === null) {
                $value = '';
            }

            $this->form[$key] = $value;
        }

        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function closeModal(): void
    {
        $this->showFormModal = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $config = $this->currentConfig();
        $modelClass = $config['model'];
        $existing = $this->editingId !== null ? $modelClass::query()->findOrFail($this->editingId) : null;

        if ($existing !== null) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', $modelClass);
        }

        $rules = [];
        foreach ($config['fields'] as $key => $field) {
            $fieldRules = $field['rules'];
            if (! empty($field['unique'])) {
                $fieldRules[] = Rule::unique($modelClass, $key)->ignore($this->editingId);
            }
            $rules["form.{$key}"] = $fieldRules;
        }

        $validated = $this->validate($rules)['form'] ?? [];

        foreach ($config['fields'] as $key => $field) {
            if (($field['type'] ?? 'text') === 'checkbox') {
                $validated[$key] = (bool) ($validated[$key] ?? false);
            } elseif (($validated[$key] ?? null) === '') {
                $validated[$key] = null;
            }
        }

        if ($existing !== null) {
            $existing->update($validated);
            ActivityLog::record(
                action: "master.{$this->resource}.updated",
                subject: $existing,
                properties: ['resource' => $this->resource, 'id' => $existing->getKey()],
                description: "Memperbarui data {$config['singular']} #{$existing->getKey()}.",
            );
            session()->flash('status', "{$config['singular']} berhasil diperbarui.");
        } else {
            $created = $modelClass::create($validated);
            ActivityLog::record(
                action: "master.{$this->resource}.created",
                subject: $created,
                properties: ['resource' => $this->resource, 'id' => $created->getKey()],
                description: "Menambahkan {$config['singular']} baru.",
            );
            session()->flash('status', "{$config['singular']} berhasil ditambahkan.");
        }

        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $config = $this->currentConfig();
        /** @var Model $record */
        $record = $config['model']::query()->findOrFail($id);
        $this->authorize('delete', $record);

        ActivityLog::record(
            action: "master.{$this->resource}.deleted",
            subject: $record,
            properties: ['resource' => $this->resource, 'id' => $record->getKey()],
            description: "Menghapus {$config['singular']} #{$record->getKey()}.",
        );

        $record->delete();
        session()->flash('status', "{$config['singular']} berhasil dihapus.");
    }

    protected function resetForm(): void
    {
        $config = $this->currentConfig();
        $this->editingId = null;
        $this->form = [];

        foreach ($config['fields'] as $key => $field) {
            $this->form[$key] = $field['default'] ?? '';
        }

        $this->resetValidation();
    }

    /**
     * @return array<string, mixed>
     */
    protected function currentConfig(): array
    {
        return $this->resourceConfig($this->resource);
    }

    /**
     * @return array<string, mixed>
     */
    protected function resourceConfig(string $resource): array
    {
        $definitions = self::definitions();

        if (! isset($definitions[$resource])) {
            abort(404);
        }

        return $definitions[$resource];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'departments' => [
                'title' => 'Master Departemen',
                'singular' => 'Departemen',
                'model' => Department::class,
                'order_by' => ['name', 'asc'],
                'search' => ['name'],
                'columns' => ['name' => 'Nama Departemen'],
                'fields' => [
                    'name' => ['label' => 'Nama Departemen', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'unique' => true],
                ],
            ],
            'positions' => [
                'title' => 'Master Jabatan',
                'singular' => 'Jabatan',
                'model' => Position::class,
                'order_by' => ['name', 'asc'],
                'search' => ['name'],
                'columns' => ['name' => 'Nama Jabatan'],
                'fields' => [
                    'name' => ['label' => 'Nama Jabatan', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'unique' => true],
                ],
            ],
            'salary-components' => [
                'title' => 'Master Komponen Gaji',
                'singular' => 'Komponen Gaji',
                'model' => SalaryComponent::class,
                'order_by' => ['name', 'asc'],
                'search' => ['name', 'type'],
                'columns' => ['name' => 'Nama Komponen', 'type' => 'Tipe', 'is_taxable' => 'Kena Pajak'],
                'fields' => [
                    'name' => ['label' => 'Nama Komponen', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'unique' => true],
                    'type' => ['label' => 'Tipe', 'type' => 'select', 'default' => 'earning', 'options' => ['earning' => 'Tunjangan (Earning)', 'deduction' => 'Potongan (Deduction)'], 'rules' => ['required', 'in:earning,deduction']],
                    'is_taxable' => ['label' => 'Kena PPh 21', 'type' => 'checkbox', 'default' => true, 'rules' => ['boolean']],
                ],
            ],
            'suppliers' => [
                'title' => 'Master Supplier',
                'singular' => 'Supplier',
                'model' => Supplier::class,
                'order_by' => ['name', 'asc'],
                'search' => ['name', 'phone'],
                'columns' => ['name' => 'Nama Supplier', 'phone' => 'Telepon'],
                'fields' => [
                    'name' => ['label' => 'Nama Supplier', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'phone' => ['label' => 'Telepon', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:50']],
                ],
            ],
            'products' => [
                'title' => 'Master Produk',
                'singular' => 'Produk',
                'model' => Product::class,
                'order_by' => ['name', 'asc'],
                'search' => ['sku', 'name'],
                'columns' => ['sku' => 'SKU', 'name' => 'Nama Produk', 'unit' => 'Satuan', 'price' => 'Harga', 'min_stock' => 'Stok Min.'],
                'fields' => [
                    'sku' => ['label' => 'SKU', 'type' => 'text', 'rules' => ['required', 'string', 'max:64'], 'unique' => true],
                    'name' => ['label' => 'Nama Produk', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'unit' => ['label' => 'Satuan', 'type' => 'text', 'default' => 'pcs', 'rules' => ['required', 'string', 'max:30']],
                    'price' => ['label' => 'Harga (Rp)', 'type' => 'number', 'step' => '0.01', 'default' => '0.00', 'rules' => ['required', 'numeric', 'min:0']],
                    'min_stock' => ['label' => 'Stok Minimum', 'type' => 'number', 'step' => '1', 'default' => 0, 'rules' => ['required', 'integer', 'min:0']],
                ],
            ],
            'customers' => [
                'title' => 'Master Pelanggan',
                'singular' => 'Pelanggan',
                'model' => Customer::class,
                'order_by' => ['name', 'asc'],
                'search' => ['name', 'email'],
                'columns' => ['name' => 'Nama Pelanggan', 'email' => 'Email', 'npwp' => 'NPWP (Terenkripsi)'],
                'fields' => [
                    'name' => ['label' => 'Nama Pelanggan', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'email' => ['label' => 'Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:255']],
                    'address' => ['label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                    'npwp' => ['label' => 'NPWP', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:50']],
                ],
            ],
            'document-categories' => [
                'title' => 'Master Kategori Arsip',
                'singular' => 'Kategori Arsip',
                'model' => DocumentCategory::class,
                'order_by' => ['name', 'asc'],
                'search' => ['name'],
                'columns' => ['name' => 'Nama Kategori', 'retention_years' => 'Retensi (Tahun)'],
                'fields' => [
                    'name' => ['label' => 'Nama Kategori', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'unique' => true],
                    'retention_years' => ['label' => 'Masa Retensi (Tahun)', 'type' => 'number', 'step' => '1', 'default' => 5, 'rules' => ['required', 'integer', 'min:1', 'max:100']],
                ],
            ],
            'tax-ter-rates' => [
                'title' => 'Referensi Tarif PPh 21 TER',
                'singular' => 'Tarif TER',
                'model' => TaxTerRate::class,
                'order_by' => ['category', 'asc'],
                'search' => ['category'],
                'columns' => ['category' => 'Kategori', 'min_income' => 'Bruto Di Atas', 'max_income' => 'Sampai Dengan', 'rate' => 'Tarif', 'effective_from' => 'Berlaku Mulai'],
                'fields' => [
                    'category' => ['label' => 'Kategori TER', 'type' => 'select', 'default' => 'A', 'options' => ['A' => 'Kategori A', 'B' => 'Kategori B', 'C' => 'Kategori C'], 'rules' => ['required', 'in:A,B,C']],
                    'min_income' => ['label' => 'Bruto Di Atas (Rp)', 'type' => 'number', 'step' => '0.01', 'default' => '0.00', 'rules' => ['required', 'numeric', 'min:0']],
                    'max_income' => ['label' => 'Sampai Dengan (kosong jika tak terbatas)', 'type' => 'number', 'step' => '0.01', 'rules' => ['nullable', 'numeric', 'min:0']],
                    'rate' => ['label' => 'Tarif (rasio desimal, mis. 0.0025 = 0,25%)', 'type' => 'number', 'step' => '0.0001', 'default' => '0.0000', 'rules' => ['required', 'numeric', 'min:0', 'max:1']],
                    'effective_from' => ['label' => 'Berlaku Mulai', 'type' => 'date', 'rules' => ['required', 'date']],
                ],
            ],
            'tax-brackets' => [
                'title' => 'Referensi Lapisan Tarif Pasal 17',
                'singular' => 'Lapisan Pasal 17',
                'model' => TaxBracket::class,
                'order_by' => ['min_income', 'asc'],
                'search' => ['effective_from'],
                'columns' => ['min_income' => 'PKP Di Atas', 'max_income' => 'Sampai Dengan', 'rate' => 'Tarif', 'effective_from' => 'Berlaku Mulai'],
                'fields' => [
                    'min_income' => ['label' => 'PKP Di Atas (Rp)', 'type' => 'number', 'step' => '0.01', 'default' => '0.00', 'rules' => ['required', 'numeric', 'min:0']],
                    'max_income' => ['label' => 'Sampai Dengan (kosong jika lapisan teratas)', 'type' => 'number', 'step' => '0.01', 'rules' => ['nullable', 'numeric', 'min:0']],
                    'rate' => ['label' => 'Tarif (rasio desimal, mis. 0.05 = 5%)', 'type' => 'number', 'step' => '0.0001', 'default' => '0.0500', 'rules' => ['required', 'numeric', 'min:0', 'max:1']],
                    'effective_from' => ['label' => 'Berlaku Mulai', 'type' => 'date', 'rules' => ['required', 'date']],
                ],
            ],
            'ptkp-rates' => [
                'title' => 'Referensi Tarif PTKP',
                'singular' => 'Tarif PTKP',
                'model' => PtkpRate::class,
                'order_by' => ['status', 'asc'],
                'search' => ['status'],
                'columns' => ['status' => 'Status PTKP', 'ter_category' => 'Kategori TER', 'amount' => 'Nominal Tahunan', 'effective_from' => 'Berlaku Mulai'],
                'fields' => [
                    'status' => ['label' => 'Status (mis. TK/0, K/1)', 'type' => 'text', 'rules' => ['required', 'string', 'max:10']],
                    'ter_category' => ['label' => 'Kategori TER', 'type' => 'select', 'default' => 'A', 'options' => ['A' => 'Kategori A', 'B' => 'Kategori B', 'C' => 'Kategori C'], 'rules' => ['required', 'in:A,B,C']],
                    'amount' => ['label' => 'Nominal Tahunan (Rp)', 'type' => 'number', 'step' => '0.01', 'rules' => ['required', 'numeric', 'min:0']],
                    'effective_from' => ['label' => 'Berlaku Mulai', 'type' => 'date', 'rules' => ['required', 'date']],
                ],
            ],
            'bpjs-rates' => [
                'title' => 'Referensi Tarif BPJS',
                'singular' => 'Tarif BPJS',
                'model' => BpjsRate::class,
                'order_by' => ['program', 'asc'],
                'search' => ['program'],
                'columns' => ['program' => 'Program', 'company_rate' => 'Perusahaan', 'employee_rate' => 'Karyawan', 'wage_cap' => 'Batas Upah', 'effective_from' => 'Berlaku Mulai'],
                'fields' => [
                    'program' => ['label' => 'Program (mis. Kesehatan, JHT, JP, JKK, JKM)', 'type' => 'text', 'rules' => ['required', 'string', 'max:50']],
                    'company_rate' => ['label' => 'Tarif Perusahaan (rasio, mis. 0.04 = 4%)', 'type' => 'number', 'step' => '0.0001', 'default' => '0.0000', 'rules' => ['required', 'numeric', 'min:0', 'max:1']],
                    'employee_rate' => ['label' => 'Tarif Karyawan (rasio, mis. 0.01 = 1%)', 'type' => 'number', 'step' => '0.0001', 'default' => '0.0000', 'rules' => ['required', 'numeric', 'min:0', 'max:1']],
                    'wage_cap' => ['label' => 'Batas Upah (kosong jika tidak ada)', 'type' => 'number', 'step' => '0.01', 'rules' => ['nullable', 'numeric', 'min:0']],
                    'effective_from' => ['label' => 'Berlaku Mulai', 'type' => 'date', 'rules' => ['required', 'date']],
                ],
            ],
        ];
    }

    public function formatCell(Model $row, string $column): string
    {
        $value = $row->getAttribute($column);

        if ($value === null || $value === '') {
            return '-';
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('d/m/Y');
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (in_array($column, ['price', 'min_income', 'max_income', 'amount', 'wage_cap'], true)) {
            return 'Rp '.number_format((float) $value, 2, ',', '.');
        }

        if (in_array($column, ['rate', 'company_rate', 'employee_rate'], true)) {
            return rtrim(rtrim(number_format(((float) $value) * 100, 2, ',', '.'), '0'), ',').'%';
        }

        if ($column === 'npwp') {
            $str = (string) $value;

            return strlen($str) > 6 ? substr($str, 0, 4).'••••'.substr($str, -3) : '••••';
        }

        return (string) $value;
    }

    public function render()
    {
        $config = $this->currentConfig();
        $modelClass = $config['model'];
        $this->authorize('viewAny', $modelClass);

        [$orderColumn, $orderDir] = $config['order_by'];

        $records = $modelClass::query()
            ->when($this->search !== '', function ($query) use ($config): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($subQuery) use ($config, $term): void {
                    foreach (Arr::wrap($config['search']) as $index => $col) {
                        $index === 0
                            ? $subQuery->where($col, 'like', $term)
                            : $subQuery->orWhere($col, 'like', $term);
                    }
                });
            })
            ->orderBy($orderColumn, $orderDir)
            ->paginate(10);

        return view('livewire.master.master-resource', [
            'config' => $config,
            'records' => $records,
        ])->title($config['title'].' — Sistem Operasional');
    }
}
