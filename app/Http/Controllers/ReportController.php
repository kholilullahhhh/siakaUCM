<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\StudentBill;
use App\Services\AcademicScopeService;
use App\Services\ReportService;
use App\Services\SemesterService;
use App\Services\StudyProgramService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService,
        protected SemesterService $semesterService,
        protected StudyProgramService $studyProgramService,
        protected AcademicScopeService $scopeService
    ) {}

    public function students(Request $request)
    {
        $data = $this->reportService->students($this->scopeService->for(auth()->user()), $this->studentFilters($request));

        return view('pages.operations.report-index', [
            'title' => 'Laporan Mahasiswa',
            'headings' => ['NIM', 'Nama', 'Program Studi', 'Fakultas', 'Status', 'Tahun Masuk', 'Email', 'Telepon'],
            'rows' => $data->map(fn ($student) => [
                $student->nim,
                $student->name,
                $student->studyProgram?->name,
                $student->studyProgram?->faculty?->name,
                $student->status,
                $student->entry_year,
                $student->email,
                $student->phone,
            ])->all(),
            'exportRoute' => route('reports.students.export', $request->query()),
            'semesters' => $this->semesterService->all(),
            'studyPrograms' => $this->studyProgramService->allForScope($this->scopeService->for(auth()->user())),
            'filterValues' => $request->only(['search', 'study_program_id', 'status', 'entry_year']),
        ]);
    }

    public function studentsExport(Request $request)
    {
        $data = $this->reportService->students($this->scopeService->for(auth()->user()), $this->studentFilters($request));

        return Excel::download(new ReportExport(
            ['NIM', 'Nama', 'Program Studi', 'Fakultas', 'Status', 'Tahun Masuk', 'Email', 'Telepon'],
            $data->map(fn ($student) => [
                $student->nim,
                $student->name,
                $student->studyProgram?->name,
                $student->studyProgram?->faculty?->name,
                $student->status,
                $student->entry_year,
                $student->email,
                $student->phone,
            ])->all()
        ), 'laporan-mahasiswa-'.date('Y-m-d').'.xlsx');
    }

    public function lecturers(Request $request)
    {
        $data = $this->reportService->lecturers($this->scopeService->for(auth()->user()), $this->lecturerFilters($request));

        return view('pages.operations.report-index', [
            'title' => 'Laporan Dosen',
            'headings' => ['NIDN', 'NIP', 'Nama', 'Program Studi', 'Jabatan Akademik', 'Status Kepegawaian', 'Email', 'Aktif'],
            'rows' => $data->map(fn ($lecturer) => [
                $lecturer->nidn,
                $lecturer->nip,
                $lecturer->name,
                $lecturer->studyProgram?->name,
                $lecturer->academic_position,
                $lecturer->employment_status,
                $lecturer->email,
                $lecturer->is_active ? 'Aktif' : 'Nonaktif',
            ])->all(),
            'exportRoute' => route('reports.lecturers.export', $request->query()),
            'semesters' => $this->semesterService->all(),
            'studyPrograms' => $this->studyProgramService->allForScope($this->scopeService->for(auth()->user())),
            'filterValues' => $request->only(['search', 'study_program_id', 'is_active']),
        ]);
    }

    public function lecturersExport(Request $request)
    {
        $data = $this->reportService->lecturers($this->scopeService->for(auth()->user()), $this->lecturerFilters($request));

        return Excel::download(new ReportExport(
            ['NIDN', 'NIP', 'Nama', 'Program Studi', 'Jabatan Akademik', 'Status Kepegawaian', 'Email', 'Aktif'],
            $data->map(fn ($lecturer) => [
                $lecturer->nidn,
                $lecturer->nip,
                $lecturer->name,
                $lecturer->studyProgram?->name,
                $lecturer->academic_position,
                $lecturer->employment_status,
                $lecturer->email,
                $lecturer->is_active ? 'Aktif' : 'Nonaktif',
            ])->all()
        ), 'laporan-dosen-'.date('Y-m-d').'.xlsx');
    }

    public function academic(Request $request)
    {
        $data = $this->reportService->academic(
            $this->scopeService->for(auth()->user()),
            array_filter($request->only(['semester_id']), fn ($value) => $value !== null && $value !== '')
        );

        return view('pages.operations.report-index', [
            'title' => 'Laporan Akademik',
            'headings' => ['NIM', 'Nama', 'Program Studi', 'Semester', 'Total SKS', 'IPS', 'IPK'],
            'rows' => $data['results']->map(fn ($result) => [
                $result->student->nim,
                $result->student->name,
                $result->student->studyProgram?->name,
                $result->semester?->name,
                $result->total_sks,
                number_format((float) $result->ips, 2),
                number_format((float) $result->ipk, 2),
            ])->all(),
            'exportRoute' => route('reports.academic.export', $request->query()),
            'semesters' => $this->semesterService->all(),
            'studyPrograms' => $this->studyProgramService->allForScope($this->scopeService->for(auth()->user())),
            'filterValues' => $request->only(['semester_id']),
            'summary' => [
                'Nilai Published' => $data['published_grades'],
                'Rata-rata IPS' => number_format((float) $data['average_ips'], 2),
                'Rata-rata IPK' => number_format((float) $data['average_ipk'], 2),
            ],
        ]);
    }

    public function academicExport(Request $request)
    {
        $data = $this->reportService->academic(
            $this->scopeService->for(auth()->user()),
            array_filter($request->only(['semester_id']), fn ($value) => $value !== null && $value !== '')
        );

        return Excel::download(new ReportExport(
            ['NIM', 'Nama', 'Program Studi', 'Semester', 'Total SKS', 'IPS', 'IPK'],
            $data['results']->map(fn ($result) => [
                $result->student->nim,
                $result->student->name,
                $result->student->studyProgram?->name,
                $result->semester?->name,
                $result->total_sks,
                number_format((float) $result->ips, 2),
                number_format((float) $result->ipk, 2),
            ])->all()
        ), 'laporan-akademik-'.date('Y-m-d').'.xlsx');
    }

    public function finance(Request $request)
    {
        $data = $this->reportService->finance(
            $this->scopeService->for(auth()->user()),
            array_filter($request->only(['semester_id', 'status', 'billing_type_id', 'search']), fn ($value) => $value !== null && $value !== '')
        );

        return view('pages.operations.report-index', [
            'title' => 'Laporan Keuangan',
            'headings' => ['NIM', 'Nama', 'Semester', 'Jenis Tagihan', 'Nominal', 'Terverifikasi', 'Status', 'Jatuh Tempo'],
            'rows' => $data['bills']->map(fn ($bill) => [
                $bill->student->nim,
                $bill->student->name,
                $bill->semester?->name,
                $bill->billingType?->name,
                number_format((float) $bill->amount, 2),
                number_format((float) ($bill->verified_amount ?? 0), 2),
                StudentBill::STATUSES[$bill->status] ?? $bill->status,
                $bill->due_date?->format('Y-m-d'),
            ])->all(),
            'exportRoute' => route('reports.finance.export', $request->query()),
            'semesters' => $this->semesterService->all(),
            'studyPrograms' => $this->studyProgramService->allForScope($this->scopeService->for(auth()->user())),
            'filterValues' => $request->only(['semester_id', 'status', 'search']),
            'summary' => [
                'Total Tagihan' => $data['total_bills'],
                'Total Nominal' => number_format((float) $data['total_amount'], 2),
                'Terverifikasi' => number_format((float) $data['verified_amount'], 2),
                'Sisa Piutang' => number_format((float) $data['outstanding_amount'], 2),
            ],
        ]);
    }

    public function financeExport(Request $request)
    {
        $data = $this->reportService->finance(
            $this->scopeService->for(auth()->user()),
            array_filter($request->only(['semester_id', 'status', 'billing_type_id', 'search']), fn ($value) => $value !== null && $value !== '')
        );

        return Excel::download(new ReportExport(
            ['NIM', 'Nama', 'Semester', 'Jenis Tagihan', 'Nominal', 'Terverifikasi', 'Status', 'Jatuh Tempo'],
            $data['bills']->map(fn ($bill) => [
                $bill->student->nim,
                $bill->student->name,
                $bill->semester?->name,
                $bill->billingType?->name,
                number_format((float) $bill->amount, 2),
                number_format((float) ($bill->verified_amount ?? 0), 2),
                StudentBill::STATUSES[$bill->status] ?? $bill->status,
                $bill->due_date?->format('Y-m-d'),
            ])->all()
        ), 'laporan-keuangan-'.date('Y-m-d').'.xlsx');
    }

    protected function studentFilters(Request $request): array
    {
        return array_filter(
            $request->only(['search', 'study_program_id', 'status', 'entry_year']),
            fn ($value) => $value !== null && $value !== ''
        );
    }

    protected function lecturerFilters(Request $request): array
    {
        return array_filter(
            $request->only(['search', 'study_program_id', 'is_active']),
            fn ($value) => $value !== null && $value !== ''
        );
    }
}
