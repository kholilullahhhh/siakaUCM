<?php

namespace App\Repositories;

use App\Contracts\Repositories\AnnouncementRepository as AnnouncementRepositoryContract;
use App\Models\Announcement;
use App\Models\User;
use App\Support\AcademicScope;

class AnnouncementRepository extends BaseRepository implements AnnouncementRepositoryContract
{
    public function __construct(Announcement $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['targets', 'createdBy'])
            ->withCount('reads')
            ->orderByDesc('publish_start')
            ->orderByDesc('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->all();
    }

    public function visibleFor(User $user)
    {
        $now = now();

        return $this->model->newQuery()
            ->with(['targets', 'createdBy'])
            ->withCount('reads')
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('publish_start')->orWhere('publish_start', '<=', $now))
            ->where(fn ($query) => $query->whereNull('publish_end')->orWhere('publish_end', '>=', $now))
            ->where(function ($query) use ($user) {
                $query->where('audience_scope', 'all')
                    ->orWhereHas('targets', function ($target) use ($user) {
                        $target->where(function ($builder) use ($user) {
                            $builder->where(fn ($q) => $q->where('target_type', 'user')->where('target_id', $user->id));

                            if ($user->role_id) {
                                $builder->orWhere(fn ($q) => $q->where('target_type', 'role')->where('target_id', $user->role_id));
                            }

                            $facultyIds = array_filter([
                                $user->faculty_id,
                                $user->studyProgram?->faculty_id,
                                $user->studentProfile?->studyProgram?->faculty_id,
                                $user->lecturerProfile?->studyProgram?->faculty_id,
                            ]);

                            foreach (array_unique($facultyIds) as $facultyId) {
                                $builder->orWhere(fn ($q) => $q->where('target_type', 'faculty')->where('target_id', $facultyId));
                            }

                            $programIds = array_filter([
                                $user->study_program_id,
                                $user->studentProfile?->study_program_id,
                                $user->lecturerProfile?->study_program_id,
                            ]);

                            foreach (array_unique($programIds) as $programId) {
                                $builder->orWhere(fn ($q) => $q->where('target_type', 'study_program')->where('target_id', $programId));
                            }

                            if ($user->studentProfile?->entry_year) {
                                $builder->orWhere(fn ($q) => $q->where('target_type', 'cohort')->where('target_id', $user->studentProfile->entry_year));
                            }
                        });
                    });
            })
            ->orderByDesc('publish_start')
            ->orderByDesc('id')
            ->get();
    }
}
