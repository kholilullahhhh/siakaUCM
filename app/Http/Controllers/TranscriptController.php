<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\TranscriptSnapshot;
use App\Services\AcademicResultService;
use App\Services\AcademicScopeService;
use App\Services\StudentService;
use App\Services\TranscriptSnapshotService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TranscriptController extends Controller
{
    public function __construct(
        protected AcademicResultService $academicResultService,
        protected TranscriptSnapshotService $transcriptSnapshotService,
        protected StudentService $studentService,
        protected AcademicScopeService $scopeService
    ) {}

    public function index(Request $request)
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->studentId !== null) {
            return redirect()->route('transcripts.show', $scope->studentId);
        }

        $student = null;

        if ($request->filled('student_id')) {
            $student = Student::findOrFail((int) $request->input('student_id'));
            $this->ensureStudentVisible($student);
        }

        return view('pages.operations.transcripts-index', [
            'title' => 'Transkrip',
            'students' => $this->studentService->allForScope($scope),
            'student' => $student,
            'transcript' => $student ? $this->academicResultService->transcriptData($student) : null,
            'selectedStudentId' => $request->input('student_id'),
        ]);
    }

    public function show(int $studentId)
    {
        $student = Student::with(['studyProgram.faculty', 'curriculum'])->findOrFail($studentId);
        $this->ensureStudentVisible($student);

        $snapshots = $this->transcriptSnapshotService->allForScope($this->scopeService->for(auth()->user()))
            ->where('student_id', $student->id)
            ->values();

        return view('pages.operations.transcript-show', [
            'title' => 'Transkrip',
            'student' => $student,
            'transcript' => $this->academicResultService->transcriptData($student),
            'snapshots' => $snapshots,
            'canSnapshot' => $this->canSnapshot(),
        ]);
    }

    public function print(int $studentId)
    {
        $student = Student::with(['studyProgram.faculty', 'curriculum'])->findOrFail($studentId);
        $this->ensureStudentVisible($student);

        $data = $this->printDataFromTranscript($this->academicResultService->transcriptData($student));

        return Pdf::loadView('pages.operations.transcript-print', $data)
            ->download('transkrip-'.$student->nim.'.pdf');
    }

    public function storeSnapshot(int $studentId)
    {
        $student = Student::findOrFail($studentId);
        $this->ensureStudentVisible($student);
        $this->ensureCanSnapshot();

        $snapshot = $this->transcriptSnapshotService->createSnapshot($student, auth()->id());

        return redirect()->route('transcripts.snapshots.show', [$student, $snapshot])
            ->with('success', 'Snapshot transkrip berhasil dibuat dan tidak dapat diubah.');
    }

    public function showSnapshot(int $studentId, int $snapshotId)
    {
        $snapshot = TranscriptSnapshot::with(['student.studyProgram.faculty', 'generatedBy'])
            ->whereKey($snapshotId)
            ->where('student_id', $studentId)
            ->firstOrFail();

        $this->ensureStudentVisible($snapshot->student);

        return view('pages.operations.transcript-snapshot-show', [
            'title' => 'Snapshot Transkrip',
            'snapshot' => $snapshot,
        ]);
    }

    public function printSnapshot(int $studentId, int $snapshotId)
    {
        $snapshot = TranscriptSnapshot::with(['student.studyProgram.faculty', 'generatedBy'])
            ->whereKey($snapshotId)
            ->where('student_id', $studentId)
            ->firstOrFail();

        $this->ensureStudentVisible($snapshot->student);

        $data = $this->printDataFromSnapshot($snapshot);

        return Pdf::loadView('pages.operations.transcript-print', $data)
            ->download('transkrip-'.$snapshot->student->nim.'-snapshot.pdf');
    }

    protected function printDataFromTranscript(array $transcript): array
    {
        $student = $transcript['student'];

        $groups = $transcript['semesters']->map(function ($group) use ($transcript) {
            return [
                'semester_name' => $group['semester']?->name ?? '-',
                'rows' => $group['grades']->map(fn ($grade) => [
                    'course_code' => $grade->course_code_snapshot,
                    'course_name' => $grade->course_name_snapshot,
                    'sks' => (int) $grade->sks_snapshot,
                    'final_score' => (float) $grade->final_score,
                    'letter_grade' => $grade->letter_grade,
                    'grade_point' => (float) $grade->grade_point,
                    'counted' => in_array($grade->id, $transcript['counted_ids'], true),
                ])->all(),
            ];
        })->all();

        return [
            'title' => 'Transkrip Akademik',
            'nim' => $student->nim,
            'name' => $student->name,
            'study_program' => $student->studyProgram?->name,
            'faculty' => $student->studyProgram?->faculty?->name,
            'total_sks' => $transcript['total_sks'],
            'total_grade_points' => $transcript['total_grade_points'],
            'ipk' => $transcript['ipk'],
            'graduation_status' => $transcript['eligibility']['status'],
            'groups' => $groups,
        ];
    }

    protected function printDataFromSnapshot(TranscriptSnapshot $snapshot): array
    {
        $payload = $snapshot->payload ?? [];
        $student = $snapshot->student;

        $groups = collect($payload['attempts'] ?? [])
            ->groupBy('semester')
            ->map(fn ($rows, $semester) => [
                'semester_name' => $semester,
                'rows' => $rows->map(fn ($row) => [
                    'course_code' => $row['course_code'],
                    'course_name' => $row['course_name'],
                    'sks' => (int) $row['sks'],
                    'final_score' => (float) $row['final_score'],
                    'letter_grade' => $row['letter_grade'],
                    'grade_point' => (float) $row['grade_point'],
                    'counted' => (bool) ($row['counted_for_ipk'] ?? false),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'title' => 'Transkrip Akademik (Snapshot)',
            'nim' => $student->nim,
            'name' => $student->name,
            'study_program' => $payload['student']['study_program'] ?? $student->studyProgram?->name,
            'faculty' => $payload['student']['faculty'] ?? $student->studyProgram?->faculty?->name,
            'total_sks' => $snapshot->total_sks,
            'total_grade_points' => $snapshot->total_grade_points,
            'ipk' => $snapshot->ipk,
            'graduation_status' => $snapshot->graduation_status,
            'groups' => $groups,
        ];
    }

    protected function ensureStudentVisible(Student $student): void
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studentId !== null && (int) $scope->studentId === (int) $student->id) {
            return;
        }

        if ($scope->lecturerId !== null && $student->advisors->contains('id', $scope->lecturerId)) {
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

        abort(403, 'Anda tidak memiliki akses ke transkrip mahasiswa ini.');
    }

    protected function canSnapshot(): bool
    {
        return in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true);
    }

    protected function ensureCanSnapshot(): void
    {
        if (! $this->canSnapshot()) {
            abort(403, 'Snapshot transkrip hanya dapat dibuat oleh admin prodi/akademik.');
        }
    }
}
