<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StudentsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(protected Collection $students) {}

    public function collection()
    {
        return $this->students;
    }

    public function headings(): array
    {
        return [
            'nim',
            'nama',
            'email',
            'telepon',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'alamat',
            'kode_prodi',
            'nama_prodi',
            'kode_kurikulum',
            'tahun_masuk',
            'jalur_masuk',
            'tanggal_masuk',
            'status',
        ];
    }

    public function map($student): array
    {
        return [
            $student->nim,
            $student->name,
            $student->email,
            $student->phone,
            $student->birth_place,
            $student->birth_date?->format('Y-m-d'),
            $student->gender,
            $student->address,
            $student->studyProgram?->code,
            $student->studyProgram?->name,
            $student->curriculum?->code,
            $student->entry_year,
            $student->admission_path,
            $student->entry_date?->format('Y-m-d'),
            $student->status,
        ];
    }
}
