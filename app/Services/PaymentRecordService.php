<?php

namespace App\Services;

use App\Models\PaymentRecord;
use App\Models\StudentBill;
use App\Repositories\PaymentRecordRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentRecordService extends BaseService
{
    public function __construct(
        PaymentRecordRepository $repository,
        protected StudentBillService $studentBillService,
        protected NotificationService $notificationService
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
            $bill = StudentBill::lockForUpdate()->findOrFail((int) $data['student_bill_id']);

            if ($bill->status === 'waived') {
                throw ValidationException::withMessages([
                    'student_bill_id' => 'Tagihan yang dibebaskan tidak dapat dibayar.',
                ]);
            }

            $verifiedAmount = (float) $bill->payments()->where('status', 'verified')->sum('amount');
            $outstanding = (float) $bill->amount - $verifiedAmount;

            if ($outstanding <= 0) {
                throw ValidationException::withMessages([
                    'student_bill_id' => 'Tagihan ini sudah lunas.',
                ]);
            }

            if ((float) $data['amount'] > $outstanding) {
                throw ValidationException::withMessages([
                    'amount' => 'Jumlah pembayaran melebihi sisa tagihan.',
                ]);
            }

            $data['status'] = 'pending';
            $data['verified_by'] = null;
            $data['verified_at'] = null;
            $data['notes'] = $data['notes'] ?? null;

            return parent::create($data);
        });
    }

    public function verify(int $id, ?int $actorId = null)
    {
        $payment = DB::transaction(function () use ($id, $actorId) {
            $payment = PaymentRecord::lockForUpdate()->findOrFail($id);

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pembayaran pending yang dapat diverifikasi.',
                ]);
            }

            $payment->update([
                'status' => 'verified',
                'verified_by' => $actorId,
                'verified_at' => now(),
            ]);

            $this->studentBillService->recalculate($payment->studentBill);

            return $payment->fresh(['studentBill.student']);
        });

        $this->notificationService->notifyStudent(
            $payment->studentBill->student,
            'Pembayaran terverifikasi',
            'Pembayaran Anda telah terverifikasi.',
            'payment_verified',
            ['payment_record_id' => $payment->id, 'student_bill_id' => $payment->studentBill->id]
        );

        return $payment;
    }

    public function reject(int $id, string $notes, ?int $actorId = null)
    {
        $payment = DB::transaction(function () use ($id, $notes, $actorId) {
            $payment = PaymentRecord::lockForUpdate()->findOrFail($id);

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pembayaran pending yang dapat ditolak.',
                ]);
            }

            $payment->update([
                'status' => 'rejected',
                'verified_by' => $actorId,
                'verified_at' => now(),
                'notes' => $notes,
            ]);

            return $payment->fresh(['studentBill.student']);
        });

        $this->notificationService->notifyStudent(
            $payment->studentBill->student,
            'Pembayaran ditolak',
            'Pembayaran Anda ditolak: '.$notes,
            'payment_rejected',
            ['payment_record_id' => $payment->id, 'student_bill_id' => $payment->studentBill->id]
        );

        return $payment;
    }

    public function delete(int $id)
    {
        $payment = $this->repository->find($id);

        if ($payment->status === 'verified') {
            throw ValidationException::withMessages([
                'payment_record' => 'Pembayaran terverifikasi tidak dapat dihapus.',
            ]);
        }

        return parent::delete($id);
    }
}
