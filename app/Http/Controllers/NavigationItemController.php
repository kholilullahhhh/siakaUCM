<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\NavigationItemRequest;
use App\Models\NavigationItem;
use App\Services\NavigationItemService;
use Illuminate\Validation\ValidationException;

class NavigationItemController extends AcademicMasterController
{
    use PublishesLandingContentActions;

    public function __construct(protected NavigationItemService $navigationItemService)
    {
        parent::__construct($navigationItemService);
    }

    protected function routeName(): string
    {
        return 'navigation-items';
    }

    protected function pageTitle(): string
    {
        return 'Navigation Menu';
    }

    protected function pageDescription(): string
    {
        return 'Kelola menu header dan footer website publik.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Lokasi', 'field' => 'location'],
            ['label' => 'Label', 'field' => 'label'],
            ['label' => 'Parent', 'field' => 'parent.label'],
            ['label' => 'Urutan', 'field' => 'sort_order', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => NavigationItem::STATUSES],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'location', 'label' => 'Lokasi', 'type' => 'select', 'col' => 3, 'required' => true, 'options' => ['header' => 'Header', 'footer' => 'Footer']],
            ['name' => 'parent_id', 'label' => 'Parent', 'type' => 'select', 'col' => 3, 'options' => $this->navigationItemService->all()->mapWithKeys(fn ($item) => [$item->id => '['.$item->location.'] '.$item->label])->toArray(), 'placeholder' => 'Tanpa parent'],
            ['name' => 'label', 'label' => 'Label', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'url', 'label' => 'URL Langsung', 'type' => 'text', 'col' => 6, 'placeholder' => '/profil atau https://...'],
            ['name' => 'route_name', 'label' => 'Nama Route', 'type' => 'text', 'col' => 6, 'placeholder' => 'landing.profile'],
            ['name' => 'target', 'label' => 'Target Buka', 'type' => 'select', 'col' => 4, 'options' => ['_self' => 'Tab sama', '_blank' => 'Tab baru'], 'placeholder' => 'Tab sama'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'col' => 4, 'min' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => NavigationItem::STATUSES],
            ['name' => 'is_visible', 'label' => 'Menu terlihat', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(NavigationItemRequest $request)
    {
        try {
            $this->navigationItemService->create($this->validatedData($request));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Menu navigasi berhasil ditambahkan.');
    }

    public function update(NavigationItemRequest $request, int $id)
    {
        try {
            $this->navigationItemService->update($id, $this->validatedData($request));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Menu navigasi berhasil diperbarui.');
    }
}
