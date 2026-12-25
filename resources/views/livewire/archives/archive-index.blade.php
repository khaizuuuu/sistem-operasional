<div class="d-flex flex-column gap-3">
    @if (session('status'))
        <div class="alert alert-success py-2 mb-0 small" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h1 class="h5 fw-bold mb-1">Arsip Dokumen</h1>
                <p class="small text-muted mb-0">
                    Penyimpanan privat terenkripsi akses untuk slip gaji, invoice, dan dokumen operasional beserta versi &amp; masa retensi.
                </p>
            </div>

            @can('create', \App\Models\Document::class)
                <button type="button" wire:click="openUpload" class="btn btn-primary btn-sm">
                    <i class="bi bi-upload me-1"></i>Unggah Dokumen
                </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-sm-6">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari judul atau kategori..."
                        class="form-control form-control-sm"
                    >
                </div>
                <div class="col-sm-3">
                    <select wire:model.live="categoryFilter" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->retention_years }} thn)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <select wire:model.live="retentionFilter" class="form-select form-select-sm">
                        <option value="">Semua Status Retensi</option>
                        <option value="active">Aktif</option>
                        <option value="expiring">Segera Berakhir (&le; 90 hr)</option>
                        <option value="expired">Melewati Retensi</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Versi</th>
                            <th>Retensi</th>
                            <th>Pengunggah</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents as $doc)
                            @php($retStatus = $doc->retentionStatus())
                            <tr wire:key="doc-{{ $doc->id }}">
                                <td>
                                    <div class="fw-semibold">{{ $doc->title }}</div>
                                    @if ($doc->documentable_type && $doc->documentable_type !== \App\Models\Document::class)
                                        <div class="small text-muted">Terkait: {{ class_basename($doc->documentable_type) }} #{{ $doc->documentable_id }}</div>
                                    @endif
                                </td>
                                <td>{{ $doc->category?->name ?? '-' }}</td>
                                <td><span class="badge text-bg-light border font-monospace">v{{ $doc->version }}</span></td>
                                <td class="text-nowrap">
                                    <span class="badge {{ $retStatus === 'expired' ? 'text-bg-danger' : ($retStatus === 'expiring' ? 'text-bg-warning' : 'text-bg-success') }}">
                                        s.d. {{ $doc->retentionExpiresAt()->format('d/m/Y') }}
                                    </span>
                                </td>
                                <td class="text-muted">{{ $doc->uploader?->name ?? '-' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('archives.download', $doc) }}" target="_blank" class="btn btn-outline-primary btn-sm me-1">
                                        <i class="bi bi-download"></i> Unduh
                                    </a>

                                    @can('update', $doc)
                                        <button type="button" wire:click="openNewVersion({{ $doc->id }})" class="btn btn-outline-secondary btn-sm me-1">
                                            <i class="bi bi-plus-lg"></i> Versi
                                        </button>
                                    @endcan

                                    @can('delete', $doc)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $doc->id }})"
                                            wire:confirm="Hapus dokumen {{ $doc->title }} v{{ $doc->version }}?"
                                            class="btn btn-danger btn-sm"
                                        >
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada dokumen arsip yang dapat diakses.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $documents->links() }}</div>
        </div>
    </div>

    @if ($showUploadModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.5);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            {{ $versionBaseId ? 'Unggah Versi Baru' : 'Unggah Dokumen Baru' }}
                        </h5>
                        <button type="button" wire:click="closeModal" class="btn-close" aria-label="Tutup"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="doc_title" class="form-label small fw-semibold">Judul Dokumen</label>
                                <input id="doc_title" type="text" wire:model="title" @if ($versionBaseId) disabled @endif required class="form-control @error('title') is-invalid @enderror">
                                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label for="doc_cat" class="form-label small fw-semibold">Kategori</label>
                                <select id="doc_cat" wire:model="document_category_id" @if ($versionBaseId) disabled @endif required class="form-select @error('document_category_id') is-invalid @enderror">
                                    <option value="">Pilih Kategori</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }} (Retensi {{ $cat->retention_years }} tahun)</option>
                                    @endforeach
                                </select>
                                @error('document_category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div>
                                <label for="doc_file" class="form-label small fw-semibold">Berkas (PDF, Office, Gambar &middot; Maks 10MB)</label>
                                <input id="doc_file" type="file" wire:model="file" required class="form-control @error('file') is-invalid @enderror">
                                @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" wire:click="closeModal" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Unggah</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
