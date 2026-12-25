<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'document_category_id',
    'uploaded_by',
    'title',
    'file_path',
    'version',
    'documentable_type',
    'documentable_id',
])]
class Document extends Model
{
    protected function casts(): array
    {
        return [
            'version' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $employeeId = $user->relationLoaded('employee')
            ? $user->employee?->id
            : Employee::query()->where('user_id', $user->id)->value('id');

        return $query->where(function (Builder $q) use ($user, $employeeId): void {
            $q->where('uploaded_by', $user->id);

            if ($employeeId !== null) {
                $q->orWhere(function (Builder $empDoc) use ($employeeId): void {
                    $empDoc->where('documentable_type', Employee::class)
                        ->where('documentable_id', $employeeId);
                })->orWhere(function (Builder $payDoc) use ($employeeId): void {
                    $payDoc->where('documentable_type', Payroll::class)
                        ->whereIn('documentable_id', Payroll::query()->select('id')->where('employee_id', $employeeId));
                });
            }

            $applyCategory = fn (Builder $std, Closure $constraint) => $std
                ->where(fn (Builder $s) => $s->whereNull('documentable_type')->orWhere('documentable_type', self::class))
                ->whereHas('category', $constraint);

            if ($user->role === UserRole::HrPayroll) {
                $q->orWhereIn('documentable_type', [Payroll::class, Employee::class])
                    ->orWhere(fn (Builder $std) => $applyCategory($std, fn (Builder $cat) => $cat->where('name', '!=', 'Invoice')));
            } elseif ($user->role === UserRole::Keuangan) {
                $q->orWhere('documentable_type', Invoice::class)
                    ->orWhere(fn (Builder $std) => $applyCategory($std, fn (Builder $cat) => $cat->whereIn('name', ['Invoice', 'Dokumen Operasional'])));
            } elseif ($user->role === UserRole::Gudang) {
                $q->orWhere(fn (Builder $std) => $applyCategory($std, fn (Builder $cat) => $cat->where('name', 'Dokumen Operasional')));
            }
        });
    }

    public function retentionExpiresAt(): Carbon
    {
        $this->loadMissing('category');
        $years = $this->category?->retention_years ?? 5;

        return ($this->created_at ?? now())->copy()->addYears($years);
    }

    public function retentionStatus(): string
    {
        $expiresAt = $this->retentionExpiresAt();

        if (now()->greaterThan($expiresAt)) {
            return 'expired';
        }

        return now()->diffInDays($expiresAt, false) <= 90 ? 'expiring' : 'active';
    }

    public static function archiveGeneratedPdf(
        Model $subject,
        string $categoryName,
        int $defaultRetentionYears,
        string $title,
        string $filePath,
        string $pdfBinary,
        ?User $actor = null,
    ): self {
        Storage::disk('private')->put($filePath, $pdfBinary);

        $category = DocumentCategory::query()->firstOrCreate(
            ['name' => $categoryName],
            ['retention_years' => $defaultRetentionYears],
        );

        $existing = self::query()
            ->where('documentable_type', $subject->getMorphClass())
            ->where('documentable_id', $subject->getKey())
            ->latest('version')
            ->first();

        if ($existing !== null) {
            $existing->update([
                'file_path' => $filePath,
                'title' => $title,
            ]);

            return $existing;
        }

        return self::create([
            'document_category_id' => $category->id,
            'uploaded_by' => $actor?->id ?? User::query()->value('id'),
            'title' => $title,
            'file_path' => $filePath,
            'version' => 1,
            'documentable_type' => $subject->getMorphClass(),
            'documentable_id' => $subject->getKey(),
        ]);
    }
}
