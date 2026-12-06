<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\CurriculumRequest;
use App\Services\AcademicScopeService;
use App\Services\AcademicYearService;
use App\Services\CurriculumService;
use App\Services\StudyProgramService;

class CurriculumController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected CurriculumService $curriculumService,
        protected StudyProgramService $studyProgramService,
        protected AcademicYearService $academicYearService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($curriculumService);
    }

    protected function indexData()
    {
        return $this->curriculumService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'curriculums';
    }

    protected function pageTitle(): string
    {
        return 'Kurikulum';
    }

    protected function pageDescription(): string
    {
        return 'Kelola kurikulum program studi dan tentukan kurikulum yang aktif.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama Kurikulum', 'field' => 'name'],
            ['label' => 'Program Studi', 'field' => 'studyProgram.name'],
            ['label' => 'Tahun Akademik', 'field' => 'academicYear.code'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih program studi',
            ],
            [
                'name' => 'academic_year_id',
                'label' => 'Tahun Akademik',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->academicYearService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih tahun akademik',
            ],
            ['name' => 'code', 'label' => 'Kode Kurikulum', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: KUR-TI-2025'],
            ['name' => 'name', 'label' => 'Nama Kurikulum', 'type' => 'text', 'col' => 8, 'required' => true, 'placeholder' => 'Contoh: Kurikulum Teknik Informatika 2025'],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Jadikan kurikulum aktif', 'type' => 'checkbox', 'help' => 'Hanya satu kurikulum yang dapat aktif per program studi.'],
        ];
    }

    public function store(CurriculumRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureProgramInScope((int) $data['study_program_id']);

        $this->curriculumService->create($data);

        return $this->redirectAfterSave('Kurikulum berhasil ditambahkan.');
    }

    public function update(CurriculumRequest $request, int $id)
    {
        $curriculum = $this->curriculumService->find($id);
        $this->ensureRecordInScope($curriculum);

        $data = $this->validatedData($request);
        $this->ensureProgramInScope((int) $data['study_program_id']);

        $this->curriculumService->update($id, $data);

        return $this->redirectAfterSave('Kurikulum berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureRecordInScope($this->curriculumService->find($id));

        return parent::destroy($id);
    }
}
