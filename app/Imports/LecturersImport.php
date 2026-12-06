<?php

namespace App\Imports;

use App\Models\StudyProgram;
use App\Services\LecturerService;
use App\Support\AcademicScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Throwable;

class LecturersImport implements ToCollection, WithHeadingRow
{
    /** @var array<int, string> */
    public array $errors = [];

    public int $imported = 0;

    public function __construct(
        protected LecturerService $service,
        protected ?AcademicScope $scope = null
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $data = $this->normalizeRow($row->toArray());

            $validator = Validator::make($data, [
                'nidn' => ['nullable', 'string', 'max:30', 'unique:lecturers,nidn'],
                'nip' => ['nullable', 'string', 'max:30', 'unique:lecturers,nip'],
                'nama' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'telepon' => ['nullable', 'string', 'max:30'],
                'kode_prodi' => ['required', 'string', 'exists:study_programs,code'],
                'jabatan_akademik' => ['nullable', 'string', 'max:100'],
                'status_kepegawaian' => ['nullable', 'string', 'max:50'],
                'status' => ['nullable', 'string', 'max:20'],
            ]);

            if ($validator->fails()) {
                $this->errors[] = "Baris {$line}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            $program = StudyProgram::where('code', $data['kode_prodi'])->first();

            if (! $program || ! $program->is_active) {
                $this->errors[] = "Baris {$line}: Kode prodi tidak ditemukan atau program studi tidak aktif.";

                continue;
            }

            if (! $this->programInScope($program)) {
                $this->errors[] = "Baris {$line}: Program studi berada di luar scope Anda.";

                continue;
            }

            try {
                $this->service->create([
                    'user_id' => null,
                    'nidn' => $data['nidn'] ?? null,
                    'nip' => $data['nip'] ?? null,
                    'name' => $data['nama'],
                    'email' => $data['email'] ?? null,
                    'phone' => $data['telepon'] ?? null,
                    'study_program_id' => $program->id,
                    'academic_position' => $data['jabatan_akademik'] ?? null,
                    'employment_status' => $data['status_kepegawaian'] ?? null,
                    'is_active' => $this->normalizeActive($data['status'] ?? null),
                ]);

                $this->imported++;
            } catch (Throwable $e) {
                $this->errors[] = "Baris {$line}: ".$e->getMessage();
            }
        }
    }

    protected function normalizeRow(array $row): array
    {
        foreach (['nidn', 'nip', 'nama', 'email', 'telepon', 'kode_prodi', 'jabatan_akademik', 'status_kepegawaian', 'status'] as $key) {
            if (array_key_exists($key, $row) && is_scalar($row[$key])) {
                $row[$key] = trim((string) $row[$key]);

                if ($row[$key] === '') {
                    $row[$key] = null;
                }
            }
        }

        return $row;
    }

    protected function normalizeActive(?string $status): bool
    {
        if ($status === null) {
            return true;
        }

        return ! in_array(strtolower($status), ['nonaktif', 'tidak aktif', 'inactive', '0', 'false'], true);
    }

    protected function programInScope(StudyProgram $program): bool
    {
        if ($this->scope === null || $this->scope->all) {
            return true;
        }

        if ($this->scope->studyProgramId !== null) {
            return (int) $program->id === (int) $this->scope->studyProgramId;
        }

        if ($this->scope->facultyId !== null) {
            return (int) $program->faculty_id === (int) $this->scope->facultyId;
        }

        return false;
    }
}
