<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\TeachingAssignmentRequest;
use App\Models\TeachingAssignment;
use App\Services\AcademicScopeService;
use App\Services\ClassOfferingService;
use App\Services\LecturerService;
use App\Services\TeachingAssignmentService;

class TeachingAssignmentController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected TeachingAssignmentService $teachingAssignmentService,
        protected ClassOfferingService $classOfferingService,
        protected LecturerService $lecturerService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($teachingAssignmentService);
    }

    protected function indexData()
    {
        return $this->teachingAssignmentService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'teaching-assignments';
    }

    protected function pageTitle(): string
    {
        return 'Dosen Pengampu';
    }

    protected function pageDescription(): string
    {
        return 'Tugaskan dosen utama, anggota, atau praktikum pada setiap kelas. Dosen dapat mengajar lintas prodi.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Semester', 'field' => 'classOffering.semester.name'],
            ['label' => 'Mata Kuliah', 'field' => 'classOffering.course.name'],
            ['label' => 'Kelas', 'field' => 'classOffering.class_code', 'type' => 'code'],
            ['label' => 'Dosen', 'field' => 'lecturer.name'],
            ['label' => 'Peran', 'field' => 'role', 'type' => 'badge', 'labels' => TeachingAssignment::ROLES],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            [
                'name' => 'class_offering_id',
                'label' => 'Kelas',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->classOfferingService->allForScope($scope)->mapWithKeys(fn ($offering) => [
                    $offering->id => ($offering->semester?->name ?? '-').' — '.($offering->course?->code ?? '-').' '.$offering->class_code,
                ])->toArray(),
                'placeholder' => 'Pilih kelas',
            ],
            [
                'name' => 'lecturer_id',
                'label' => 'Dosen Pengampu',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->lecturerService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih dosen',
                'help' => 'Boleh dosen dari prodi/fakultas lain sebagai dosen pengampu lintas prodi.',
            ],
            ['name' => 'role', 'label' => 'Peran', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => TeachingAssignment::ROLES, 'placeholder' => 'Pilih peran'],
            ['name' => 'is_active', 'label' => 'Penugasan aktif', 'type' => 'checkbox', 'default' => true, 'help' => 'Hanya satu dosen utama aktif per kelas.'],
        ];
    }

    public function store(TeachingAssignmentRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->teachingAssignmentService->create($data);

        return $this->redirectAfterSave('Dosen pengampu berhasil ditugaskan.');
    }

    public function update(TeachingAssignmentRequest $request, int $id)
    {
        $assignment = $this->teachingAssignmentService->find($id);
        $this->ensureRecordInScope($assignment, 'classOffering.study_program_id');

        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->teachingAssignmentService->update($id, $data);

        return $this->redirectAfterSave('Dosen pengampu berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $assignment = $this->teachingAssignmentService->find($id);
        $this->ensureRecordInScope($assignment, 'classOffering.study_program_id');

        return parent::destroy($id);
    }
}
