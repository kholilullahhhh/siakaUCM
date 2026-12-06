<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLandingMedia;
use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\CampusFacilityRequest;
use App\Models\CampusFacility;
use App\Services\CampusFacilityService;

class CampusFacilityController extends AcademicMasterController
{
    use HandlesLandingMedia, PublishesLandingContentActions;

    public function __construct(protected CampusFacilityService $campusFacilityService)
    {
        parent::__construct($campusFacilityService);
    }

    protected function routeName(): string
    {
        return 'campus-facilities';
    }

    protected function pageTitle(): string
    {
        return 'Fasilitas Kampus';
    }

    protected function pageDescription(): string
    {
        return 'Kelola daftar fasilitas yang tampil di website publik.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Urutan', 'field' => 'sort_order', 'type' => 'number'],
            ['label' => 'Fasilitas', 'field' => 'name'],
            ['label' => 'Lokasi', 'field' => 'location'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => CampusFacility::STATUSES],
            ['label' => 'Tampil', 'field' => 'is_visible', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama Fasilitas', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'location', 'label' => 'Lokasi', 'type' => 'text', 'col' => 6],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'image', 'label' => 'Foto Fasilitas', 'type' => 'file', 'col' => 4, 'accept' => 'image/*'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'col' => 4, 'min' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => CampusFacility::STATUSES],
            ['name' => 'is_visible', 'label' => 'Fasilitas terlihat', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(CampusFacilityRequest $request)
    {
        $data = $this->applyUploadedImages($request->validated(), $request, null, ['image' => 'image_path']);
        $this->campusFacilityService->create($data);

        return $this->redirectAfterSave('Fasilitas berhasil ditambahkan.');
    }

    public function update(CampusFacilityRequest $request, int $id)
    {
        $facility = $this->campusFacilityService->find($id);
        $data = $request->validated();
        $data['is_visible'] = $request->boolean('is_visible');
        $data = $this->applyUploadedImages($data, $request, $facility, ['image' => 'image_path']);
        $this->campusFacilityService->update($id, $data);

        return $this->redirectAfterSave('Fasilitas berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $facility = $this->campusFacilityService->find($id);
        $this->deleteLandingImage($facility->image_path);

        return parent::destroy($id);
    }
}
