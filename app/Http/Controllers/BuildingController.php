<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuildingRequest;
use App\Services\BuildingService;

class BuildingController extends AcademicMasterController
{
    public function __construct(BuildingService $service)
    {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'buildings';
    }

    protected function pageTitle(): string
    {
        return 'Gedung';
    }

    protected function pageDescription(): string
    {
        return 'Kelola gedung kampus sebagai induk data ruangan.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama Gedung', 'field' => 'name'],
            ['label' => 'Lokasi', 'field' => 'location'],
            ['label' => 'Ruangan', 'field' => 'rooms_count', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Gedung', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: GD-A'],
            ['name' => 'name', 'label' => 'Nama Gedung', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'location', 'label' => 'Lokasi', 'type' => 'text', 'col' => 12, 'placeholder' => 'Contoh: Kampus Utama, Lantai 1'],
            ['name' => 'is_active', 'label' => 'Aktifkan gedung', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(BuildingRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Gedung berhasil ditambahkan.');
    }

    public function update(BuildingRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Gedung berhasil diperbarui.');
    }
}
