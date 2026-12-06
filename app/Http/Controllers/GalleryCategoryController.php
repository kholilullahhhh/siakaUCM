<?php

namespace App\Http\Controllers;

use App\Http\Requests\GalleryCategoryRequest;
use App\Services\GalleryCategoryService;

class GalleryCategoryController extends AcademicMasterController
{
    public function __construct(protected GalleryCategoryService $galleryCategoryService)
    {
        parent::__construct($galleryCategoryService);
    }

    protected function routeName(): string
    {
        return 'gallery-categories';
    }

    protected function pageTitle(): string
    {
        return 'Kategori Galeri';
    }

    protected function pageDescription(): string
    {
        return 'Kelola kategori dokumentasi kegiatan universitas.';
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

    public function store(GalleryCategoryRequest $request)
    {
        $this->galleryCategoryService->create($this->validatedData($request));

        return $this->redirectAfterSave('Kategori galeri berhasil ditambahkan.');
    }

    public function update(GalleryCategoryRequest $request, int $id)
    {
        $this->galleryCategoryService->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Kategori galeri berhasil diperbarui.');
    }
}
