<?php

namespace App\Services;

use App\Models\CourseGrade;
use App\Models\CurriculumCourse;
use App\Models\Semester;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\TranscriptSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AcademicResultService
{
    public function retakePolicy(): string
    {
        return get_setting('academic.retake_ipk_policy', 'best') === 'latest' ? 'latest' : 'best';
    }

    public function publishedGrades(Student $student): Collection
    {
        $grades = CourseGrade::query()
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->with(['semester', 'course'])
            ->get();

        return $this->sortGradesChronologically($grades);
    }

    public function countedGrades(iterable $grades): Collection
    {
        $grades = collect($grades);
        $policy = $this->retakePolicy();

        $counted = $grades
            ->groupBy('course_id')
            ->map(function (Collection $attempts) use ($policy) {
                $sorted = $attempts->sort(function ($a, $b) use ($policy) {
                    if ($policy === 'latest') {
                        $dateOrder = strcmp(
                            $b->semester?->start_date?->toDateString() ?? '',
                            $a->semester?->start_date?->toDateString() ?? ''
                        );

                        if ($dateOrder !== 0) {
                            return $dateOrder;
                        }

                        return $b->semester_id <=> $a->semester_id ?: $b->id <=> $a->id;
                    }

                    $pointOrder = (float) $b->grade_point <=> (float) $a->grade_point;

                    if ($pointOrder !== 0) {
                        return $pointOrder;
                    }

                    $scoreOrder = (float) $b->final_score <=> (float) $a->final_score;

                    if ($scoreOrder !== 0) {
                        return $scoreOrder;
                    }

                    $dateOrder = strcmp(
                        $b->semester?->start_date?->toDateString() ?? '',
                        $a->semester?->start_date?->toDateString() ?? ''
                    );

                    return $dateOrder !== 0 ? $dateOrder : $b->id <=> $a->id;
                });

                return $sorted->first();
            })
            ->values();

        return $this->sortGradesChronologically($counted);
    }

    public function totals(iterable $grades): array
    {
        $grades = collect($grades);
        $totalSks = (int) $grades->sum('sks_snapshot');
        $totalPoints = round((float) $grades->sum(fn ($grade) => (int) $grade->sks_snapshot * (float) $grade->grade_point), 2);
        $ipk = $totalSks > 0 ? round($totalPoints / $totalSks, 2) : 0.0;

        return [
            'total_sks' => $totalSks,
            'total_grade_points' => $totalPoints,
            'ipk' => $ipk,
        ];
    }

    public function computeFor(Student $student, Semester $semester): SemesterResult
    {
        $semesterGrades = $this->publishedGrades($student)
            ->where('semester_id', $semester->id)
            ->values();

        $semesterTotals = $this->totals($semesterGrades);
        $cumulativeGrades = $this->countedGrades($this->publishedGradesThrough($student, $semester));
        $cumulativeTotals = $this->totals($cumulativeGrades);

        $existing = SemesterResult::query()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->first();

        $result = SemesterResult::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'semester_id' => $semester->id,
            ],
            [
                'total_sks' => $semesterTotals['total_sks'],
                'ips' => $semesterTotals['total_sks'] > 0
                    ? round($semesterTotals['total_grade_points'] / $semesterTotals['total_sks'], 2)
                    : 0,
                'ipk' => $cumulativeTotals['ipk'],
                'computed_at' => now(),
                'is_published' => $existing?->is_published ?? false,
            ]
        );

        return $result->fresh(['student', 'semester']);
    }

    public function computeForSemester(Semester $semester): int
    {
        $studentIds = CourseGrade::query()
            ->where('semester_id', $semester->id)
            ->where('status', 'published')
            ->distinct()
            ->pluck('student_id');

        $count = 0;

        foreach ($studentIds as $studentId) {
            $student = Student::find($studentId);

            if ($student) {
                $this->computeFor($student, $semester);
                $count++;
            }
        }

        return $count;
    }

    public function publish(Student $student, Semester $semester): SemesterResult
    {
        $result = $this->computeFor($student, $semester);
        $result->update(['is_published' => true]);

        return $result->fresh(['student', 'semester']);
    }

    public function transcriptData(Student $student): array
    {
        $attempts = $this->publishedGrades($student);
        $counted = $this->countedGrades($attempts);
        $totals = $this->totals($counted);
        $eligibility = $this->eligibility($student, $counted, $totals);

        $semesters = $attempts
            ->groupBy('semester_id')
            ->map(function (Collection $grades) {
                return [
                    'semester' => $grades->first()?->semester,
                    'grades' => $this->sortGradesChronologically($grades),
                ];
            })
            ->sortBy(fn ($group) => $group['semester']?->start_date?->toDateString() ?? '')
            ->values();

        return [
            'student' => $student,
            'attempts' => $attempts,
            'counted' => $counted,
            'counted_ids' => $counted->pluck('id')->all(),
            'semesters' => $semesters,
            'total_sks' => $totals['total_sks'],
            'total_grade_points' => $totals['total_grade_points'],
            'ipk' => $totals['ipk'],
            'eligibility' => $eligibility,
            'retake_policy' => $this->retakePolicy(),
        ];
    }

    public function eligibility(Student $student, ?iterable $countedGrades = null, ?array $totals = null): array
    {
        $countedGrades = $countedGrades === null
            ? $this->countedGrades($this->publishedGrades($student))
            : collect($countedGrades);

        $totals ??= $this->totals($countedGrades);

        $requiredSks = (int) ($student->studyProgram?->total_sks_required
            ?: get_setting('academic.graduation_min_sks', 144));
        $minimumIpk = (float) get_setting('academic.graduation_min_ipk', 2.00);
        $passPoint = (float) get_setting('academic.graduation_pass_point', 2.00);

        $requiredCourses = [
            'applicable' => false,
            'passed' => true,
            'missing' => [],
        ];

        if ($student->curriculum_id) {
            $requiredCourses['applicable'] = true;
            $countedByCourse = $countedGrades->keyBy('course_id');

            $required = CurriculumCourse::query()
                ->where('curriculum_id', $student->curriculum_id)
                ->where('is_active', true)
                ->where('is_required', true)
                ->with('course')
                ->get();

            $missing = [];

            foreach ($required as $item) {
                $grade = $countedByCourse->get($item->course_id);

                if (! $grade || (float) $grade->grade_point < $passPoint) {
                    $missing[] = $item->course?->code ?? (string) $item->course_id;
                }
            }

            $requiredCourses['passed'] = $missing === [];
            $requiredCourses['missing'] = $missing;
        }

        $checks = [
            'total_sks' => [
                'required' => $requiredSks,
                'actual' => $totals['total_sks'],
                'passed' => $totals['total_sks'] >= $requiredSks,
            ],
            'ipk' => [
                'required' => $minimumIpk,
                'actual' => $totals['ipk'],
                'passed' => $totals['ipk'] >= $minimumIpk,
            ],
            'required_courses' => $requiredCourses,
        ];

        $status = $countedGrades->isEmpty()
            ? 'insufficient_data'
            : (collect($checks)->every(fn ($check) => $check['passed']) ? 'eligible' : 'not_eligible');

        return [
            'status' => $status,
            'checks' => $checks,
            'required_sks' => $requiredSks,
            'minimum_ipk' => $minimumIpk,
            'pass_point' => $passPoint,
        ];
    }

    public function createSnapshot(Student $student, ?int $actorId = null): TranscriptSnapshot
    {
        $data = $this->transcriptData($student);
        $now = Carbon::now();

        $payload = [
            'student' => [
                'nim' => $student->nim,
                'name' => $student->name,
                'study_program' => $student->studyProgram?->name,
                'faculty' => $student->studyProgram?->faculty?->name,
                'entry_year' => $student->entry_year,
                'status' => $student->status,
            ],
            'retake_policy' => $data['retake_policy'],
            'eligibility' => $data['eligibility'],
            'attempts' => $data['attempts']->map(fn ($grade) => [
                'semester' => $grade->semester?->name,
                'semester_code' => $grade->semester?->code,
                'course_code' => $grade->course_code_snapshot,
                'course_name' => $grade->course_name_snapshot,
                'sks' => (int) $grade->sks_snapshot,
                'final_score' => (float) $grade->final_score,
                'letter_grade' => $grade->letter_grade,
                'grade_point' => (float) $grade->grade_point,
                'counted_for_ipk' => in_array($grade->id, $data['counted_ids'], true),
            ])->values()->all(),
        ];

        return TranscriptSnapshot::create([
            'student_id' => $student->id,
            'generated_at' => $now,
            'total_sks' => $data['total_sks'],
            'total_grade_points' => $data['total_grade_points'],
            'ipk' => $data['ipk'],
            'graduation_status' => $data['eligibility']['status'],
            'payload' => $payload,
            'generated_by' => $actorId,
        ]);
    }

    protected function publishedGradesThrough(Student $student, Semester $throughSemester): Collection
    {
        $orderedIds = Semester::query()
            ->orderBy('start_date')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $index = array_search($throughSemester->id, $orderedIds, true);
        $throughIds = $index === false
            ? [$throughSemester->id]
            : array_slice($orderedIds, 0, $index + 1);

        return $this->publishedGrades($student)
            ->whereIn('semester_id', $throughIds)
            ->values();
    }

    protected function sortGradesChronologically(iterable $grades): Collection
    {
        return collect($grades)->sortBy([
            fn ($grade) => $grade->semester?->start_date?->toDateString() ?? '',
            'semester_id',
            'course_code_snapshot',
            'id',
        ])->values();
    }
}
