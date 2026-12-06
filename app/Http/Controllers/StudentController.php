<?php

namespace App\Http\Controllers;

use App\Exports\StudentsExport;
use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\StudentRequest;
use App\Imports\StudentsImport;
use App\Models\Media;
use App\Models\Student;
use App\Services\AcademicScopeService;
use App\Services\CurriculumService;
use App\Services\FileUploadService;
use App\Services\StudentService;
use App\Services\StudyProgramService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class StudentController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected StudentService $studentService,
        protected StudyProgramService $studyProgramService,
        protected CurriculumService $curriculumService,
        protected UserService $userService,
        protected FileUploadService $fileUploadService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($studentService);
    }

    protected function indexData()
    {
        return $this->studentService->allForScope(
            $this->scopeService->for(auth()->user()),
            $this->activeFilters()
        );
    }

    protected function routeName(): string
    {
        return 'students';
    }

    protected function pageTitle(): string
    {
        return 'Mahasiswa';
    }

    protected function pageDescription(): string
    {
        return 'Kelola data mahasiswa, program studi, kurikulum, dan status akademiknya.';
    }

    protected function filters(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            ['name' => 'search', 'label' => 'Cari Mahasiswa', 'type' => 'text', 'col' => 4, 'placeholder' => 'NIM, nama, atau email'],
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi',
                'type' => 'select',
                'col' => 4,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
            ],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 2, 'options' => Student::STATUSES],
            ['name' => 'entry_year', 'label' => 'Tahun Masuk', 'type' => 'text', 'col' => 2, 'placeholder' => 'Contoh: 2025'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'NIM', 'field' => 'nim', 'type' => 'code'],
            ['label' => 'Nama Mahasiswa', 'field' => 'name'],
            ['label' => 'Program Studi', 'field' => 'studyProgram.name'],
            ['label' => 'Tahun Masuk', 'field' => 'entry_year', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => Student::STATUSES],
            ['label' => 'Email', 'field' => 'email'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            [
                'name' => 'user_id',
                'label' => 'Akun Pengguna',
                'type' => 'select',
                'col' => 6,
                'options' => $this->userService->forRole('mahasiswa')->pluck('email', 'id')->toArray(),
                'placeholder' => 'Tanpa akun login',
                'help' => 'Opsional. Akun dibuat manual melalui menu Users.',
            ],
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih program studi',
            ],
            ['name' => 'nim', 'label' => 'NIM', 'type' => 'text', 'col' => 4, 'required' => true],
            ['name' => 'name', 'label' => 'Nama Lengkap', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'birth_place', 'label' => 'Tempat Lahir', 'type' => 'text', 'col' => 4],
            ['name' => 'birth_date', 'label' => 'Tanggal Lahir', 'type' => 'date', 'col' => 4],
            ['name' => 'gender', 'label' => 'Jenis Kelamin', 'type' => 'select', 'col' => 4, 'options' => Student::GENDERS, 'placeholder' => 'Pilih jenis kelamin'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 4],
            ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'col' => 4],
            ['name' => 'entry_year', 'label' => 'Tahun Masuk', 'type' => 'number', 'col' => 4, 'required' => true, 'min' => 1900, 'max' => 2100],
            ['name' => 'admission_path', 'label' => 'Jalur Masuk', 'type' => 'text', 'col' => 4, 'placeholder' => 'Contoh: SNBP'],
            ['name' => 'entry_date', 'label' => 'Tanggal Masuk', 'type' => 'date', 'col' => 4],
            ['name' => 'status', 'label' => 'Status Mahasiswa', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => Student::STATUSES, 'placeholder' => 'Pilih status'],
            [
                'name' => 'curriculum_id',
                'label' => 'Kurikulum',
                'type' => 'select',
                'col' => 8,
                'options' => $this->curriculumService->allForScope($scope)
                    ->mapWithKeys(fn ($curriculum) => [
                        $curriculum->id => $curriculum->name.' — '.($curriculum->studyProgram?->name ?? '-'),
                    ])
                    ->toArray(),
                'placeholder' => 'Belum ditentukan',
                'help' => 'Kurikulum harus berasal dari program studi mahasiswa.',
            ],
            ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
            ['name' => 'photo', 'label' => 'Foto', 'type' => 'file', 'col' => 4, 'accept' => 'image/*', 'help' => 'Maksimal 2 MB.'],
        ];
    }

    public function store(StudentRequest $request)
    {
        $data = $request->validated();
        $this->ensureProgramInScope((int) $data['study_program_id']);

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->storePhoto($request);
        }

        $this->studentService->create($data);

        return $this->redirectAfterSave('Mahasiswa berhasil ditambahkan.');
    }

    public function update(StudentRequest $request, int $id)
    {
        $student = $this->studentService->find($id);
        $this->ensureRecordInScope($student);

        $data = $request->validated();
        $this->ensureProgramInScope((int) $data['study_program_id']);

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->replacePhoto($student->photo, $request);
        }

        $this->studentService->update($id, $data);

        return $this->redirectAfterSave('Mahasiswa berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $student = $this->studentService->find($id);
        $this->ensureRecordInScope($student);

        $this->deletePhoto($student->photo);

        return parent::destroy($id);
    }

    public function exportExcel()
    {
        return Excel::download(
            new StudentsExport($this->indexData()),
            'daftar-mahasiswa-'.date('Y-m-d').'.xlsx'
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        try {
            $import = new StudentsImport(
                $this->studentService,
                $this->scopeService->for(auth()->user())
            );

            Excel::import($import, $request->file('file'));

            $message = "{$import->imported} data mahasiswa berhasil diimpor.";

            if ($import->errors) {
                return back()
                    ->with('success', $message)
                    ->with('import_errors', $import->errors);
            }

            return back()->with('success', $message);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat mengimpor data. Silakan periksa format file dan coba lagi.');
        }
    }

    protected function activeFilters(): array
    {
        return array_filter(
            request()->only(['search', 'study_program_id', 'status', 'entry_year']),
            fn ($value) => $value !== null && $value !== ''
        );
    }

    protected function storePhoto(StudentRequest $request): string
    {
        return $this->fileUploadService->upload($request->file('photo'), 'students', 'public', [
            'width' => 400,
            'height' => 400,
            'crop' => true,
        ])->path;
    }

    protected function replacePhoto(?string $oldPath, StudentRequest $request): string
    {
        return $this->fileUploadService->replace($oldPath, $request->file('photo'), 'students', 'public', [
            'width' => 400,
            'height' => 400,
            'crop' => true,
        ])->path;
    }

    protected function deletePhoto(?string $path): void
    {
        if (! $path) {
            return;
        }

        $media = Media::where('path', $path)->first();

        if ($media) {
            $this->fileUploadService->delete($media);
        }
    }
}
