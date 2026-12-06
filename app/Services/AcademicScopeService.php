<?php

namespace App\Services;

use App\Models\User;
use App\Support\AcademicScope;

class AcademicScopeService
{
    public function for(User $user): AcademicScope
    {
        $role = $user->role?->slug;

        return match ($role) {
            'super-admin', 'admin', 'admin-akademik', 'pimpinan' => new AcademicScope(all: true),
            'admin-fakultas' => new AcademicScope(facultyId: $user->faculty_id),
            'admin-prodi' => new AcademicScope(studyProgramId: $user->study_program_id),
            'dosen' => new AcademicScope(lecturerId: $user->lecturerProfile?->id),
            'mahasiswa' => new AcademicScope(studentId: $user->studentProfile?->id),
            default => new AcademicScope,
        };
    }
}
