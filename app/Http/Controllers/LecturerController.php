<?php

namespace App\Http\Controllers;

use App\Exports\LecturersExport;
use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\LecturerRequest;
use App\Imports\LecturersImport;
use App\Models\Media;
use App\Services\AcademicScopeService;
use App\Services\FileUploadService;
use App\Services\LecturerService;
use App\Services\StudyProgramService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class LecturerController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected LecturerService $lecturerService,
        protected StudyProgramService $studyProgramService,
        protected UserService $userService,
        protected FileUploadService $fileUploadService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($lecturerService);
    }

    protected function indexData()
    {
        return $this->lecturerService->allForScope(
            $this->scopeService->for(auth()->user()),
            $this->activeFilters()
        );
    }

    protected function routeName(): string
    {
        return 'lecturers';
    }

    protected function pageTitle(): string
    {
        return 'Dosen';
    }

    protected function pageDescription(): string
    {
        return 'Kelola data dosen, home base program studi, dan akun pengguna terkait.';
    }

    protected function filters(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            ['name' => 'search', 'label' => 'Cari Dosen', 'type' => 'text', 'col' => 4, 'placeholder' => 'Nama, NIDN, atau NIP'],
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi',
                'type' => 'select',
                'col' => 4,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
            ],
            ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'col' => 2, 'options' => [1 => 'Aktif', 0 => 'Nonaktif']],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'NIDN / NIP', 'field' => 'nidn', 'type' => 'code'],
            ['label' => 'Nama Dosen', 'field' => 'name'],
            ['label' => 'Program Studi', 'field' => 'studyProgram.name'],
            ['label' => 'Jabatan Akademik', 'field' => 'academic_position'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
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
                'options' => $this->userService->forRole('dosen')->pluck('email', 'id')->toArray(),
                'placeholder' => 'Tanpa akun login',
                'help' => 'Opsional. Akun dibuat manual melalui menu Users.',
            ],
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi (Home Base)',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih program studi',
            ],
            ['name' => 'nidn', 'label' => 'NIDN', 'type' => 'text', 'col' => 4, 'placeholder' => 'Opsional'],
            ['name' => 'nip', 'label' => 'NIP', 'type' => 'text', 'col' => 4, 'placeholder' => 'Opsional'],
            ['name' => 'name', 'label' => 'Nama Lengkap', 'type' => 'text', 'col' => 4, 'required' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 6],
            ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'col' => 3],
            ['name' => 'academic_position', 'label' => 'Jabatan Akademik', 'type' => 'text', 'col' => 3, 'placeholder' => 'Contoh: Lektor'],
            ['name' => 'employment_status', 'label' => 'Status Kepegawaian', 'type' => 'text', 'col' => 4, 'placeholder' => 'Contoh: PNS'],
            ['name' => 'photo', 'label' => 'Foto', 'type' => 'file', 'col' => 4, 'accept' => 'image/*', 'help' => 'Maksimal 2 MB.'],
            ['name' => 'is_active', 'label' => 'Aktifkan dosen', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(LecturerRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureProgramInScope((int) $data['study_program_id']);

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->storePhoto($request);
        }

        $this->lecturerService->create($data);

        return $this->redirectAfterSave('Dosen berhasil ditambahkan.');
    }

    public function update(LecturerRequest $request, int $id)
    {
        $lecturer = $this->lecturerService->find($id);
        $this->ensureRecordInScope($lecturer);

        $data = $this->validatedData($request);
        $this->ensureProgramInScope((int) $data['study_program_id']);

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->replacePhoto($lecturer->photo, $request);
        }

        $this->lecturerService->update($id, $data);

        return $this->redirectAfterSave('Dosen berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $lecturer = $this->lecturerService->find($id);
        $this->ensureRecordInScope($lecturer);

        $this->deletePhoto($lecturer->photo);

        return parent::destroy($id);
    }

    public function exportExcel()
    {
        return Excel::download(
            new LecturersExport($this->indexData()),
            'daftar-dosen-'.date('Y-m-d').'.xlsx'
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        try {
            $import = new LecturersImport(
                $this->lecturerService,
                $this->scopeService->for(auth()->user())
            );

            Excel::import($import, $request->file('file'));

            $message = "{$import->imported} data dosen berhasil diimpor.";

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
            request()->only(['search', 'study_program_id', 'is_active']),
            fn ($value) => $value !== null && $value !== ''
        );
    }

    protected function storePhoto(LecturerRequest $request): string
    {
        return $this->fileUploadService->upload($request->file('photo'), 'lecturers', 'public', [
            'width' => 400,
            'height' => 400,
            'crop' => true,
        ])->path;
    }

    protected function replacePhoto(?string $oldPath, LecturerRequest $request): string
    {
        return $this->fileUploadService->replace($oldPath, $request->file('photo'), 'lecturers', 'public', [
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
