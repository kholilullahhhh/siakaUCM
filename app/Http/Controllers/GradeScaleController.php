<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeScaleRequest;
use App\Services\GradeScaleService;

class GradeScaleController extends AcademicMasterController
{
    public function __construct(GradeScaleService $service)
    {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'grade-scales';
    }

    protected function pageTitle(): string
    {
        return 'Skala Nilai';
    }

    protected function pageDescription(): string
    {
        return 'Kelola rentang nilai akhir, huruf, dan grade point yang aktif.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Huruf', 'field' => 'letter', 'type' => 'code'],
            ['label' => 'Keterangan', 'field' => 'label'],
            ['label' => 'Rentang', 'field' => 'min_score', 'type' => 'number'],
            ['label' => 'Maksimum', 'field' => 'max_score', 'type' => 'number'],
            ['label' => 'Grade Point', 'field' => 'grade_point', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'letter', 'label' => 'Huruf Nilai', 'type' => 'text', 'col' => 3, 'required' => true, 'placeholder' => 'Contoh: A'],
            ['name' => 'label', 'label' => 'Keterangan', 'type' => 'text', 'col' => 5, 'placeholder' => 'Contoh: Sangat Baik'],
            ['name' => 'grade_point', 'label' => 'Grade Point', 'type' => 'number', 'col' => 4, 'required' => true, 'min' => 0, 'max' => 4, 'step' => '0.01'],
            ['name' => 'min_score', 'label' => 'Nilai Minimum', 'type' => 'number', 'col' => 6, 'required' => true, 'min' => 0, 'max' => 100, 'step' => '0.01'],
            ['name' => 'max_score', 'label' => 'Nilai Maksimum', 'type' => 'number', 'col' => 6, 'required' => true, 'min' => 0, 'max' => 100, 'step' => '0.01'],
            ['name' => 'is_active', 'label' => 'Skala aktif', 'type' => 'checkbox', 'default' => true, 'help' => 'Rentang skala aktif tidak boleh tumpang tindih.'],
        ];
    }

    public function store(GradeScaleRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Skala nilai berhasil ditambahkan.');
    }

    public function update(GradeScaleRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Skala nilai berhasil diperbarui.');
    }
}
