<?php

namespace App\Imports;

use App\Models\Curriculum;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Services\StudentService;
use App\Support\AcademicScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Throwable;

class StudentsImport implements ToCollection, WithHeadingRow
{
    /** @var array<int, string> */
    public array $errors = [];

    public int $imported = 0;

    public function __construct(
        protected StudentService $service,
        protected ?AcademicScope $scope = null
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $data = $row->toArray();
            $data = $this->normalizeRow($data);

            $validator = Validator::make($data, [
                'nim' => ['required', 'string', 'max:30', 'unique:students,nim'],
                'nama' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'telepon' => ['nullable', 'string', 'max:30'],
                'tempat_lahir' => ['nullable', 'string', 'max:100'],
                'tanggal_lahir' => ['nullable', 'date'],
                'jenis_kelamin' => ['nullable', 'in:L,P'],
                'alamat' => ['nullable', 'string'],
                'kode_prodi' => ['required', 'string', 'exists:study_programs,code'],
                'kode_kurikulum' => ['nullable', 'string', 'exists:curriculums,code'],
                'tahun_masuk' => ['required', 'integer', 'between:1900,2100'],
                'jalur_masuk' => ['nullable', 'string', 'max:50'],
                'tanggal_masuk' => ['nullable', 'date'],
                'status' => ['nullable', 'string', 'in:'.implode(',', array_keys(Student::STATUSES))],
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

            $curriculumId = null;

            if (! empty($data['kode_kurikulum'] ?? null)) {
                $curriculum = Curriculum::where('code', $data['kode_kurikulum'])
                    ->where('study_program_id', $program->id)
                    ->first();

                if (! $curriculum) {
                    $this->errors[] = "Baris {$line}: Kurikulum tidak ditemukan pada program studi tersebut.";

                    continue;
                }

                $curriculumId = $curriculum->id;
            }

            try {
                $this->service->create([
                    'user_id' => null,
                    'nim' => $data['nim'],
                    'name' => $data['nama'],
                    'birth_place' => $data['tempat_lahir'] ?? null,
                    'birth_date' => $data['tanggal_lahir'] ?? null,
                    'gender' => $data['jenis_kelamin'] ?? null,
                    'address' => $data['alamat'] ?? null,
                    'email' => $data['email'] ?? null,
                    'phone' => $data['telepon'] ?? null,
                    'study_program_id' => $program->id,
                    'curriculum_id' => $curriculumId,
                    'entry_year' => (int) $data['tahun_masuk'],
                    'admission_path' => $data['jalur_masuk'] ?? null,
                    'entry_date' => $data['tanggal_masuk'] ?? null,
                    'status' => $data['status'] ?? 'active',
                ]);

                $this->imported++;
            } catch (Throwable $e) {
                $this->errors[] = "Baris {$line}: ".$e->getMessage();
            }
        }
    }

    protected function normalizeRow(array $row): array
    {
        foreach (['nim', 'nama', 'email', 'telepon', 'tempat_lahir', 'jenis_kelamin', 'kode_prodi', 'kode_kurikulum', 'jalur_masuk', 'status'] as $key) {
            if (array_key_exists($key, $row) && is_scalar($row[$key])) {
                $row[$key] = trim((string) $row[$key]);

                if ($row[$key] === '') {
                    $row[$key] = null;
                }
            }
        }

        return $row;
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
