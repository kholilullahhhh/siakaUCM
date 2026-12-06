<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLandingMedia;
use App\Http\Requests\OrganizationPersonRequest;
use App\Models\User;
use App\Services\OrganizationPersonService;

class OrganizationPersonController extends AcademicMasterController
{
    use HandlesLandingMedia;

    public function __construct(protected OrganizationPersonService $organizationPersonService)
    {
        parent::__construct($organizationPersonService);
    }

    protected function routeName(): string
    {
        return 'organization-people';
    }

    protected function pageTitle(): string
    {
        return 'Pejabat Organisasi';
    }

    protected function pageDescription(): string
    {
        return 'Kelola data orang yang dapat ditugaskan pada jabatan organisasi.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Nama', 'field' => 'full_name'],
            ['label' => 'NIDN/NIP', 'field' => 'employee_number'],
            ['label' => 'Email Publik', 'field' => 'email_public'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'full_name', 'label' => 'Nama Lengkap', 'type' => 'text', 'col' => 6, 'required' => true],
            ['name' => 'user_id', 'label' => 'Akun Pengguna (opsional)', 'type' => 'select', 'col' => 6, 'options' => User::orderBy('name')->pluck('name', 'id')->toArray(), 'placeholder' => 'Tanpa akun'],
            ['name' => 'title_prefix', 'label' => 'Gelar Depan', 'type' => 'text', 'col' => 3],
            ['name' => 'title_suffix', 'label' => 'Gelar Belakang', 'type' => 'text', 'col' => 3],
            ['name' => 'employee_number', 'label' => 'NIDN/NIP', 'type' => 'text', 'col' => 3],
            ['name' => 'email_public', 'label' => 'Email Publik', 'type' => 'email', 'col' => 3],
            ['name' => 'photo', 'label' => 'Foto Pejabat', 'type' => 'file', 'col' => 6, 'accept' => 'image/*'],
            ['name' => 'description', 'label' => 'Deskripsi Singkat', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Pejabat aktif', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(OrganizationPersonRequest $request)
    {
        $data = $this->applyUploadedImages($request->validated(), $request, null, ['photo' => 'photo']);
        $this->organizationPersonService->create($data);

        return $this->redirectAfterSave('Data pejabat berhasil ditambahkan.');
    }

    public function update(OrganizationPersonRequest $request, int $id)
    {
        $person = $this->organizationPersonService->find($id);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data = $this->applyUploadedImages($data, $request, $person, ['photo' => 'photo']);
        $this->organizationPersonService->update($id, $data);

        return $this->redirectAfterSave('Data pejabat berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $person = $this->organizationPersonService->find($id);
        $this->deleteLandingImage($person->photo);

        return parent::destroy($id);
    }
}
