<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLandingMedia;
use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\NewsArticleRequest;
use App\Models\NewsArticle;
use App\Models\User;
use App\Services\NewsArticleService;
use App\Services\NewsCategoryService;
use Illuminate\Validation\ValidationException;

class NewsArticleController extends AcademicMasterController
{
    use HandlesLandingMedia, PublishesLandingContentActions;

    public function __construct(
        protected NewsArticleService $newsArticleService,
        protected NewsCategoryService $newsCategoryService
    ) {
        parent::__construct($newsArticleService);
    }

    protected function routeName(): string
    {
        return 'news-articles';
    }

    protected function pageTitle(): string
    {
        return 'Berita & Artikel';
    }

    protected function pageDescription(): string
    {
        return 'Kelola berita publik. Hanya konten published yang tampil di website.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Judul', 'field' => 'title'],
            ['label' => 'Kategori', 'field' => 'category.name'],
            ['label' => 'Penulis', 'field' => 'author_name'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => NewsArticle::STATUSES],
            ['label' => 'Terbit', 'field' => 'published_at', 'type' => 'date'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'news_category_id', 'label' => 'Kategori', 'type' => 'select', 'col' => 4, 'options' => $this->newsCategoryService->all()->pluck('name', 'id')->toArray(), 'placeholder' => 'Tanpa kategori'],
            ['name' => 'slug', 'label' => 'Slug (opsional)', 'type' => 'text', 'col' => 6, 'placeholder' => 'Dibuat otomatis dari judul'],
            ['name' => 'author_id', 'label' => 'Penulis (akun)', 'type' => 'select', 'col' => 3, 'options' => User::orderBy('name')->pluck('name', 'id')->toArray(), 'placeholder' => 'Pengguna login'],
            ['name' => 'author_name', 'label' => 'Nama Penulis Tampil', 'type' => 'text', 'col' => 3],
            ['name' => 'excerpt', 'label' => 'Ringkasan', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
            ['name' => 'content', 'label' => 'Isi Berita', 'type' => 'textarea', 'col' => 12, 'rows' => 10, 'required' => true, 'class' => 'quill-editor'],
            ['name' => 'thumbnail', 'label' => 'Thumbnail', 'type' => 'file', 'col' => 4, 'accept' => 'image/*'],
            ['name' => 'og_image', 'label' => 'Gambar Open Graph', 'type' => 'file', 'col' => 4, 'accept' => 'image/*'],
            ['name' => 'published_at', 'label' => 'Tanggal Terbit', 'type' => 'datetime-local', 'col' => 4],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => NewsArticle::STATUSES],
            ['name' => 'seo_title', 'label' => 'SEO Title', 'type' => 'text', 'col' => 4],
            ['name' => 'seo_description', 'label' => 'SEO Description', 'type' => 'text', 'col' => 4],
            ['name' => 'is_featured', 'label' => 'Berita unggulan', 'type' => 'checkbox', 'default' => false],
        ];
    }

    public function store(NewsArticleRequest $request)
    {
        $data = $request->validated();
        $data['is_featured'] = $request->boolean('is_featured');
        $data = $this->applyUploadedImages($data, $request, null, [
            'thumbnail' => 'thumbnail_path',
            'og_image' => 'og_image_path',
        ]);

        try {
            $this->newsArticleService->create($data, auth()->id());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Berita berhasil ditambahkan.');
    }

    public function update(NewsArticleRequest $request, int $id)
    {
        $article = $this->newsArticleService->find($id);
        $data = $request->validated();
        $data['is_featured'] = $request->boolean('is_featured');
        $data = $this->applyUploadedImages($data, $request, $article, [
            'thumbnail' => 'thumbnail_path',
            'og_image' => 'og_image_path',
        ]);

        try {
            $this->newsArticleService->update($id, $data);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Berita berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $article = $this->newsArticleService->find($id);
        $this->deleteLandingImage($article->thumbnail_path);
        $this->deleteLandingImage($article->og_image_path);

        return parent::destroy($id);
    }
}
