<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Article $article;

    public function mount(string $locale, string $slug): void
    {
        $this->article = Article::published()->where('slug', $slug)->firstOrFail();
        $this->article->increment('views_count');
    }

    public function render()
    {
        $related = Article::published()
            ->where('id', '!=', $this->article->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$this->article->category])
            ->ordered()
            ->limit(3)
            ->get();

        return view('livewire.articles.show', [
            'related' => $related,
        ])->title($this->article->localized('title') . ' — Rihlah');
    }
}