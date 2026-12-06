<?php

namespace App\Services;

use App\Models\BillingType;
use App\Models\Student;
use App\Models\StudentBill;
use App\Repositories\StudentBillRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentBillService extends BaseService
{
    public function __construct(
        StudentBillRepository $repository,
        protected NotificationService $notificationService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function create(array $data, ?int $actorId = null)
    {
        $bill = DB::transaction(function () use ($data) {
            $billingType = BillingType::findOrFail((int) $data['billing_type_id']);

            if (empty($data['amount'])) {
                $data['amount'] = $billingType->default_amount;
            }

            $data['status'] = $data['status'] ?? 'unpaid';

            return parent::create($data);
        });

        $this->notificationService->notifyStudent(
            $bill->student,
            'Tagihan baru',
            'Anda memiliki tagihan '.$bill->billingType->name.'.',
            'bill_created',
            ['student_bill_id' => $bill->id]
        );

        return $bill;
    }

    public function generateForSemester(array $data, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($data) {
            $billingType = BillingType::findOrFail((int) $data['billing_type_id']);

            if (! $billingType->is_active) {
                throw ValidationException::withMessages([
                    'billing_type_id' => 'Jenis tagihan tidak aktif.',
                ]);
            }

            $students = Student::query()
                ->where('status', 'active')
                ->when(! empty($data['study_program_id']), fn ($query) => $query->where('study_program_id', $data['study_program_id']))
                ->orderBy('name')
                ->get();

            $created = 0;

            foreach ($students as $student) {
                $bill = StudentBill::query()->firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'semester_id' => $data['semester_id'],
                        'billing_type_id' => $billingType->id,
                    ],
                    [
                        'amount' => $data['amount'] ?? $billingType->default_amount,
                        'due_date' => $data['due_date'] ?? null,
                        'status' => 'unpaid',
                        'description' => $data['description'] ?? null,
                    ]
                );

                if ($bill->wasRecentlyCreated) {
                    $created++;
                    $this->notificationService->notifyStudent(
                        $student,
                        'Tagihan baru',
                        'Anda memiliki tagihan '.$billingType->name.' untuk semester ini.',
                        'bill_created',
                        ['student_bill_id' => $bill->id]
                    );
                }
            }

            return $created;
        });
    }

    public function update(int $id, array $data)
    {
        $bill = $this->repository->find($id);

        if (($data['status'] ?? null) !== 'waived') {
            unset($data['status']);
        }

        $updated = parent::update($id, $data);

        if ($updated->status !== 'waived') {
            $updated = $this->recalculate($updated);
        }

        return $updated;
    }

    public function recalculate(StudentBill $bill): StudentBill
    {
        if ($bill->status === 'waived') {
            return $bill;
        }

        $verifiedAmount = (float) $bill->payments()->where('status', 'verified')->sum('amount');
        $status = $verifiedAmount <= 0
            ? 'unpaid'
            : ($verifiedAmount >= (float) $bill->amount ? 'paid' : 'partial');

        if ($bill->status !== $status) {
            $bill->update(['status' => $status]);
        }

        return $bill->fresh(['student', 'billingType', 'semester']);
    }

    public function delete(int $id)
    {
        $bill = $this->repository->find($id);

        if ($bill->payments()->exists()) {
            throw ValidationException::withMessages([
                'student_bill' => 'Tagihan tidak dapat dihapus karena sudah memiliki catatan pembayaran.',
            ]);
        }

        return parent::delete($id);
    }
}
