<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\AssessmentComponentRequest;
use App\Models\AssessmentComponent;
use App\Services\AcademicScopeService;
use App\Services\AssessmentComponentService;
use App\Services\ClassOfferingService;

class AssessmentComponentController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected AssessmentComponentService $assessmentComponentService,
        protected ClassOfferingService $classOfferingService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($assessmentComponentService);
    }

    protected function indexData()
    {
        return $this->assessmentComponentService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'assessment-components';
    }

    protected function pageTitle(): string
    {
        return 'Komponen Nilai';
    }

    protected function pageDescription(): string
    {
        return 'Tentukan komponen dan bobot penilaian per kelas. Total bobot aktif harus 100% sebelum nilai diinput.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Semester', 'field' => 'classOffering.semester.name'],
            ['label' => 'Mata Kuliah', 'field' => 'classOffering.course.name'],
            ['label' => 'Kelas', 'field' => 'classOffering.class_code', 'type' => 'code'],
            ['label' => 'Komponen', 'field' => 'name'],
            ['label' => 'Jenis', 'field' => 'type', 'type' => 'badge', 'labels' => AssessmentComponent::TYPES],
            ['label' => 'Bobot', 'field' => 'weight', 'type' => 'number'],
            ['label' => 'Maks', 'field' => 'max_score', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());
        $offerings = $this->classOfferingService->allForScope($scope);

        if ($scope->lecturerId !== null) {
            $offerings = $offerings->filter(
                fn ($offering) => $offering->teachingAssignments->contains(
                    fn ($assignment) => (int) $assignment->lecturer_id === (int) $scope->lecturerId && $assignment->is_active
                )
            );
        }

        return [
            [
                'name' => 'class_offering_id',
                'label' => 'Kelas',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $offerings->mapWithKeys(fn ($offering) => [
                    $offering->id => ($offering->semester?->name ?? '-').' — '.($offering->course?->code ?? '-').' '.$offering->class_code,
                ])->toArray(),
                'placeholder' => 'Pilih kelas',
            ],
            ['name' => 'name', 'label' => 'Nama Komponen', 'type' => 'text', 'col' => 6, 'required' => true, 'placeholder' => 'Contoh: Tugas 1'],
            ['name' => 'type', 'label' => 'Jenis', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => AssessmentComponent::TYPES, 'placeholder' => 'Pilih jenis'],
            ['name' => 'weight', 'label' => 'Bobot (%)', 'type' => 'number', 'col' => 4, 'required' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'max_score', 'label' => 'Nilai Maksimum', 'type' => 'number', 'col' => 4, 'required' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'col' => 4, 'min' => 0],
            ['name' => 'is_active', 'label' => 'Komponen aktif', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(AssessmentComponentRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureOfferingAccessible($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->assessmentComponentService->create($data);

        return $this->redirectAfterSave('Komponen nilai berhasil ditambahkan.');
    }

    public function update(AssessmentComponentRequest $request, int $id)
    {
        $component = $this->assessmentComponentService->find($id);
        $this->ensureOfferingAccessible($component->classOffering);

        $data = $this->validatedData($request);
        $this->ensureOfferingAccessible($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->assessmentComponentService->update($id, $data);

        return $this->redirectAfterSave('Komponen nilai berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $component = $this->assessmentComponentService->find($id);
        $this->ensureOfferingAccessible($component->classOffering);

        return parent::destroy($id);
    }
}
