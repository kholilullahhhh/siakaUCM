<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicCalendarRequest;
use App\Models\AcademicCalendar;
use App\Services\AcademicCalendarService;
use App\Services\SemesterService;

class AcademicCalendarController extends AcademicMasterController
{
    public function __construct(
        AcademicCalendarService $service,
        protected SemesterService $semesterService
    ) {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'academic-calendars';
    }

    protected function pageTitle(): string
    {
        return 'Kalender Akademik';
    }

    protected function pageDescription(): string
    {
        return 'Catat agenda perkuliahan, ujian, libur, registrasi, dan KRS per semester.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Agenda', 'field' => 'title'],
            ['label' => 'Semester', 'field' => 'semester.name'],
            ['label' => 'Jenis', 'field' => 'event_type', 'type' => 'badge', 'labels' => AcademicCalendar::EVENT_TYPES],
            ['label' => 'Mulai', 'field' => 'start_date', 'type' => 'date'],
            ['label' => 'Selesai', 'field' => 'end_date', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $semesterOptions = $this->semesterService->all()
            ->mapWithKeys(fn ($semester) => [
                $semester->id => $semester->name.($semester->academicYear ? ' - '.$semester->academicYear->name : ''),
            ])
            ->toArray();

        return [
            [
                'name' => 'semester_id',
                'label' => 'Semester',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $semesterOptions,
                'placeholder' => 'Pilih semester',
            ],
            [
                'name' => 'event_type',
                'label' => 'Jenis Agenda',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => AcademicCalendar::EVENT_TYPES,
                'placeholder' => 'Pilih jenis agenda',
            ],
            ['name' => 'title', 'label' => 'Judul Agenda', 'type' => 'text', 'col' => 12, 'required' => true],
            ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Aktifkan agenda', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(AcademicCalendarRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Agenda kalender akademik berhasil ditambahkan.');
    }

    public function update(AcademicCalendarRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Agenda kalender akademik berhasil diperbarui.');
    }
}
