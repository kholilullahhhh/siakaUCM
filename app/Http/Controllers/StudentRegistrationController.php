<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRegistrationRequest;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\StudyProgram;
use App\Services\AcademicScopeService;
use App\Services\SemesterService;
use App\Services\StudentRegistrationService;
use App\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentRegistrationController extends Controller
{
    public function __construct(
        protected StudentRegistrationService $registrationService,
        protected StudentService $studentService,
        protected SemesterService $semesterService,
        protected AcademicScopeService $scopeService
    ) {}

    public function index()
    {
        $filters = [
            'search' => request('search'),
            'semester_id' => request('semester_id'),
            'status' => request('status'),
        ];

        return view('pages.operations.student-registrations-index', [
            'title' => 'Registrasi Semester',
            'data' => $this->registrationService->allForScope(
                $this->scopeService->for(auth()->user()),
                array_filter($filters, fn ($value) => $value !== null && $value !== '')
            ),
            'semesters' => $this->semesterService->all(),
            'filterValues' => $filters,
        ]);
    }

    public function create()
    {
        return view('pages.operations.student-registrations-form', [
            'title' => 'Registrasi Semester',
            'data' => null,
            'students' => $this->studentOptions(),
            'semesters' => $this->semesterService->all(),
        ]);
    }

    public function store(StudentRegistrationRequest $request)
    {
        $data = $request->validated();
        $this->ensureStudentInScope((int) $data['student_id']);

        try {
            $this->registrationService->create($data);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('student-registrations.index')
            ->with('success', 'Registrasi semester berhasil dibuat.');
    }

    public function edit(int $id)
    {
        $registration = $this->registrationService->find($id);
        $this->ensureRegistrationVisible($registration);

        return view('pages.operations.student-registrations-form', [
            'title' => 'Registrasi Semester',
            'data' => $registration,
            'students' => $this->studentOptions(),
            'semesters' => $this->semesterService->all(),
        ]);
    }

    public function update(StudentRegistrationRequest $request, int $id)
    {
        $registration = $this->registrationService->find($id);
        $this->ensureRegistrationVisible($registration);

        $data = $request->validated();
        $this->ensureStudentInScope((int) $data['student_id']);

        try {
            $this->registrationService->update($id, $data);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('student-registrations.index')
            ->with('success', 'Registrasi semester berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $registration = $this->registrationService->find($id);
        $this->ensureRegistrationVisible($registration);

        try {
            $this->registrationService->delete($id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('student-registrations.index')
            ->with('success', 'Registrasi semester berhasil dihapus.');
    }

    public function submit(int $id)
    {
        $registration = $this->registrationService->find($id);
        $this->ensureRegistrationVisible($registration);
        $this->ensureCanSubmit($registration);

        try {
            $this->registrationService->submit($id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Registrasi semester berhasil diajukan.');
    }

    public function approve(int $id)
    {
        $registration = $this->registrationService->find($id);
        $this->ensureRegistrationVisible($registration);
        $this->ensureCanReview($registration);

        try {
            $this->registrationService->approve($id, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Registrasi semester berhasil disetujui.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ], [
            'notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $registration = $this->registrationService->find($id);
        $this->ensureRegistrationVisible($registration);
        $this->ensureCanReview($registration);

        try {
            $this->registrationService->reject($id, $request->input('notes'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Registrasi semester berhasil ditolak.');
    }

    protected function studentOptions()
    {
        return $this->studentService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function ensureStudentInScope(int $studentId): void
    {
        $student = Student::findOrFail($studentId);
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studentId !== null && (int) $scope->studentId === $studentId) {
            return;
        }

        if ($scope->studyProgramId !== null && (int) $student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = StudyProgram::whereKey($student->study_program_id)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke data mahasiswa ini.');
    }

    protected function ensureRegistrationVisible(StudentRegistration $registration): void
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studentId !== null && (int) $registration->student_id === (int) $scope->studentId) {
            return;
        }

        if ($scope->lecturerId !== null
            && $registration->student->advisors->contains('id', $scope->lecturerId)) {
            return;
        }

        if ($scope->studyProgramId !== null
            && (int) $registration->student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = StudyProgram::whereKey($registration->student->study_program_id)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke registrasi ini.');
    }

    protected function ensureCanSubmit(StudentRegistration $registration): void
    {
        $role = auth()->user()->role?->slug;

        if ($role === 'mahasiswa') {
            $scope = $this->scopeService->for(auth()->user());

            if ((int) $scope->studentId === (int) $registration->student_id) {
                return;
            }

            abort(403, 'Mahasiswa hanya dapat mengajukan registrasinya sendiri.');
        }

        if (in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true)) {
            return;
        }

        abort(403, 'Anda tidak memiliki izin untuk mengajukan registrasi ini.');
    }

    protected function ensureCanReview(StudentRegistration $registration): void
    {
        $role = auth()->user()->role?->slug;

        if (! in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true)) {
            abort(403, 'Anda tidak memiliki izin untuk memeriksa registrasi ini.');
        }

        if ($role === 'admin-prodi') {
            $scope = $this->scopeService->for(auth()->user());

            if ((int) $registration->student->study_program_id !== (int) $scope->studyProgramId) {
                abort(403, 'Registrasi berada di luar scope program studi Anda.');
            }
        }
    }
}
