<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRecordRequest;
use App\Models\PaymentRecord;
use App\Models\StudentBill;
use App\Services\AcademicScopeService;
use App\Services\FileUploadService;
use App\Services\PaymentRecordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentRecordController extends Controller
{
    public function __construct(
        protected PaymentRecordService $paymentService,
        protected FileUploadService $fileUploadService,
        protected AcademicScopeService $scopeService
    ) {}

    public function index()
    {
        $filters = [
            'status' => request('status'),
            'student_bill_id' => request('student_bill_id'),
        ];

        return view('pages.operations.payment-records-index', [
            'title' => 'Pembayaran',
            'data' => $this->paymentService->allForScope(
                $this->scopeService->for(auth()->user()),
                array_filter($filters, fn ($value) => $value !== null && $value !== '')
            ),
            'filterValues' => $filters,
            'canVerify' => $this->canVerify(),
        ]);
    }

    public function create(Request $request)
    {
        $bill = null;

        if ($request->filled('student_bill_id')) {
            $bill = StudentBill::with(['student', 'billingType', 'semester'])->findOrFail((int) $request->input('student_bill_id'));
            $this->ensureBillVisible($bill);
        }

        return view('pages.operations.payment-record-form', [
            'title' => 'Pembayaran',
            'bill' => $bill,
            'bills' => $bill ? collect([$bill]) : $this->payableBills(),
        ]);
    }

    public function store(PaymentRecordRequest $request)
    {
        $data = $request->validated();
        $bill = StudentBill::with('student')->findOrFail((int) $data['student_bill_id']);
        $this->ensureBillVisible($bill);
        $this->ensureCanPay($bill);

        unset($data['proof']);

        if ($request->hasFile('proof')) {
            $data['proof_path'] = $this->fileUploadService->upload(
                $request->file('proof'),
                'payment-proofs',
                'local'
            )->path;
        }

        try {
            $this->paymentService->create($data);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('payment-records.index')
            ->with('success', 'Pembayaran berhasil dicatat dan menunggu verifikasi.');
    }

    public function verify(int $id)
    {
        $payment = $this->paymentService->find($id);
        $this->ensureBillVisible($payment->studentBill);
        $this->ensureCanVerify();

        try {
            $this->paymentService->verify($id, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ], [
            'notes.required' => 'Alasan penolakan pembayaran wajib diisi.',
        ]);

        $payment = $this->paymentService->find($id);
        $this->ensureBillVisible($payment->studentBill);
        $this->ensureCanVerify();

        try {
            $this->paymentService->reject($id, $request->input('notes'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Pembayaran berhasil ditolak.');
    }

    public function destroy(int $id)
    {
        $payment = $this->paymentService->find($id);
        $this->ensureBillVisible($payment->studentBill);
        $this->ensureCanVerify();

        try {
            $this->paymentService->delete($id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        if ($payment->proof_path && Storage::disk('local')->exists($payment->proof_path)) {
            Storage::disk('local')->delete($payment->proof_path);
        }

        return back()->with('success', 'Pembayaran berhasil dihapus.');
    }

    public function proof(int $id)
    {
        $payment = $this->paymentService->find($id);
        $this->ensureBillVisible($payment->studentBill);
        $this->ensureCanViewProof($payment);

        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path);
    }

    protected function payableBills()
    {
        $scope = $this->scopeService->for(auth()->user());
        $bills = StudentBill::query()->with(['student', 'billingType', 'semester']);

        if ($scope->studentId !== null) {
            $bills->where('student_id', $scope->studentId);
        } elseif ($scope->studyProgramId !== null) {
            $bills->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
        } elseif ($scope->facultyId !== null) {
            $bills->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
        }

        return $bills->orderByDesc('semester_id')->get();
    }

    protected function ensureBillVisible(StudentBill $bill): void
    {
        $scope = $this->scopeService->for(auth()->user());
        $role = auth()->user()->role?->slug;

        if ($scope->all || $role === 'admin-keuangan') {
            return;
        }

        if ($scope->studentId !== null && (int) $bill->student_id === (int) $scope->studentId) {
            return;
        }

        if ($scope->studyProgramId !== null && (int) $bill->student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = $bill->student->studyProgram?->faculty_id;

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke tagihan ini.');
    }

    protected function ensureCanPay(StudentBill $bill): void
    {
        $role = auth()->user()->role?->slug;
        $scope = $this->scopeService->for(auth()->user());

        if ($role === 'mahasiswa') {
            if ((int) $scope->studentId === (int) $bill->student_id) {
                return;
            }

            abort(403, 'Mahasiswa hanya dapat membayar tagihannya sendiri.');
        }

        if (in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-keuangan', 'pimpinan', 'admin-fakultas', 'admin-prodi'], true)) {
            return;
        }

        abort(403, 'Anda tidak memiliki izin untuk mencatat pembayaran ini.');
    }

    protected function canVerify(): bool
    {
        return in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-keuangan'], true);
    }

    protected function ensureCanVerify(): void
    {
        if (! $this->canVerify()) {
            abort(403, 'Verifikasi pembayaran hanya dapat dilakukan admin keuangan/akademik.');
        }
    }

    protected function ensureCanViewProof(PaymentRecord $payment): void
    {
        $role = auth()->user()->role?->slug;
        $scope = $this->scopeService->for(auth()->user());

        if (in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-keuangan'], true)) {
            return;
        }

        if ($scope->studentId !== null && (int) $payment->studentBill->student_id === (int) $scope->studentId) {
            return;
        }

        abort(403, 'Anda tidak memiliki izin untuk melihat bukti pembayaran ini.');
    }
}
