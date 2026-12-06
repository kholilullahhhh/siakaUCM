<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLandingMedia;
use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\GalleryItemRequest;
use App\Models\GalleryItem;
use App\Services\GalleryCategoryService;
use App\Services\GalleryItemService;

class GalleryItemController extends AcademicMasterController
{
    use HandlesLandingMedia, PublishesLandingContentActions;

    public function __construct(
        protected GalleryItemService $galleryItemService,
        protected GalleryCategoryService $galleryCategoryService
    ) {
        parent::__construct($galleryItemService);
    }

    protected function routeName(): string
    {
        return 'gallery-items';
    }

    protected function pageTitle(): string
    {
        return 'Galeri';
    }

    protected function pageDescription(): string
    {
        return 'Kelola foto dokumentasi publik. Upload satu foto per item.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Judul', 'field' => 'title'],
            ['label' => 'Kategori', 'field' => 'category.name'],
            ['label' => 'Urutan', 'field' => 'sort_order', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => GalleryItem::STATUSES],
            ['label' => 'Tampil', 'field' => 'is_visible', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul / Caption', 'type' => 'text', 'col' => 8],
            ['name' => 'gallery_category_id', 'label' => 'Kategori', 'type' => 'select', 'col' => 4, 'options' => $this->galleryCategoryService->all()->pluck('name', 'id')->toArray(), 'placeholder' => 'Tanpa kategori'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
            ['name' => 'image', 'label' => 'Foto', 'type' => 'file', 'col' => 4, 'required' => true, 'accept' => 'image/*'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'col' => 4, 'min' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => GalleryItem::STATUSES],
            ['name' => 'is_visible', 'label' => 'Item terlihat', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(GalleryItemRequest $request)
    {
        $data = $this->applyUploadedImages($request->validated(), $request, null, ['image' => 'image_path']);
        $this->galleryItemService->create($data);

        return $this->redirectAfterSave('Item galeri berhasil ditambahkan.');
    }

    public function update(GalleryItemRequest $request, int $id)
    {
        $item = $this->galleryItemService->find($id);
        $data = $request->validated();
        $data['is_visible'] = $request->boolean('is_visible');
        $data = $this->applyUploadedImages($data, $request, $item, ['image' => 'image_path']);
        $this->galleryItemService->update($id, $data);

        return $this->redirectAfterSave('Item galeri berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $item = $this->galleryItemService->find($id);
        $this->deleteLandingImage($item->image_path);

        return parent::destroy($id);
    }
}
