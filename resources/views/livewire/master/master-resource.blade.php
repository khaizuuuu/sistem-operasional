<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">{{ $config['title'] }}</h1>
                <p class="small text-muted mb-0">
                    Kelola data {{ strtolower($config['singular']) }} untuk operasional perusahaan.
                </p>
            </div>

            @can('create', $config['model'])
                <button type="button" wire:click="openCreate" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah {{ $config['singular'] }}
                </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="mb-3" style="max-width: 340px;">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari {{ strtolower($config['singular']) }}..."
                    class="form-control form-control-sm"
                >
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            @foreach ($config['columns'] as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr wire:key="row-{{ $resource }}-{{ $record->getKey() }}">
                                @foreach (array_keys($config['columns']) as $column)
                                    <td>{{ $this->formatCell($record, $column) }}</td>
                                @endforeach
                                <td class="text-end text-nowrap">
                                    @can('update', $record)
                                        <button type="button" wire:click="openEdit({{ $record->getKey() }})" class="btn btn-warning btn-sm me-1">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                    @endcan

                                    @can('delete', $record)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $record->getKey() }})"
                                            wire:confirm="Hapus data ini?"
                                            class="btn btn-danger btn-sm"
                                        >
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($config['columns']) + 1 }}" class="text-center text-muted py-4">
                                    Belum ada data {{ strtolower($config['singular']) }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $records->links() }}
            </div>
        </div>
    </div>

    @if ($showFormModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            {{ $editingId ? 'Edit '.$config['singular'] : 'Tambah '.$config['singular'] }}
                        </h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            @foreach ($config['fields'] as $key => $field)
                                @php($type = $field['type'] ?? 'text')
                                <div class="mb-3">
                                    @if ($type === 'checkbox')
                                        <div class="form-check">
                                            <input
                                                id="field_{{ $key }}"
                                                type="checkbox"
                                                wire:model="form.{{ $key }}"
                                                class="form-check-input"
                                            >
                                            <label for="field_{{ $key }}" class="form-check-label small fw-semibold">
                                                {{ $field['label'] }}
                                            </label>
                                        </div>
                                    @else
                                        <label for="field_{{ $key }}" class="form-label small fw-semibold">
                                            {{ $field['label'] }}
                                        </label>

                                        @if ($type === 'select')
                                            <select
                                                id="field_{{ $key }}"
                                                wire:model="form.{{ $key }}"
                                                class="form-select @error('form.'.$key) is-invalid @enderror"
                                            >
                                                @foreach ($field['options'] as $optVal => $optLabel)
                                                    <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($type === 'textarea')
                                            <textarea
                                                id="field_{{ $key }}"
                                                wire:model="form.{{ $key }}"
                                                rows="3"
                                                class="form-control @error('form.'.$key) is-invalid @enderror"
                                            ></textarea>
                                        @else
                                            <input
                                                id="field_{{ $key }}"
                                                type="{{ $type }}"
                                                @if (isset($field['step'])) step="{{ $field['step'] }}" @endif
                                                wire:model="form.{{ $key }}"
                                                class="form-control @error('form.'.$key) is-invalid @enderror"
                                            >
                                        @endif
                                    @endif

                                    @error("form.{$key}")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <div class="modal-footer">
                            <button type="button" wire:click="closeModal" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
