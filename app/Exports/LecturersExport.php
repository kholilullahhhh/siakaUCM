<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LecturersExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(protected Collection $lecturers) {}

    public function collection()
    {
        return $this->lecturers;
    }

    public function headings(): array
    {
        return [
            'nidn',
            'nip',
            'nama',
            'email',
            'telepon',
            'kode_prodi',
            'nama_prodi',
            'jabatan_akademik',
            'status_kepegawaian',
            'status',
        ];
    }

    public function map($lecturer): array
    {
        return [
            $lecturer->nidn,
            $lecturer->nip,
            $lecturer->name,
            $lecturer->email,
            $lecturer->phone,
            $lecturer->studyProgram?->code,
            $lecturer->studyProgram?->name,
            $lecturer->academic_position,
            $lecturer->employment_status,
            $lecturer->is_active ? 'aktif' : 'nonaktif',
        ];
    }
}
