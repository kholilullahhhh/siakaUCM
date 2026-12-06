<?php

namespace App\Http\Controllers;

use App\Models\CourseGrade;
use App\Models\Semester;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Services\AcademicScopeService;
use App\Services\SemesterResultService;
use App\Services\SemesterService;
use App\Services\StudentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SemesterResultController extends Controller
{
    public function __construct(
        protected SemesterResultService $semesterResultService,
        protected StudentService $studentService,
        protected SemesterService $semesterService,
        protected AcademicScopeService $scopeService
    ) {}

    public function index()
    {
        return view('pages.operations.semester-results-index', [
            'title' => 'KHS',
            'data' => $this->semesterResultService->allForScope($this->scopeService->for(auth()->user())),
            'students' => $this->studentService->allForScope($this->scopeService->for(auth()->user())),
            'semesters' => $this->semesterService->all(),
            'canCompute' => $this->canCompute(),
            'canPublish' => $this->canPublish(),
        ]);
    }

    public function compute(Request $request)
    {
        $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $this->ensureCanCompute();
        $student = Student::findOrFail((int) $request->input('student_id'));
        $this->ensureStudentVisible($student);
        $semester = Semester::findOrFail((int) $request->input('semester_id'));

        $this->semesterResultService->computeFor($student, $semester);

        return back()->with('success', 'KHS berhasil dihitung ulang.');
    }

    public function computeSemester(Request $request)
    {
        $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $this->ensureCanCompute();
        $semester = Semester::findOrFail((int) $request->input('semester_id'));

        try {
            $count = $this->semesterResultService->computeForSemester($semester);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "{$count} KHS berhasil dihitung ulang.");
    }

    public function publish(int $id)
    {
        $result = $this->semesterResultService->find($id);
        $this->ensureResultVisible($result);
        $this->ensureCanPublish();

        $this->semesterResultService->publish($result->student, $result->semester);

        return back()->with('success', 'KHS berhasil dipublikasi.');
    }

    public function show(int $id)
    {
        $result = $this->semesterResultService->find($id);
        $this->ensureResultVisible($result);

        $result->load(['student.studyProgram.faculty', 'student.curriculum', 'semester.academicYear']);

        $grades = CourseGrade::query()
            ->where('student_id', $result->student_id)
            ->where('semester_id', $result->semester_id)
            ->where('status', 'published')
            ->orderBy('course_code_snapshot')
            ->get();

        return view('pages.operations.semester-result-show', [
            'title' => 'KHS',
            'result' => $result,
            'grades' => $grades,
        ]);
    }

    public function print(int $id)
    {
        $result = $this->semesterResultService->find($id);
        $this->ensureResultVisible($result);

        if (! $result->is_published) {
            return back()->with('error', 'KHS yang belum dipublikasi tidak dapat dicetak.');
        }

        $result->load(['student.studyProgram.faculty', 'semester.academicYear']);

        $grades = CourseGrade::query()
            ->where('student_id', $result->student_id)
            ->where('semester_id', $result->semester_id)
            ->where('status', 'published')
            ->orderBy('course_code_snapshot')
            ->get();

        $filename = 'khs-'.$result->student->nim.'-'.str_replace(['/', '\\'], '-', $result->semester->code).'.pdf';

        return Pdf::loadView('pages.operations.khs-print', [
            'result' => $result,
            'grades' => $grades,
        ])->download($filename);
    }

    protected function ensureResultVisible(SemesterResult $result): void
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studentId !== null
            && (int) $result->student_id === (int) $scope->studentId
            && $result->is_published) {
            return;
        }

        if ($scope->lecturerId !== null
            && $result->student->advisors->contains('id', $scope->lecturerId)) {
            return;
        }

        if ($scope->studyProgramId !== null
            && (int) $result->student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = StudyProgram::whereKey($result->student->study_program_id)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke KHS ini.');
    }

    protected function ensureStudentVisible(Student $student): void
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studyProgramId !== null
            && (int) $student->study_program_id === (int) $scope->studyProgramId) {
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

    protected function canCompute(): bool
    {
        return in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true);
    }

    protected function canPublish(): bool
    {
        return $this->canCompute();
    }

    protected function ensureCanCompute(): void
    {
        if (! $this->canCompute()) {
            abort(403, 'Anda tidak memiliki izin untuk menghitung KHS.');
        }
    }

    protected function ensureCanPublish(): void
    {
        if (! $this->canPublish()) {
            abort(403, 'Publikasi KHS hanya dapat dilakukan admin prodi/akademik.');
        }
    }
}
