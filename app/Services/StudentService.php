<?php

namespace App\Services;

use App\Repositories\StudentAcademicHistoryRepository;
use App\Repositories\StudentRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;

class StudentService extends BaseService
{
    public function __construct(
        StudentRepository $repository,
        protected StudentAcademicHistoryRepository $historyRepository
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $data['status'] = $data['status'] ?? 'active';

            $student = $this->repository->create($data);

            $this->recordHistory($student, 'Pencatatan awal mahasiswa.');

            return $student;
        });
    }

    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $student = $this->repository->find($id);

            $previousStatus = $student->status;
            $previousProgram = $student->study_program_id;

            $student = $this->repository->update($id, $data);

            if ($student->status !== $previousStatus || $student->study_program_id !== $previousProgram) {
                $this->recordHistory($student, 'Perubahan status atau program studi mahasiswa.');
            }

            return $student;
        });
    }

    protected function recordHistory(object $student, string $notes): void
    {
        $this->historyRepository->create([
            'student_id' => $student->id,
            'study_program_id' => $student->study_program_id,
            'academic_year_id' => null,
            'semester_id' => null,
            'status' => $student->status,
            'decision_number' => null,
            'notes' => $notes,
            'effective_date' => now()->toDateString(),
            'created_by' => auth()->id(),
        ]);
    }
}
