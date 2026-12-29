<?php

namespace App\Livewire\Dashboard\Articles;

use App\Models\Article;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function toggleFeatured(int $id): void
    {
        $article = Article::findOrFail($id);
        $article->update(['is_featured' => !$article->is_featured]);
    }

    public function delete(int $id): void
    {
        $article = Article::findOrFail($id);
        if (
            $article->cover_image
            && !str_starts_with($article->cover_image, 'http')
            && !str_starts_with($article->cover_image, 'images/')
        ) {
            Storage::disk('public')->delete($article->cover_image);
        }

        $article->delete();
        session()->flash('status', 'Artikel berhasil dihapus.');
    }

    public function render()
    {
        $term = trim($this->search);

        $articles = Article::query()
            ->when($this->statusFilter !== '', fn($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', fn($q) => $q->where('title->id', 'like', '%' . $term . '%'))
            ->ordered()
            ->paginate(12);

        return view('livewire.dashboard.articles.index', compact('articles'))
            ->title('Artikel & Jurnal — Admin RIHLAH');
    }
}