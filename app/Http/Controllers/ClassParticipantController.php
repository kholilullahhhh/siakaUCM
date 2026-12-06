<?php

namespace App\Http\Controllers;

use App\Services\AcademicScopeService;
use App\Services\ClassParticipantService;

class ClassParticipantController extends AcademicMasterController
{
    public function __construct(
        protected ClassParticipantService $classParticipantService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($classParticipantService);
    }

    protected function indexData()
    {
        return $this->classParticipantService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'class-participants';
    }

    protected function pageTitle(): string
    {
        return 'Peserta Kelas';
    }

    protected function pageDescription(): string
    {
        return 'Daftar peserta yang dihasilkan otomatis dari KRS yang disetujui.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Semester', 'field' => 'classOffering.semester.name'],
            ['label' => 'Mata Kuliah', 'field' => 'classOffering.course.name'],
            ['label' => 'Kelas', 'field' => 'classOffering.class_code', 'type' => 'code'],
            ['label' => 'NIM', 'field' => 'student.nim', 'type' => 'code'],
            ['label' => 'Mahasiswa', 'field' => 'student.name'],
            ['label' => 'Program Studi', 'field' => 'student.studyProgram.name'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => ['active' => 'Aktif', 'dropped' => 'Dropped']],
        ];
    }

    protected function fields(): array
    {
        return [];
    }
}
