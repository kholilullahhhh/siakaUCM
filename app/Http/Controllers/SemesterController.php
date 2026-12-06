<?php

namespace App\Http\Controllers;

use App\Http\Requests\SemesterRequest;
use App\Models\Semester;
use App\Services\AcademicYearService;
use App\Services\SemesterService;

class SemesterController extends AcademicMasterController
{
    public function __construct(
        SemesterService $service,
        protected AcademicYearService $academicYearService
    ) {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'semesters';
    }

    protected function pageTitle(): string
    {
        return 'Semester';
    }

    protected function pageDescription(): string
    {
        return 'Kelola semester, periode registrasi, dan periode pengisian KRS.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama', 'field' => 'name'],
            ['label' => 'Tahun Akademik', 'field' => 'academicYear.name'],
            ['label' => 'Jenis', 'field' => 'type', 'type' => 'badge', 'labels' => Semester::TYPES],
            ['label' => 'Mulai', 'field' => 'start_date', 'type' => 'date'],
            ['label' => 'Selesai', 'field' => 'end_date', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            [
                'name' => 'academic_year_id',
                'label' => 'Tahun Akademik',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->academicYearService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih tahun akademik',
            ],
            [
                'name' => 'type',
                'label' => 'Jenis Semester',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => Semester::TYPES,
                'placeholder' => 'Pilih jenis semester',
            ],
            ['name' => 'code', 'label' => 'Kode Semester', 'type' => 'text', 'col' => 6, 'required' => true, 'placeholder' => 'Contoh: 2025/2026-GANJIL'],
            ['name' => 'name', 'label' => 'Nama Semester', 'type' => 'text', 'col' => 6, 'required' => true, 'placeholder' => 'Contoh: Semester Ganjil 2025/2026'],
            ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'col' => 3, 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'col' => 3, 'required' => true],
            ['name' => 'registration_start', 'label' => 'Registrasi Mulai', 'type' => 'date', 'col' => 3],
            ['name' => 'registration_end', 'label' => 'Registrasi Selesai', 'type' => 'date', 'col' => 3],
            ['name' => 'krs_start', 'label' => 'KRS Mulai', 'type' => 'date', 'col' => 3, 'help' => 'Harus berada dalam rentang semester.'],
            ['name' => 'krs_end', 'label' => 'KRS Selesai', 'type' => 'date', 'col' => 3, 'help' => 'Harus berada dalam rentang semester.'],
            ['name' => 'is_active', 'label' => 'Jadikan semester aktif', 'type' => 'checkbox', 'help' => 'Hanya satu semester yang dapat aktif pada satu waktu.'],
        ];
    }

    public function store(SemesterRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Semester berhasil ditambahkan.');
    }

    public function update(SemesterRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Semester berhasil diperbarui.');
    }
}
