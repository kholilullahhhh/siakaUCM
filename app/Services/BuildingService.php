<?php

namespace App\Services;

use App\Repositories\BuildingRepository;
use Illuminate\Validation\ValidationException;

class BuildingService extends BaseService
{
    public function __construct(BuildingRepository $repository)
    {
        parent::__construct($repository);
    }

    public function delete(int $id)
    {
        $building = $this->repository->find($id);

        if ($building->rooms()->exists()) {
            throw ValidationException::withMessages([
                'building' => 'Gedung tidak dapat dihapus karena masih memiliki ruangan.',
            ]);
        }

        return parent::delete($id);
    }
}
