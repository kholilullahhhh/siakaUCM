<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\CoursePrerequisiteRequest;
use App\Services\AcademicScopeService;
use App\Services\CoursePrerequisiteService;
use App\Services\CourseService;

class CoursePrerequisiteController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected CoursePrerequisiteService $coursePrerequisiteService,
        protected CourseService $courseService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($coursePrerequisiteService);
    }

    protected function indexData()
    {
        return $this->coursePrerequisiteService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'course-prerequisites';
    }

    protected function pageTitle(): string
    {
        return 'Prasyarat Mata Kuliah';
    }

    protected function pageDescription(): string
    {
        return 'Kelola relasi prasyarat antar mata kuliah tanpa membentuk siklus.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Mata Kuliah', 'field' => 'course.name'],
            ['label' => 'Kode', 'field' => 'course.code', 'type' => 'code'],
            ['label' => 'Prasyarat', 'field' => 'prerequisite.name'],
            ['label' => 'Kode Prasyarat', 'field' => 'prerequisite.code', 'type' => 'code'],
            ['label' => 'Nilai Minimal', 'field' => 'minimum_grade'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        $courses = $this->courseService->allForScope($scope, true)
            ->mapWithKeys(fn ($course) => [
                $course->id => $course->code.' — '.$course->name,
            ])
            ->toArray();

        return [
            [
                'name' => 'course_id',
                'label' => 'Mata Kuliah',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $courses,
                'placeholder' => 'Pilih mata kuliah',
            ],
            [
                'name' => 'prerequisite_course_id',
                'label' => 'Mata Kuliah Prasyarat',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $courses,
                'placeholder' => 'Pilih prasyarat',
            ],
            ['name' => 'minimum_grade', 'label' => 'Nilai Minimal', 'type' => 'text', 'col' => 3, 'placeholder' => 'Contoh: C'],
        ];
    }

    public function store(CoursePrerequisiteRequest $request)
    {
        $data = $request->validated();
        $this->ensureRecordInScope($this->courseService->find((int) $data['course_id']));

        $this->coursePrerequisiteService->create($data);

        return $this->redirectAfterSave('Prasyarat mata kuliah berhasil ditambahkan.');
    }

    public function update(CoursePrerequisiteRequest $request, int $id)
    {
        $prerequisite = $this->coursePrerequisiteService->find($id);
        $this->ensureRecordInScope($prerequisite, 'course.study_program_id');

        $data = $request->validated();
        $this->ensureRecordInScope($this->courseService->find((int) $data['course_id']));

        $this->coursePrerequisiteService->update($id, $data);

        return $this->redirectAfterSave('Prasyarat mata kuliah berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $prerequisite = $this->coursePrerequisiteService->find($id);
        $this->ensureRecordInScope($prerequisite, 'course.study_program_id');

        return parent::destroy($id);
    }
}
