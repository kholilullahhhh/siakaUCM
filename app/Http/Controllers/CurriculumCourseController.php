<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\CurriculumCourseRequest;
use App\Services\AcademicScopeService;
use App\Services\CourseService;
use App\Services\CurriculumCourseService;
use App\Services\CurriculumService;
use Illuminate\Foundation\Http\FormRequest;

class CurriculumCourseController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected CurriculumCourseService $curriculumCourseService,
        protected CurriculumService $curriculumService,
        protected CourseService $courseService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($curriculumCourseService);
    }

    protected function validatedData(FormRequest $request): array
    {
        $data = parent::validatedData($request);
        $data['is_required'] = $request->boolean('is_required');

        return $data;
    }

    protected function indexData()
    {
        return $this->curriculumCourseService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'curriculum-courses';
    }

    protected function pageTitle(): string
    {
        return 'Kurikulum Mata Kuliah';
    }

    protected function pageDescription(): string
    {
        return 'Atur mata kuliah yang termasuk dalam setiap kurikulum dan semesternya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kurikulum', 'field' => 'curriculum.name'],
            ['label' => 'Program Studi', 'field' => 'curriculum.studyProgram.name'],
            ['label' => 'Mata Kuliah', 'field' => 'course.name'],
            ['label' => 'Kode', 'field' => 'course.code', 'type' => 'code'],
            ['label' => 'SKS', 'field' => 'course.sks', 'type' => 'number'],
            ['label' => 'Semester', 'field' => 'semester_no', 'type' => 'number'],
            ['label' => 'Wajib', 'field' => 'is_required', 'type' => 'boolean'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        $curriculums = $this->curriculumService->allForScope($scope)
            ->mapWithKeys(fn ($curriculum) => [
                $curriculum->id => $curriculum->name.' — '.($curriculum->studyProgram?->name ?? '-'),
            ])
            ->toArray();

        $courses = $this->courseService->allForScope($scope, true)
            ->mapWithKeys(fn ($course) => [
                $course->id => $course->code.' — '.$course->name.' ('.$course->sks.' SKS)',
            ])
            ->toArray();

        return [
            [
                'name' => 'curriculum_id',
                'label' => 'Kurikulum',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $curriculums,
                'placeholder' => 'Pilih kurikulum',
            ],
            [
                'name' => 'course_id',
                'label' => 'Mata Kuliah',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $courses,
                'placeholder' => 'Pilih mata kuliah',
            ],
            ['name' => 'semester_no', 'label' => 'Semester', 'type' => 'number', 'col' => 3, 'required' => true, 'min' => 1, 'max' => 8],
            ['name' => 'is_required', 'label' => 'Mata kuliah wajib', 'type' => 'checkbox', 'default' => true],
            ['name' => 'is_active', 'label' => 'Aktifkan pada kurikulum', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(CurriculumCourseRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->curriculumService->find((int) $data['curriculum_id']));

        $this->curriculumCourseService->create($data);

        return $this->redirectAfterSave('Mata kuliah kurikulum berhasil ditambahkan.');
    }

    public function update(CurriculumCourseRequest $request, int $id)
    {
        $curriculumCourse = $this->curriculumCourseService->find($id);
        $this->ensureRecordInScope($curriculumCourse, 'curriculum.study_program_id');

        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->curriculumService->find((int) $data['curriculum_id']));

        $this->curriculumCourseService->update($id, $data);

        return $this->redirectAfterSave('Mata kuliah kurikulum berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $curriculumCourse = $this->curriculumCourseService->find($id);
        $this->ensureRecordInScope($curriculumCourse, 'curriculum.study_program_id');

        return parent::destroy($id);
    }
}
