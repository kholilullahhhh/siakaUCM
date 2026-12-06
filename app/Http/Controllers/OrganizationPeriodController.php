<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationPeriodRequest;
use App\Models\OrganizationPeriod;
use App\Services\OrganizationPeriodService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrganizationPeriodController extends AcademicMasterController
{
    public function __construct(protected OrganizationPeriodService $organizationPeriodService)
    {
        parent::__construct($organizationPeriodService);
    }

    protected function routeName(): string
    {
        return 'organization-periods';
    }

    protected function pageTitle(): string
    {
        return 'Periode Struktur Organisasi';
    }

    protected function pageDescription(): string
    {
        return 'Kelola versi periode struktur organisasi. Publikasi periode akan mengaktifkan periode tersebut.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Periode', 'field' => 'name'],
            ['label' => 'Mulai', 'field' => 'start_date', 'type' => 'date'],
            ['label' => 'Selesai', 'field' => 'end_date', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => OrganizationPeriod::STATUSES],
            ['label' => 'Aktif Publik', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama Periode', 'type' => 'text', 'col' => 12, 'required' => true, 'placeholder' => 'Contoh: Struktur Organisasi 2024–2028'],
            ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'col' => 6],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 6, 'options' => OrganizationPeriod::STATUSES, 'placeholder' => 'Draft'],
        ];
    }

    public function store(OrganizationPeriodRequest $request)
    {
        $this->organizationPeriodService->create($request->validated(), auth()->id());

        return $this->redirectAfterSave('Periode struktur organisasi berhasil dibuat.');
    }

    public function update(OrganizationPeriodRequest $request, int $id)
    {
        $data = $request->validated();
        unset($data['status']);
        $this->organizationPeriodService->update($id, $data);

        return $this->redirectAfterSave('Periode struktur organisasi berhasil diperbarui.');
    }

    public function publish(int $id)
    {
        $this->organizationPeriodService->publish($id);

        return back()->with('success', 'Periode struktur organisasi berhasil dipublikasikan dan diaktifkan.');
    }

    public function copy(Request $request, int $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        try {
            $period = $this->organizationPeriodService->copy($id, $validated);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('organization-chart.index')
            ->with('success', "Periode baru \"{$period->name}\" berhasil dibuat dari salinan periode sebelumnya.");
    }
}
