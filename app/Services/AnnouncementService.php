<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Faculty;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\User;
use App\Repositories\AnnouncementRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AnnouncementService extends BaseService
{
    public function __construct(
        AnnouncementRepository $repository,
        protected AnnouncementTargetingService $targetingService,
        protected NotificationService $notificationService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function visibleFor(User $user)
    {
        return $this->repository->visibleFor($user);
    }

    public function create(array $data, array $targets = [], ?int $actorId = null)
    {
        $announcement = DB::transaction(function () use ($data, $targets, $actorId) {
            $data['slug'] = $this->uniqueSlug($data['title'] ?? 'pengumuman');
            $data['created_by'] = $actorId;
            $data['audience_scope'] = $data['audience_scope'] ?? 'all';

            $this->validateTargets($data['audience_scope'], $targets);

            $announcement = parent::create($data);
            $this->syncTargets($announcement, $data['audience_scope'], $targets);

            return $announcement->fresh(['targets']);
        });

        if ($announcement->isCurrentlyVisible()) {
            $this->notificationService->notifyMany(
                $this->targetingService->userIdsFor($announcement),
                'Pengumuman baru',
                $announcement->title,
                'announcement',
                ['announcement_id' => $announcement->id]
            );
        }

        return $announcement;
    }

    public function update(int $id, array $data, array $targets = [])
    {
        return DB::transaction(function () use ($id, $data, $targets) {
            $announcement = $this->repository->find($id);
            $data['audience_scope'] = $data['audience_scope'] ?? $announcement->audience_scope;
            $this->validateTargets($data['audience_scope'], $targets);

            unset($data['slug']);
            $announcement->update($data);
            $this->syncTargets($announcement, $data['audience_scope'], $targets);

            return $announcement->fresh(['targets']);
        });
    }

    public function markRead(Announcement $announcement, User $user): void
    {
        $announcement->reads()->updateOrCreate(
            ['user_id' => $user->id],
            ['read_at' => now()]
        );
    }

    protected function syncTargets(Announcement $announcement, string $scope, array $targets): void
    {
        $announcement->targets()->delete();

        if ($scope === 'all') {
            return;
        }

        $rows = collect($targets)
            ->map(fn ($targetId) => [
                'target_type' => $scope,
                'target_id' => (int) $targetId,
            ])
            ->unique()
            ->values();

        foreach ($rows as $row) {
            $announcement->targets()->create($row);
        }
    }

    protected function validateTargets(string $scope, array $targets): void
    {
        if ($scope === 'all') {
            return;
        }

        if ($targets === []) {
            throw ValidationException::withMessages([
                'target_ids' => 'Target pengumuman wajib dipilih untuk audiens ini.',
            ]);
        }

        $exists = match ($scope) {
            'role' => Role::whereIn('id', $targets)->count() === count(array_unique($targets)),
            'faculty' => Faculty::whereIn('id', $targets)->count() === count(array_unique($targets)),
            'study_program' => StudyProgram::whereIn('id', $targets)->count() === count(array_unique($targets)),
            'user' => User::whereIn('id', $targets)->count() === count(array_unique($targets)),
            'cohort' => collect($targets)->every(fn ($year) => is_numeric($year) && (int) $year >= 1900 && (int) $year <= 2100),
            default => false,
        };

        if (! $exists) {
            throw ValidationException::withMessages([
                'target_ids' => 'Satu atau lebih target pengumuman tidak valid.',
            ]);
        }
    }

    protected function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'pengumuman';
        $slug = $base;
        $suffix = 1;

        while (Announcement::withTrashed()->where('slug', $slug)->exists()) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
