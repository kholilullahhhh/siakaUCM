<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CoursePrerequisite;
use App\Repositories\CoursePrerequisiteRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class CoursePrerequisiteService extends BaseService
{
    public function __construct(CoursePrerequisiteRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $this->validateRelation($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $this->validateRelation($data, $id);

        return parent::update($id, $data);
    }

    protected function validateRelation(array $data, ?int $ignoreId = null): void
    {
        $courseId = (int) $data['course_id'];
        $prerequisiteId = (int) $data['prerequisite_course_id'];

        if ($courseId === $prerequisiteId) {
            throw ValidationException::withMessages([
                'prerequisite_course_id' => 'Mata kuliah tidak boleh menjadi prasyarat bagi dirinya sendiri.',
            ]);
        }

        $course = Course::findOrFail($courseId);
        $prerequisite = Course::findOrFail($prerequisiteId);

        if ($course->study_program_id !== null
            && $prerequisite->study_program_id !== null
            && (int) $course->study_program_id !== (int) $prerequisite->study_program_id) {
            throw ValidationException::withMessages([
                'prerequisite_course_id' => 'Mata kuliah prasyarat harus berasal dari program studi yang sama atau merupakan mata kuliah universitas.',
            ]);
        }

        if ($this->createsCycle($courseId, $prerequisiteId, $ignoreId)) {
            throw ValidationException::withMessages([
                'prerequisite_course_id' => 'Relasi prasyarat ini akan membentuk siklus mata kuliah.',
            ]);
        }
    }

    protected function createsCycle(int $courseId, int $prerequisiteId, ?int $ignoreId = null): bool
    {
        $visited = [];
        $stack = [$prerequisiteId];

        while ($stack !== []) {
            $current = array_pop($stack);

            if ($current === $courseId) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            $nextQuery = CoursePrerequisite::query()->where('course_id', $current);

            if ($ignoreId !== null) {
                $nextQuery->whereKeyNot($ignoreId);
            }

            foreach ($nextQuery->pluck('prerequisite_course_id')->all() as $next) {
                $stack[] = (int) $next;
            }
        }

        return false;
    }
}
