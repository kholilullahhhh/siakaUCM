<?php

namespace App\Http\Controllers;

use App\Http\Requests\BillingTypeRequest;
use App\Services\BillingTypeService;

class BillingTypeController extends AcademicMasterController
{
    public function __construct(BillingTypeService $service)
    {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'billing-types';
    }

    protected function pageTitle(): string
    {
        return 'Jenis Tagihan';
    }

    protected function pageDescription(): string
    {
        return 'Kelola jenis dan nominal default tagihan mahasiswa.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Jenis Tagihan', 'field' => 'name'],
            ['label' => 'Nominal Default', 'field' => 'default_amount', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Jenis', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: UKT'],
            ['name' => 'name', 'label' => 'Nama Jenis Tagihan', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'default_amount', 'label' => 'Nominal Default', 'type' => 'number', 'col' => 6, 'required' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'is_active', 'label' => 'Jenis tagihan aktif', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(BillingTypeRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Jenis tagihan berhasil ditambahkan.');
    }

    public function update(BillingTypeRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Jenis tagihan berhasil diperbarui.');
    }
}
