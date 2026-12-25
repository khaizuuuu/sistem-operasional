<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h1 class="h5 fw-bold mb-1">Activity Log</h1>
            <p class="small text-muted mb-0">
                Jejak audit aktivitas pengguna pada sistem operasional.
            </p>
        </div>

        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari aksi, keterangan, atau pengguna..."
            class="form-control form-control-sm"
            style="max-width: 300px;"
        >
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aksi</th>
                        <th>Subjek</th>
                        <th>Keterangan</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}">
                            <td class="text-nowrap text-muted">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="fw-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td><span class="badge text-bg-light border font-monospace">{{ $log->action }}</span></td>
                            <td class="text-muted">
                                @if ($log->subject_type)
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-muted">{{ $log->description ?? '-' }}</td>
                            <td class="font-monospace text-muted">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada aktivitas yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $logs->links() }}
        </div>
    </div>
</div>
