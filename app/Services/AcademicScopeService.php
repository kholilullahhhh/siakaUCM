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
            'super-admin', 'admin', 'admin-akademik', 'pimpinan' => new AcademicScope(all: true, roleSlug: $role),
            'admin-fakultas' => new AcademicScope(facultyId: $user->faculty_id, roleSlug: $role),
            'admin-prodi' => new AcademicScope(studyProgramId: $user->study_program_id, roleSlug: $role),
            'dosen' => new AcademicScope(
                studyProgramId: $user->lecturerProfile?->study_program_id,
                lecturerId: $user->lecturerProfile?->id,
                roleSlug: $role,
            ),
            'mahasiswa' => new AcademicScope(studentId: $user->studentProfile?->id, roleSlug: $role),
            default => new AcademicScope(roleSlug: $role),
        };
    }
}
