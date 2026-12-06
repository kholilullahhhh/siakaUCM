<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLandingMedia;
use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\HeroSlideRequest;
use App\Models\HeroSlide;
use App\Services\HeroSlideService;

class HeroSlideController extends AcademicMasterController
{
    use HandlesLandingMedia, PublishesLandingContentActions;

    public function __construct(protected HeroSlideService $heroSlideService)
    {
        parent::__construct($heroSlideService);
    }

    protected function routeName(): string
    {
        return 'landing-hero-slides';
    }

    protected function pageTitle(): string
    {
        return 'Hero & Slider';
    }

    protected function pageDescription(): string
    {
        return 'Kelola slide utama halaman beranda publik.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Urutan', 'field' => 'sort_order', 'type' => 'number'],
            ['label' => 'Judul', 'field' => 'title'],
            ['label' => 'Subjudul', 'field' => 'subtitle'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => HeroSlide::STATUSES],
            ['label' => 'Tampil', 'field' => 'is_visible', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'subtitle', 'label' => 'Subjudul', 'type' => 'text', 'col' => 6],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'image', 'label' => 'Gambar Slide', 'type' => 'file', 'col' => 4, 'accept' => 'image/*'],
            ['name' => 'button_label', 'label' => 'Label Tombol', 'type' => 'text', 'col' => 4],
            ['name' => 'button_url', 'label' => 'URL Tombol', 'type' => 'text', 'col' => 4],
            ['name' => 'secondary_button_label', 'label' => 'Label Tombol Kedua', 'type' => 'text', 'col' => 4],
            ['name' => 'secondary_button_url', 'label' => 'URL Tombol Kedua', 'type' => 'text', 'col' => 4],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'col' => 4, 'min' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => HeroSlide::STATUSES],
            ['name' => 'is_visible', 'label' => 'Slide terlihat', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(HeroSlideRequest $request)
    {
        $data = $this->applyUploadedImages($request->validated(), $request, null, ['image' => 'image_path']);
        $this->heroSlideService->create($data);

        return $this->redirectAfterSave('Slide hero berhasil ditambahkan.');
    }

    public function update(HeroSlideRequest $request, int $id)
    {
        $slide = $this->heroSlideService->find($id);
        $data = $request->validated();
        $data['is_visible'] = $request->boolean('is_visible');
        $data = $this->applyUploadedImages($data, $request, $slide, ['image' => 'image_path']);
        $this->heroSlideService->update($id, $data);

        return $this->redirectAfterSave('Slide hero berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $slide = $this->heroSlideService->find($id);
        $this->deleteLandingImage($slide->image_path);

        return parent::destroy($id);
    }
}
