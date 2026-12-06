<?php

namespace App\Http\Controllers\Concerns;

use App\Services\AcademicScopeService;
use App\Support\AcademicScope;

trait EnforcesAcademicScope
{
    protected function academicScope(): AcademicScope
    {
        return app(AcademicScopeService::class)->for(auth()->user());
    }

    protected function ensureProgramInScope(?int $studyProgramId): void
    {
        $scope = $this->academicScope();

        if ($scope->all) {
            return;
        }

        if ($scope->studyProgramId !== null
            && $studyProgramId !== null
            && (int) $scope->studyProgramId === (int) $studyProgramId) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke data program studi ini.');
    }

    protected function ensureRecordInScope(object $record, string $programAttribute = 'study_program_id'): void
    {
        $this->ensureProgramInScope(data_get($record, $programAttribute));
    }
}
