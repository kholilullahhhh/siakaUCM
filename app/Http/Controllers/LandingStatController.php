<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\LandingStatRequest;
use App\Models\LandingStat;
use App\Services\LandingStatService;

class LandingStatController extends AcademicMasterController
{
    use PublishesLandingContentActions;

    public function __construct(protected LandingStatService $landingStatService)
    {
        parent::__construct($landingStatService);
    }

    protected function routeName(): string
    {
        return 'landing-stats';
    }

    protected function pageTitle(): string
    {
        return 'Statistik Universitas';
    }

    protected function pageDescription(): string
    {
        return 'Atur angka statistik otomatis dari database atau nilai manual terverifikasi.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Urutan', 'field' => 'sort_order', 'type' => 'number'],
            ['label' => 'Label', 'field' => 'label'],
            ['label' => 'Sumber', 'field' => 'source_type'],
            ['label' => 'Kunci Otomatis', 'field' => 'auto_key'],
            ['label' => 'Nilai Manual', 'field' => 'manual_value'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => LandingStat::STATUSES],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Label', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'source_type', 'label' => 'Sumber Nilai', 'type' => 'select', 'col' => 3, 'required' => true, 'options' => ['auto' => 'Otomatis dari database', 'manual' => 'Manual']],
            ['name' => 'auto_key', 'label' => 'Kunci Otomatis', 'type' => 'select', 'col' => 3, 'options' => LandingStat::AUTO_KEYS, 'placeholder' => 'Pilih bila otomatis'],
            ['name' => 'manual_value', 'label' => 'Nilai Manual', 'type' => 'text', 'col' => 4],
            ['name' => 'suffix', 'label' => 'Suffix', 'type' => 'text', 'col' => 4, 'placeholder' => 'Contoh: +'],
            ['name' => 'icon', 'label' => 'Ikon (Remix)', 'type' => 'text', 'col' => 4, 'placeholder' => 'ri-user-line'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'col' => 3, 'min' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 3, 'required' => true, 'options' => LandingStat::STATUSES],
            ['name' => 'is_visible', 'label' => 'Statistik terlihat', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(LandingStatRequest $request)
    {
        $this->landingStatService->create($this->validatedData($request));

        return $this->redirectAfterSave('Statistik berhasil ditambahkan.');
    }

    public function update(LandingStatRequest $request, int $id)
    {
        $this->landingStatService->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Statistik berhasil diperbarui.');
    }
}
