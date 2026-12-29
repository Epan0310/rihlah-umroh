<?php

namespace App\Livewire\Dashboard\Articles;

use App\Models\Article;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Form extends Component
{
    use WithFileUploads;

    public ?Article $article = null;
    public string $activeTab = 'id';

    public string $slug = '';
    public string $category = 'panduan';
    public string $author_name = 'Tim Redaksi Rihlah';
    public string $status = 'draft';
    public bool $is_featured = false;
    public int $sort_order = 0;
    public ?string $published_at = null;
    public $cover;

    public array $title = ['id' => '', 'en' => '', 'ar' => ''];
    public array $excerpt = ['id' => '', 'en' => '', 'ar' => ''];
    public array $content = ['id' => '', 'en' => '', 'ar' => ''];

    public function mount(?Article $article = null): void
    {
        if ($article && $article->exists) {
            $this->article = $article;
            $this->slug = $article->slug;
            $this->category = $article->category;
            $this->author_name = $article->author_name;
            $this->status = $article->status;
            $this->is_featured = (bool) $article->is_featured;
            $this->sort_order = $article->sort_order;
            $this->published_at = optional($article->published_at)->format('Y-m-d\TH:i');
            $this->title = array_merge($this->title, $article->title ?? []);
            $this->excerpt = array_merge($this->excerpt, $article->excerpt ?? []);
            $this->content = array_merge($this->content, $article->content ?? []);
        } else {
            $this->published_at = now()->format('Y-m-d\TH:i');
        }
    }

    public function save()
    {
        $slugRule = 'nullable|string|max:180|unique:articles,slug' . ($this->article ? ',' . $this->article->id : '');

        $this->validate([
            'slug' => $slugRule,
            'category' => 'required|in:' . implode(',', array_keys(Article::CATEGORIES)),
            'title.id' => 'required|string|max:200',
            'excerpt.id' => 'required|string|max:500',
            'content.id' => 'required|string',
            'status' => 'required|in:draft,published',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $coverPath = $this->article?->cover_image;
        if ($this->cover) {
            if (
                $coverPath
                && !str_starts_with($coverPath, 'http')
                && !str_starts_with($coverPath, 'images/')
            ) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $this->cover->store('articles', 'public');
        }

        $finalSlug = $this->slug !== '' ? Str::slug($this->slug) : Str::slug($this->title['id']);

        Article::updateOrCreate(
            ['id' => $this->article?->id],
            [
                'slug' => $finalSlug,
                'category' => $this->category,
                'author_name' => $this->author_name ?: 'Tim Redaksi Rihlah',
                'cover_image' => $coverPath,
                'reading_minutes' => Article::estimateReadingMinutes($this->content['id']),
                'title' => array_filter($this->title),
                'excerpt' => array_filter($this->excerpt),
                'content' => array_filter($this->content),
                'status' => $this->status,
                'is_featured' => $this->is_featured,
                'sort_order' => $this->sort_order,
                'published_at' => $this->published_at ?: now(),
            ]
        );

        session()->flash('status', $this->article ? 'Artikel berhasil diperbarui.' : 'Artikel baru berhasil ditambahkan.');

        return $this->redirect(route('dashboard.articles.index', ['locale' => app()->getLocale()]), navigate: true);
    }

    public function render()
    {
        return view('livewire.dashboard.articles.form', [
            'categories' => Article::CATEGORIES,
        ])->title(($this->article ? 'Edit Artikel' : 'Tambah Artikel') . ' — Admin RIHLAH');
    }
}