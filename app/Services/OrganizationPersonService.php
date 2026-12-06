<?php

namespace App\Services;

use App\Repositories\OrganizationPersonRepository;
use Illuminate\Validation\ValidationException;

class OrganizationPersonService extends BaseService
{
    public function __construct(OrganizationPersonRepository $repository)
    {
        parent::__construct($repository);
    }

    public function delete(int $id)
    {
        $person = $this->repository->find($id);

        if ($person->appointments()->exists()) {
            throw ValidationException::withMessages([
                'organization_person' => 'Pejabat tidak dapat dihapus karena masih memiliki histori penugasan.',
            ]);
        }

        return parent::delete($id);
    }
}
