<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsCategoryRequest;
use App\Services\NewsCategoryService;

class NewsCategoryController extends AcademicMasterController
{
    public function __construct(protected NewsCategoryService $newsCategoryService)
    {
        parent::__construct($newsCategoryService);
    }

    protected function routeName(): string
    {
        return 'news-categories';
    }

    protected function pageTitle(): string
    {
        return 'Kategori Berita';
    }

    protected function pageDescription(): string
    {
        return 'Kelola kategori berita dan artikel publik.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Nama', 'field' => 'name'],
            ['label' => 'Slug', 'field' => 'slug', 'type' => 'code'],
            ['label' => 'Deskripsi', 'field' => 'description'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama Kategori', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Kategori aktif', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(NewsCategoryRequest $request)
    {
        $this->newsCategoryService->create($this->validatedData($request));

        return $this->redirectAfterSave('Kategori berita berhasil ditambahkan.');
    }

    public function update(NewsCategoryRequest $request, int $id)
    {
        $this->newsCategoryService->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Kategori berita berhasil diperbarui.');
    }
}
