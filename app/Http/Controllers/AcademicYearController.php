<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicYearRequest;
use App\Services\AcademicYearService;

class AcademicYearController extends AcademicMasterController
{
    public function __construct(AcademicYearService $service)
    {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'academic-years';
    }

    protected function pageTitle(): string
    {
        return 'Tahun Akademik';
    }

    protected function pageDescription(): string
    {
        return 'Kelola periode tahun akademik dan tentukan periode yang sedang aktif.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama', 'field' => 'name'],
            ['label' => 'Mulai', 'field' => 'start_date', 'type' => 'date'],
            ['label' => 'Selesai', 'field' => 'end_date', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Tahun Akademik', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: 2025/2026'],
            ['name' => 'name', 'label' => 'Nama Tahun Akademik', 'type' => 'text', 'col' => 8, 'required' => true, 'placeholder' => 'Contoh: Tahun Akademik 2025/2026'],
            ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'is_active', 'label' => 'Jadikan tahun akademik aktif', 'type' => 'checkbox', 'help' => 'Hanya satu tahun akademik yang dapat aktif pada satu waktu.'],
        ];
    }

    public function store(AcademicYearRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Tahun akademik berhasil ditambahkan.');
    }

    public function update(AcademicYearRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Tahun akademik berhasil diperbarui.');
    }
}
