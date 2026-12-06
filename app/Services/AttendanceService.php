<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ClassParticipant;
use App\Repositories\AttendanceRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService extends BaseService
{
    public function __construct(AttendanceRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function saveForSession(int $sessionId, array $records, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($sessionId, $records, $actorId) {
            $session = AttendanceSession::findOrFail($sessionId);

            if ($session->status !== 'open') {
                throw ValidationException::withMessages([
                    'status' => 'Presensi hanya dapat diinput saat sesi dibuka.',
                ]);
            }

            $participantIds = $this->participantIds($session);
            $saved = 0;

            foreach ($records as $studentId => $record) {
                $studentId = (int) $studentId;

                if (! in_array($studentId, $participantIds, true)) {
                    throw ValidationException::withMessages([
                        "attendances.{$studentId}.status" => 'Mahasiswa bukan peserta aktif kelas ini.',
                    ]);
                }

                $status = $record['status'] ?? 'alpa';

                if (! array_key_exists($status, Attendance::STATUSES)) {
                    throw ValidationException::withMessages([
                        "attendances.{$studentId}.status" => 'Status kehadiran tidak valid.',
                    ]);
                }

                Attendance::query()->updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'status' => $status,
                        'note' => $record['note'] ?? null,
                        'recorded_by' => $actorId,
                    ]
                );

                $saved++;
            }

            return $saved;
        });
    }

    public function correctForSession(int $sessionId, array $records, string $correctionNote, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($sessionId, $records, $correctionNote, $actorId) {
            $session = AttendanceSession::findOrFail($sessionId);

            if ($session->status !== 'closed') {
                throw ValidationException::withMessages([
                    'status' => 'Koreksi hanya dapat dilakukan setelah sesi presensi ditutup.',
                ]);
            }

            $participantIds = $this->participantIds($session);
            $saved = 0;

            foreach ($records as $studentId => $record) {
                $studentId = (int) $studentId;

                if (! in_array($studentId, $participantIds, true)) {
                    throw ValidationException::withMessages([
                        "attendances.{$studentId}.status" => 'Mahasiswa bukan peserta aktif kelas ini.',
                    ]);
                }

                $status = $record['status'] ?? 'alpa';

                if (! array_key_exists($status, Attendance::STATUSES)) {
                    throw ValidationException::withMessages([
                        "attendances.{$studentId}.status" => 'Status kehadiran tidak valid.',
                    ]);
                }

                Attendance::query()->updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'status' => $status,
                        'note' => $record['note'] ?? null,
                        'recorded_by' => $actorId,
                        'corrected_at' => now(),
                        'correction_note' => $correctionNote,
                    ]
                );

                $saved++;
            }

            return $saved;
        });
    }

    public function percentageForStudent(int $classOfferingId, int $studentId): ?float
    {
        $sessions = AttendanceSession::query()
            ->where('class_offering_id', $classOfferingId)
            ->whereIn('status', ['open', 'closed'])
            ->pluck('id');

        if ($sessions->isEmpty()) {
            return null;
        }

        $present = Attendance::query()
            ->whereIn('attendance_session_id', $sessions)
            ->where('student_id', $studentId)
            ->where('status', 'hadir')
            ->count();

        return round(($present / $sessions->count()) * 100, 2);
    }

    protected function participantIds(AttendanceSession $session): array
    {
        return ClassParticipant::query()
            ->where('class_offering_id', $session->class_offering_id)
            ->where('status', 'active')
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
