<?php

namespace App\Livewire\Archives;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Arsip Dokumen — Sistem Operasional')]
class ArchiveIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $retentionFilter = '';

    public bool $showUploadModal = false;

    public ?int $versionBaseId = null;

    public string $title = '';

    public string $document_category_id = '';

    public mixed $file = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Document::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRetentionFilter(): void
    {
        $this->resetPage();
    }

    public function openUpload(): void
    {
        $this->authorize('create', Document::class);
        $this->versionBaseId = null;
        $this->title = '';
        $this->document_category_id = '';
        $this->file = null;
        $this->resetValidation();
        $this->showUploadModal = true;
    }

    public function openNewVersion(int $documentId): void
    {
        $base = Document::query()->findOrFail($documentId);
        $this->authorize('update', $base);

        $this->versionBaseId = $base->id;
        $this->title = $base->title;
        $this->document_category_id = (string) $base->document_category_id;
        $this->file = null;
        $this->resetValidation();
        $this->showUploadModal = true;
    }

    public function closeModal(): void
    {
        $this->showUploadModal = false;
        $this->versionBaseId = null;
        $this->file = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $fileRules = ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,csv,png,jpg,jpeg', 'max:10240'];

        if ($this->versionBaseId !== null) {
            $base = Document::query()->findOrFail($this->versionBaseId);
            $this->authorize('update', $base);
            $this->validate(['file' => $fileRules]);

            [$docType, $docId, $version] = $this->resolveNextVersion($base);
            $categoryId = $base->document_category_id;
            $title = $base->title;
            $action = 'archive.document.versioned';
            $props = ['version' => $version, 'title' => $title];
            $desc = "Mengunggah versi {$version} arsip {$title}.";
            $flash = "Versi baru (v{$version}) berhasil diunggah.";
        } else {
            $this->authorize('create', Document::class);
            $validated = $this->validate([
                'title' => ['required', 'string', 'max:255'],
                'document_category_id' => ['required', 'integer', 'exists:document_categories,id'],
                'file' => $fileRules,
            ]);

            $docType = null;
            $docId = null;
            $version = 1;
            $categoryId = (int) $validated['document_category_id'];
            $title = $validated['title'];
            $action = 'archive.document.uploaded';
            $props = ['title' => $title, 'category_id' => $categoryId];
            $desc = "Mengunggah dokumen arsip {$title}.";
            $flash = 'Dokumen berhasil diunggah ke arsip privat.';
        }

        $storedPath = Storage::disk('private')->putFile('archives/'.now()->format('Y/m'), $this->file);

        $created = Document::create([
            'document_category_id' => $categoryId,
            'uploaded_by' => $user->id,
            'title' => $title,
            'file_path' => $storedPath,
            'version' => $version,
            'documentable_type' => $docType,
            'documentable_id' => $docId,
        ]);

        ActivityLog::record($action, $created, $props, $desc);
        session()->flash('status', $flash);
        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $document = Document::query()->findOrFail($id);
        $this->authorize('delete', $document);

        $path = $document->file_path;
        ActivityLog::record('archive.document.deleted', $document, ['title' => $document->title], "Menghapus arsip {$document->title} v{$document->version}.");
        $document->delete();

        if (! Document::query()->where('file_path', $path)->exists()) {
            Storage::disk('private')->delete($path);
        }

        session()->flash('status', 'Dokumen arsip berhasil dihapus.');
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function resolveNextVersion(Document $base): array
    {
        if ($base->documentable_type !== null && $base->documentable_type !== Document::class) {
            $max = (int) Document::query()
                ->where('documentable_type', $base->documentable_type)
                ->where('documentable_id', $base->documentable_id)
                ->max('version');

            return [$base->documentable_type, (int) $base->documentable_id, $max + 1];
        }

        $rootId = $base->documentable_type === Document::class
            ? (int) $base->documentable_id
            : $base->id;

        $max = (int) Document::query()
            ->where(fn ($q) => $q->where('id', $rootId)
                ->orWhere(fn ($s) => $s->where('documentable_type', Document::class)->where('documentable_id', $rootId)))
            ->max('version');

        return [Document::class, $rootId, $max + 1];
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('employee');

        $query = Document::query()
            ->with('category')
            ->visibleTo($user)
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('document_category_id', $this->categoryFilter))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->latest('id');

        if ($this->retentionFilter !== '') {
            // ponytail: in-memory retention filter preserves MySQL/SQLite portability; add persisted expires_at column if archives exceed 10k rows
            $filteredIds = $query->get()
                ->filter(fn (Document $doc) => $doc->retentionStatus() === $this->retentionFilter)
                ->pluck('id');

            $documents = Document::query()
                ->with(['category', 'uploader'])
                ->whereIn('id', $filteredIds)
                ->latest('id')
                ->paginate(12);
        } else {
            $documents = $query->with('uploader')->paginate(12);
        }

        return view('livewire.archives.archive-index', [
            'documents' => $documents,
            'categories' => DocumentCategory::query()->orderBy('name')->get(),
        ]);
    }
}
