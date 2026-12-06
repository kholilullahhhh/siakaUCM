<?php

namespace App\Support;

final class AcademicScope
{
    public function __construct(
        public readonly bool $all = false,
        public readonly ?int $facultyId = null,
        public readonly ?int $studyProgramId = null,
        public readonly ?int $lecturerId = null,
        public readonly ?int $studentId = null,
        public readonly ?string $roleSlug = null,
    ) {}

    public function hasAcademicScope(): bool
    {
        return $this->all
            || $this->facultyId !== null
            || $this->studyProgramId !== null
            || $this->lecturerId !== null
            || $this->studentId !== null;
    }
}
