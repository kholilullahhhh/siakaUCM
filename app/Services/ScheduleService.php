<?php

namespace App\Services;

use App\Models\ClassOffering;
use App\Repositories\ScheduleRepository;
use App\Support\AcademicScope;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ScheduleService extends BaseService
{
    public function __construct(ScheduleRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $data = $this->normalize($data);
        $this->validateSchedule($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $data = $this->normalize($data);
        $this->validateSchedule($data, $id);

        return parent::update($id, $data);
    }

    protected function normalize(array $data): array
    {
        $data['start_time'] = Carbon::parse($data['start_time'])->format('H:i:s');
        $data['end_time'] = Carbon::parse($data['end_time'])->format('H:i:s');

        return $data;
    }

    protected function validateSchedule(array $data, ?int $ignoreId = null): void
    {
        if ($data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'Waktu selesai harus setelah waktu mulai.',
            ]);
        }

        if (empty($data['is_active'])) {
            return;
        }

        $dayOfWeek = (int) $data['day_of_week'];
        $start = $data['start_time'];
        $end = $data['end_time'];

        if ($this->repository->hasOverlappingRoom((int) $data['room_id'], $dayOfWeek, $start, $end, $ignoreId)) {
            throw ValidationException::withMessages([
                'room_id' => 'Ruangan sudah digunakan pada waktu tersebut.',
            ]);
        }

        if ($this->repository->hasOverlappingOffering((int) $data['class_offering_id'], $dayOfWeek, $start, $end, $ignoreId)) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Kelas ini sudah memiliki jadwal yang bentrok pada waktu tersebut.',
            ]);
        }

        $lecturerIds = ClassOffering::findOrFail((int) $data['class_offering_id'])
            ->teachingAssignments()
            ->where('is_active', true)
            ->pluck('lecturer_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($this->repository->hasOverlappingLecturer($lecturerIds, $dayOfWeek, $start, $end, $ignoreId)) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Dosen pengampu sudah memiliki jadwal lain yang bentrok pada waktu tersebut.',
            ]);
        }
    }
}
