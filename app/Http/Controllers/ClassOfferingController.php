<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\ClassOfferingRequest;
use App\Services\AcademicScopeService;
use App\Services\ClassOfferingService;
use App\Services\ClassTypeService;
use App\Services\CourseService;
use App\Services\CurriculumService;
use App\Services\RoomService;
use App\Services\SemesterService;
use App\Services\StudyProgramService;

class ClassOfferingController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected ClassOfferingService $classOfferingService,
        protected SemesterService $semesterService,
        protected StudyProgramService $studyProgramService,
        protected CourseService $courseService,
        protected CurriculumService $curriculumService,
        protected ClassTypeService $classTypeService,
        protected RoomService $roomService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($classOfferingService);
    }

    protected function indexData()
    {
        return $this->classOfferingService->allForScope(
            $this->scopeService->for(auth()->user()),
            $this->activeFilters()
        );
    }

    protected function routeName(): string
    {
        return 'class-offerings';
    }

    protected function pageTitle(): string
    {
        return 'Penawaran Kelas';
    }

    protected function pageDescription(): string
    {
        return 'Kelola kelas paralel per semester, mata kuliah, program studi, dan kuotanya.';
    }

    protected function filters(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            ['name' => 'semester_id', 'label' => 'Semester', 'type' => 'select', 'col' => 4, 'options' => $this->semesterService->all()->pluck('name', 'id')->toArray()],
            ['name' => 'study_program_id', 'label' => 'Program Studi', 'type' => 'select', 'col' => 4, 'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray()],
            ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'col' => 2, 'options' => [1 => 'Aktif', 0 => 'Nonaktif']],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Semester', 'field' => 'semester.name'],
            ['label' => 'Mata Kuliah', 'field' => 'course.name'],
            ['label' => 'Kode', 'field' => 'course.code', 'type' => 'code'],
            ['label' => 'Program Studi', 'field' => 'studyProgram.name'],
            ['label' => 'Kelas', 'field' => 'class_code', 'type' => 'code'],
            ['label' => 'Peserta/Kuota', 'field' => 'active_participants_count', 'type' => 'number'],
            ['label' => 'Ruangan', 'field' => 'room.name'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            ['name' => 'semester_id', 'label' => 'Semester', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => $this->semesterService->all()->pluck('name', 'id')->toArray(), 'placeholder' => 'Pilih semester'],
            ['name' => 'study_program_id', 'label' => 'Program Studi Target', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(), 'placeholder' => 'Pilih prodi target'],
            ['name' => 'class_code', 'label' => 'Kode Kelas', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: A'],
            [
                'name' => 'course_id',
                'label' => 'Mata Kuliah',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->courseService->allForScope($scope, true)->mapWithKeys(fn ($course) => [$course->id => $course->code.' — '.$course->name])->toArray(),
                'placeholder' => 'Pilih mata kuliah aktif',
            ],
            [
                'name' => 'curriculum_id',
                'label' => 'Kurikulum (Opsional)',
                'type' => 'select',
                'col' => 6,
                'options' => $this->curriculumService->allForScope($scope)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Otomatis dari kurikulum prodi',
            ],
            ['name' => 'capacity', 'label' => 'Kuota Kelas', 'type' => 'number', 'col' => 3, 'required' => true, 'min' => 1],
            ['name' => 'class_type_id', 'label' => 'Jenis Kelas', 'type' => 'select', 'col' => 3, 'options' => $this->classTypeService->all()->where('is_active', true)->pluck('name', 'id')->toArray(), 'placeholder' => 'Opsional'],
            ['name' => 'room_id', 'label' => 'Ruangan Utama (Opsional)', 'type' => 'select', 'col' => 3, 'options' => $this->roomService->all()->where('is_active', true)->pluck('name', 'id')->toArray(), 'placeholder' => 'Opsional'],
            ['name' => 'is_active', 'label' => 'Kelas dibuka untuk KRS', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(ClassOfferingRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureProgramInScope((int) $data['study_program_id']);

        $this->classOfferingService->create($data);

        return $this->redirectAfterSave('Penawaran kelas berhasil ditambahkan.');
    }

    public function update(ClassOfferingRequest $request, int $id)
    {
        $this->ensureRecordInScope($this->classOfferingService->find($id));

        $data = $this->validatedData($request);
        $this->ensureProgramInScope((int) $data['study_program_id']);

        $this->classOfferingService->update($id, $data);

        return $this->redirectAfterSave('Penawaran kelas berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureRecordInScope($this->classOfferingService->find($id));

        return parent::destroy($id);
    }

    protected function activeFilters(): array
    {
        return array_filter(
            request()->only(['semester_id', 'study_program_id', 'is_active']),
            fn ($value) => $value !== null && $value !== ''
        );
    }
}
