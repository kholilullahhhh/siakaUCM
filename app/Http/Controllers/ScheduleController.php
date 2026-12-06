<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\ScheduleRequest;
use App\Models\Schedule;
use App\Services\AcademicScopeService;
use App\Services\ClassOfferingService;
use App\Services\RoomService;
use App\Services\ScheduleService;

class ScheduleController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected ScheduleService $scheduleService,
        protected ClassOfferingService $classOfferingService,
        protected RoomService $roomService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($scheduleService);
    }

    protected function indexData()
    {
        return $this->scheduleService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'schedules';
    }

    protected function pageTitle(): string
    {
        return 'Jadwal';
    }

    protected function pageDescription(): string
    {
        return 'Kelola jadwal kelas mingguan beserta ruangan dan waktu pelaksanaannya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Hari', 'field' => 'day_of_week', 'type' => 'badge', 'labels' => Schedule::DAYS],
            ['label' => 'Mulai', 'field' => 'start_time'],
            ['label' => 'Selesai', 'field' => 'end_time'],
            ['label' => 'Mata Kuliah', 'field' => 'classOffering.course.name'],
            ['label' => 'Kelas', 'field' => 'classOffering.class_code', 'type' => 'code'],
            ['label' => 'Ruangan', 'field' => 'room.name'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            [
                'name' => 'class_offering_id',
                'label' => 'Kelas',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->classOfferingService->allForScope($scope)->mapWithKeys(fn ($offering) => [
                    $offering->id => ($offering->semester?->name ?? '-').' — '.($offering->course?->code ?? '-').' '.$offering->class_code,
                ])->toArray(),
                'placeholder' => 'Pilih kelas',
            ],
            [
                'name' => 'room_id',
                'label' => 'Ruangan',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->roomService->all()->where('is_active', true)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih ruangan aktif',
            ],
            ['name' => 'day_of_week', 'label' => 'Hari', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => Schedule::DAYS, 'placeholder' => 'Pilih hari'],
            ['name' => 'start_time', 'label' => 'Waktu Mulai', 'type' => 'time', 'col' => 4, 'required' => true],
            ['name' => 'end_time', 'label' => 'Waktu Selesai', 'type' => 'time', 'col' => 4, 'required' => true],
            ['name' => 'is_active', 'label' => 'Jadwal aktif', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(ScheduleRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->scheduleService->create($data);

        return $this->redirectAfterSave('Jadwal berhasil ditambahkan.');
    }

    public function update(ScheduleRequest $request, int $id)
    {
        $schedule = $this->scheduleService->find($id);
        $this->ensureRecordInScope($schedule, 'classOffering.study_program_id');

        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->scheduleService->update($id, $data);

        return $this->redirectAfterSave('Jadwal berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $schedule = $this->scheduleService->find($id);
        $this->ensureRecordInScope($schedule, 'classOffering.study_program_id');

        return parent::destroy($id);
    }
}
