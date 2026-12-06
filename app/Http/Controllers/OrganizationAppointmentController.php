<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationAppointmentRequest;
use App\Models\OrganizationAppointment;
use App\Services\OrganizationAppointmentService;
use App\Services\OrganizationPersonService;
use App\Services\OrganizationPositionService;
use Illuminate\Validation\ValidationException;

class OrganizationAppointmentController extends AcademicMasterController
{
    public function __construct(
        protected OrganizationAppointmentService $organizationAppointmentService,
        protected OrganizationPositionService $organizationPositionService,
        protected OrganizationPersonService $organizationPersonService
    ) {
        parent::__construct($organizationAppointmentService);
    }

    protected function routeName(): string
    {
        return 'organization-appointments';
    }

    protected function pageTitle(): string
    {
        return 'Penugasan Pejabat';
    }

    protected function pageDescription(): string
    {
        return 'Tetapkan pejabat pada jabatan organisasi beserta masa jabatannya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Jabatan', 'field' => 'position.position_name'],
            ['label' => 'Periode', 'field' => 'position.period.name'],
            ['label' => 'Pejabat', 'field' => 'person.full_name'],
            ['label' => 'Mulai', 'field' => 'start_date', 'type' => 'date'],
            ['label' => 'Selesai', 'field' => 'end_date', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => OrganizationAppointment::STATUSES],
        ];
    }

    protected function fields(): array
    {
        return [
            [
                'name' => 'organization_position_id',
                'label' => 'Jabatan',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->organizationPositionService->all()->mapWithKeys(fn ($position) => [
                    $position->id => '['.($position->period?->name ?? '-').'] '.$position->position_name,
                ])->toArray(),
                'placeholder' => 'Pilih jabatan',
            ],
            [
                'name' => 'organization_person_id',
                'label' => 'Pejabat',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->organizationPersonService->all()->pluck('full_name', 'id')->toArray(),
                'placeholder' => 'Pilih pejabat',
            ],
            ['name' => 'start_date', 'label' => 'Mulai Menjabat', 'type' => 'date', 'col' => 4, 'required' => true],
            ['name' => 'end_date', 'label' => 'Selesai Menjabat', 'type' => 'date', 'col' => 4],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => OrganizationAppointment::STATUSES],
            ['name' => 'notes', 'label' => 'Catatan', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
        ];
    }

    public function store(OrganizationAppointmentRequest $request)
    {
        try {
            $this->organizationAppointmentService->create($request->validated());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Penugasan pejabat berhasil ditambahkan.');
    }

    public function update(OrganizationAppointmentRequest $request, int $id)
    {
        try {
            $this->organizationAppointmentService->update($id, $request->validated());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Penugasan pejabat berhasil diperbarui.');
    }
}
