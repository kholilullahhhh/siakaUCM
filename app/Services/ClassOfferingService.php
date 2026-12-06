<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Room;
use App\Repositories\ClassOfferingRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class ClassOfferingService extends BaseService
{
    public function __construct(ClassOfferingRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function create(array $data)
    {
        $this->validateOffering($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $this->validateOffering($data);

        return parent::update($id, $data);
    }

    public function delete(int $id)
    {
        $offering = $this->repository->find($id);

        if ($offering->schedules()->exists()) {
            throw ValidationException::withMessages([
                'class_offering' => 'Kelas tidak dapat dihapus karena masih memiliki jadwal.',
            ]);
        }

        if ($offering->teachingAssignments()->exists()) {
            throw ValidationException::withMessages([
                'class_offering' => 'Kelas tidak dapat dihapus karena masih memiliki dosen pengampu.',
            ]);
        }

        if ($offering->participants()->exists()) {
            throw ValidationException::withMessages([
                'class_offering' => 'Kelas tidak dapat dihapus karena masih memiliki peserta.',
            ]);
        }

        if ($offering->studyPlanDetails()->exists()) {
            throw ValidationException::withMessages([
                'class_offering' => 'Kelas tidak dapat dihapus karena masih dipilih dalam KRS.',
            ]);
        }

        return parent::delete($id);
    }

    protected function validateOffering(array $data): void
    {
        $course = Course::findOrFail((int) $data['course_id']);
        $studyProgramId = (int) $data['study_program_id'];

        if (! $course->is_active) {
            throw ValidationException::withMessages([
                'course_id' => 'Mata kuliah nonaktif tidak dapat ditawarkan.',
            ]);
        }

        if ($course->study_program_id !== null && (int) $course->study_program_id !== $studyProgramId) {
            throw ValidationException::withMessages([
                'course_id' => 'Mata kuliah harus berasal dari program studi target atau merupakan mata kuliah universitas.',
            ]);
        }

        if (! empty($data['curriculum_id'])) {
            $curriculum = Curriculum::findOrFail((int) $data['curriculum_id']);

            if ((int) $curriculum->study_program_id !== $studyProgramId) {
                throw ValidationException::withMessages([
                    'curriculum_id' => 'Kurikulum harus berasal dari program studi target.',
                ]);
            }

            $attached = CurriculumCourse::query()
                ->where('curriculum_id', $curriculum->id)
                ->where('course_id', $course->id)
                ->where('is_active', true)
                ->exists();

            if (! $attached) {
                throw ValidationException::withMessages([
                    'course_id' => 'Mata kuliah belum terhubung dengan kurikulum yang dipilih.',
                ]);
            }
        } else {
            $attached = CurriculumCourse::query()
                ->where('course_id', $course->id)
                ->where('is_active', true)
                ->whereHas('curriculum', fn ($curriculum) => $curriculum->where('study_program_id', $studyProgramId))
                ->exists();

            if (! $attached) {
                throw ValidationException::withMessages([
                    'course_id' => 'Mata kuliah belum terhubung dengan kurikulum program studi target.',
                ]);
            }
        }

        if (! empty($data['room_id'])) {
            $room = Room::findOrFail((int) $data['room_id']);

            if (! $room->is_active) {
                throw ValidationException::withMessages([
                    'room_id' => 'Ruangan yang dipilih tidak aktif.',
                ]);
            }

            if ((int) $data['capacity'] > (int) $room->capacity) {
                throw ValidationException::withMessages([
                    'capacity' => 'Kapasitas kelas tidak boleh melebihi kapasitas ruangan.',
                ]);
            }
        }
    }
}
