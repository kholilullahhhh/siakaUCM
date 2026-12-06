<?php

namespace App\Services;

use App\Repositories\AttendanceSessionRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceSessionService extends BaseService
{
    public function __construct(AttendanceSessionRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $data['status'] = 'scheduled';
        $data['opened_by'] = null;
        $data['closed_by'] = null;

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        unset($data['status'], $data['opened_by'], $data['closed_by']);

        return parent::update($id, $data);
    }

    public function open(int $id, ?int $actorId = null)
    {
        return DB::transaction(function () use ($id, $actorId) {
            $session = $this->repository->find($id);

            if ($session->status !== 'scheduled') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya sesi terjadwal yang dapat dibuka.',
                ]);
            }

            $session->update([
                'status' => 'open',
                'opened_by' => $actorId,
            ]);

            return $session->fresh();
        });
    }

    public function close(int $id, ?int $actorId = null)
    {
        return DB::transaction(function () use ($id, $actorId) {
            $session = $this->repository->find($id);

            if ($session->status === 'closed') {
                throw ValidationException::withMessages([
                    'status' => 'Sesi presensi sudah ditutup.',
                ]);
            }

            $session->update([
                'status' => 'closed',
                'closed_by' => $actorId,
            ]);

            return $session->fresh();
        });
    }

    public function delete(int $id)
    {
        $session = $this->repository->find($id);

        if ($session->attendances()->exists()) {
            throw ValidationException::withMessages([
                'attendance_session' => 'Sesi presensi tidak dapat dihapus karena sudah memiliki catatan kehadiran.',
            ]);
        }

        return parent::delete($id);
    }
}
