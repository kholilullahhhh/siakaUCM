<?php

namespace App\Services;

use App\Models\Semester;
use App\Models\Student;
use App\Repositories\StudentRegistrationRepository;
use App\Support\AcademicScope;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentRegistrationService extends BaseService
{
    public function __construct(
        StudentRegistrationRepository $repository,
        protected FinanceEligibilityService $financeEligibilityService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function create(array $data)
    {
        $student = Student::findOrFail((int) $data['student_id']);
        $semester = Semester::findOrFail((int) $data['semester_id']);

        $this->assertStudentActive($student);
        $this->assertRegistrationPeriodOpen($semester);
        $this->financeEligibilityService->assertNoOutstandingBills($student->id, $semester->id);

        $data['status'] = 'draft';
        $data['registered_at'] = null;
        $data['verified_by'] = null;
        $data['verified_at'] = null;

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $registration = $this->repository->find($id);

        if (! in_array($registration->status, ['draft', 'rejected'], true)
            && ((isset($data['student_id']) && (int) $data['student_id'] !== (int) $registration->student_id)
                || (isset($data['semester_id']) && (int) $data['semester_id'] !== (int) $registration->semester_id))) {
            throw ValidationException::withMessages([
                'student_id' => 'Mahasiswa/semester tidak dapat diubah setelah registrasi diajukan atau disetujui.',
            ]);
        }

        unset($data['status'], $data['registered_at'], $data['verified_by'], $data['verified_at']);

        return parent::update($id, $data);
    }

    public function submit(int $id)
    {
        return DB::transaction(function () use ($id) {
            $registration = $this->repository->find($id);

            if (! in_array($registration->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Registrasi yang sudah diajukan atau disetujui tidak dapat diajukan ulang.',
                ]);
            }

            $this->assertStudentActive($registration->student);
            $this->assertRegistrationPeriodOpen($registration->semester);
            $this->financeEligibilityService->assertNoOutstandingBills($registration->student_id, $registration->semester_id);

            $registration->update([
                'status' => 'submitted',
                'registered_at' => now(),
                'verified_by' => null,
                'verified_at' => null,
            ]);

            app(NotificationService::class)->notifyStudent(
                $registration->student,
                'Registrasi diajukan',
                'Registrasi semester Anda telah diajukan dan menunggu pemeriksaan.',
                'registration_submitted',
                ['student_registration_id' => $registration->id]
            );

            return $registration->fresh(['student', 'semester']);
        });
    }

    public function approve(int $id, ?int $actorId = null)
    {
        return DB::transaction(function () use ($id, $actorId) {
            $registration = $this->repository->find($id);

            if ($registration->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya registrasi yang sudah diajukan yang dapat disetujui.',
                ]);
            }

            $registration->update([
                'status' => 'approved',
                'registered_at' => $registration->registered_at ?? now(),
                'verified_by' => $actorId,
                'verified_at' => now(),
            ]);

            app(NotificationService::class)->notifyStudent(
                $registration->student,
                'Registrasi disetujui',
                'Registrasi semester Anda telah disetujui.',
                'registration_approved',
                ['student_registration_id' => $registration->id]
            );

            return $registration->fresh(['student', 'semester']);
        });
    }

    public function reject(int $id, ?string $notes, ?int $actorId = null)
    {
        return DB::transaction(function () use ($id, $notes, $actorId) {
            $registration = $this->repository->find($id);

            if ($registration->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya registrasi yang sudah diajukan yang dapat ditolak.',
                ]);
            }

            $registration->update([
                'status' => 'rejected',
                'notes' => $notes,
                'verified_by' => $actorId,
                'verified_at' => now(),
            ]);

            app(NotificationService::class)->notifyStudent(
                $registration->student,
                'Registrasi ditolak',
                'Registrasi semester Anda ditolak: '.$notes,
                'registration_rejected',
                ['student_registration_id' => $registration->id]
            );

            return $registration->fresh(['student', 'semester']);
        });
    }

    public function delete(int $id)
    {
        $registration = $this->repository->find($id);

        if (! in_array($registration->status, ['draft', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'registration' => 'Registrasi yang sudah diajukan atau disetujui tidak dapat dihapus.',
            ]);
        }

        return parent::delete($id);
    }

    protected function assertStudentActive(Student $student): void
    {
        if ($student->status !== 'active') {
            throw ValidationException::withMessages([
                'student_id' => 'Registrasi hanya dapat dilakukan oleh mahasiswa berstatus aktif.',
            ]);
        }
    }

    protected function assertRegistrationPeriodOpen(Semester $semester): void
    {
        $today = Carbon::today();

        if ($semester->registration_start && $today->lt(Carbon::parse($semester->registration_start)->startOfDay())) {
            throw ValidationException::withMessages([
                'semester_id' => 'Periode registrasi untuk semester ini belum dibuka.',
            ]);
        }

        if ($semester->registration_end && $today->gt(Carbon::parse($semester->registration_end)->endOfDay())) {
            throw ValidationException::withMessages([
                'semester_id' => 'Periode registrasi untuk semester ini sudah ditutup.',
            ]);
        }
    }
}
