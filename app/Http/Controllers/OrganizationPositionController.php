<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationPositionRequest;
use App\Models\OrganizationPosition;
use App\Services\OrganizationPeriodService;
use App\Services\OrganizationPositionService;
use Illuminate\Validation\ValidationException;

class OrganizationPositionController extends AcademicMasterController
{
    public function __construct(
        protected OrganizationPositionService $organizationPositionService,
        protected OrganizationPeriodService $organizationPeriodService
    ) {
        parent::__construct($organizationPositionService);
    }

    protected function routeName(): string
    {
        return 'organization-positions';
    }

    protected function pageTitle(): string
    {
        return 'Jabatan Organisasi';
    }

    protected function pageDescription(): string
    {
        return 'Kelola jabatan dan hierarki per periode struktur organisasi.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Periode', 'field' => 'period.name'],
            ['label' => 'Jabatan', 'field' => 'position_name'],
            ['label' => 'Kode', 'field' => 'position_code', 'type' => 'code'],
            ['label' => 'Parent', 'field' => 'parent.position_name'],
            ['label' => 'Level', 'field' => 'level', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => OrganizationPosition::STATUSES],
        ];
    }

    protected function fields(): array
    {
        $positions = $this->organizationPositionService->all();

        return [
            [
                'name' => 'organization_period_id',
                'label' => 'Periode',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->organizationPeriodService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih periode',
            ],
            [
                'name' => 'parent_id',
                'label' => 'Jabatan Induk',
                'type' => 'select',
                'col' => 6,
                'options' => $positions->mapWithKeys(fn ($position) => [
                    $position->id => '['.($position->period?->name ?? '-').'] '.$position->position_name,
                ])->toArray(),
                'placeholder' => 'Tanpa parent (puncak)',
            ],
            ['name' => 'position_name', 'label' => 'Nama Jabatan', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'position_code', 'label' => 'Kode Jabatan', 'type' => 'text', 'col' => 4],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
            ['name' => 'sort_order', 'label' => 'Urutan Saudara', 'type' => 'number', 'col' => 4, 'min' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => OrganizationPosition::STATUSES],
            ['name' => 'is_visible', 'label' => 'Jabatan terlihat di bagan', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(OrganizationPositionRequest $request)
    {
        try {
            $this->organizationPositionService->create($this->validatedData($request));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Jabatan organisasi berhasil ditambahkan.');
    }

    public function update(OrganizationPositionRequest $request, int $id)
    {
        try {
            $this->organizationPositionService->update($id, $this->validatedData($request));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Jabatan organisasi berhasil diperbarui.');
    }
}
