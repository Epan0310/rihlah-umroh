<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kategori')]
    public string $category = 'semua';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
        $this->resetPage();
    }

    public function render()
    {
        $isDefaultView = $this->search === '' && $this->category === 'semua' && $this->getPage() === 1;

        $featured = $isDefaultView
            ? Article::published()->where('is_featured', true)->ordered()->first()
            : null;

        $articles = Article::published()
            ->when($featured, fn($q) => $q->where('id', '!=', $featured->id))
            ->when($this->category !== 'semua', fn($q) => $q->where('category', $this->category))
            ->when($this->search !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($sub) => $sub
                    ->where('title->id', 'like', $term)
                    ->orWhere('title->en', 'like', $term)
                    ->orWhere('excerpt->id', 'like', $term));
            })
            ->ordered()
            ->paginate(9);

        return view('livewire.articles.index', [
            'featured' => $featured,
            'articles' => $articles,
            'categories' => Article::CATEGORIES,
            'totalCount' => Article::published()->count(),
        ])->title('Jurnal & Panduan Umrah — Rihlah');
    }
}