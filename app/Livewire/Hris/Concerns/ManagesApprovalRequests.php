<?php

namespace App\Livewire\Hris\Concerns;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ManagesApprovalRequests
{
    public string $statusFilter = '';

    public bool $showFormModal = false;

    public string $employee_id = '';

    /**
     * @return class-string<Model>
     */
    abstract protected function approvalModelClass(): string;

    abstract protected function approvalLogKey(): string;

    abstract protected function approvalLabel(): string;

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function closeModal(): void
    {
        $this->showFormModal = false;
        $this->resetValidation();
    }

    public function setStatus(int $id, string $status): void
    {
        if (! in_array($status, ['disetujui', 'ditolak'], true)) {
            abort(400);
        }

        $modelClass = $this->approvalModelClass();
        $record = $modelClass::query()->with('employee')->findOrFail($id);
        $this->authorize('update', $record);

        if ($record->status !== 'pending') {
            return;
        }

        $record->update(['status' => $status]);
        $label = $this->approvalLabel();
        ActivityLog::record(
            "hris.{$this->approvalLogKey()}.{$status}",
            $record,
            description: "Status {$label} #{$record->id} diubah menjadi {$status}.",
        );
        session()->flash('status', "Pengajuan {$label} berhasil {$status}.");
    }

    public function delete(int $id): void
    {
        $modelClass = $this->approvalModelClass();
        $record = $modelClass::query()->with('employee')->findOrFail($id);
        $this->authorize('delete', $record);

        $label = $this->approvalLabel();
        ActivityLog::record(
            "hris.{$this->approvalLogKey()}.deleted",
            $record,
            description: "Menghapus pengajuan {$label} #{$record->id}.",
        );
        $record->delete();
        session()->flash('status', "Pengajuan {$label} berhasil dihapus.");
    }

    protected function resolveActorEmployeeId(User $user, mixed $submittedEmployeeId): int
    {
        $resolvedEmployeeId = $user->canManageHris()
            ? (int) $submittedEmployeeId
            : $user->employee?->id;

        if ($resolvedEmployeeId === null) {
            abort(403, 'Akun Anda belum terhubung dengan data karyawan.');
        }

        return $resolvedEmployeeId;
    }
}
