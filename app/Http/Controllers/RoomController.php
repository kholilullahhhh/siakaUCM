<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoomRequest;
use App\Services\BuildingService;
use App\Services\RoomService;

class RoomController extends AcademicMasterController
{
    public function __construct(
        RoomService $service,
        protected BuildingService $buildingService
    ) {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'rooms';
    }

    protected function pageTitle(): string
    {
        return 'Ruangan';
    }

    protected function pageDescription(): string
    {
        return 'Kelola ruangan, gedung, lantai, dan kapasitasnya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama Ruangan', 'field' => 'name'],
            ['label' => 'Gedung', 'field' => 'building.name'],
            ['label' => 'Lantai', 'field' => 'floor'],
            ['label' => 'Kapasitas', 'field' => 'capacity', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            [
                'name' => 'building_id',
                'label' => 'Gedung',
                'type' => 'select',
                'col' => 6,
                'options' => $this->buildingService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih gedung (opsional)',
            ],
            ['name' => 'code', 'label' => 'Kode Ruangan', 'type' => 'text', 'col' => 3, 'required' => true, 'placeholder' => 'Contoh: R-101'],
            ['name' => 'name', 'label' => 'Nama Ruangan', 'type' => 'text', 'col' => 3, 'required' => true],
            ['name' => 'capacity', 'label' => 'Kapasitas', 'type' => 'number', 'col' => 4, 'required' => true, 'min' => 1],
            ['name' => 'floor', 'label' => 'Lantai', 'type' => 'text', 'col' => 4, 'placeholder' => 'Contoh: 1'],
            ['name' => 'is_active', 'label' => 'Aktifkan ruangan', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(RoomRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Ruangan berhasil ditambahkan.');
    }

    public function update(RoomRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Ruangan berhasil diperbarui.');
    }
}
