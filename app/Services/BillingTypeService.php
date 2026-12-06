<?php

namespace App\Services;

use App\Repositories\BillingTypeRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class BillingTypeService extends BaseService
{
    public function __construct(BillingTypeRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function delete(int $id)
    {
        $billingType = $this->repository->find($id);

        if ($billingType->studentBills()->exists()) {
            throw ValidationException::withMessages([
                'billing_type' => 'Jenis tagihan tidak dapat dihapus karena sudah digunakan pada tagihan mahasiswa.',
            ]);
        }

        return parent::delete($id);
    }
}
