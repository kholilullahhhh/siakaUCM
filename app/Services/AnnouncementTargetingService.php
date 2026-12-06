<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementTargetingService
{
    public function userIdsFor(Announcement $announcement): array
    {
        if ($announcement->audience_scope === 'all') {
            return User::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $ids = collect();

        foreach ($announcement->targets as $target) {
            $query = User::query();

            match ($target->target_type) {
                'role' => $query->where('role_id', $target->target_id),
                'user' => $query->whereKey($target->target_id),
                'faculty' => $query->where(function ($builder) use ($target) {
                    $builder->where('faculty_id', $target->target_id)
                        ->orWhereHas('studyProgram', fn ($program) => $program->whereKey($target->target_id))
                        ->orWhereHas('studentProfile.studyProgram', fn ($program) => $program->whereKey($target->target_id))
                        ->orWhereHas('lecturerProfile.studyProgram', fn ($program) => $program->whereKey($target->target_id));
                }),
                'study_program' => $query->where(function ($builder) use ($target) {
                    $builder->where('study_program_id', $target->target_id)
                        ->orWhereHas('studentProfile', fn ($student) => $student->where('study_program_id', $target->target_id))
                        ->orWhereHas('lecturerProfile', fn ($lecturer) => $lecturer->where('study_program_id', $target->target_id));
                }),
                'cohort' => $query->whereHas('studentProfile', fn ($student) => $student->where('entry_year', $target->target_id)),
                default => $query->whereRaw('1 = 0'),
            };

            $ids = $ids->merge($query->pluck('id'));
        }

        return $ids->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
