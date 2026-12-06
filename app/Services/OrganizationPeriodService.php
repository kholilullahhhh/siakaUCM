<?php

namespace App\Services;

use App\Models\OrganizationPeriod;
use App\Repositories\OrganizationPeriodRepository;
use Illuminate\Validation\ValidationException;

class OrganizationPeriodService extends BaseService
{
    public function __construct(
        OrganizationPeriodRepository $repository,
        protected OrganizationChartService $chartService
    ) {
        parent::__construct($repository);
    }

    public function create(array $data, ?int $actorId = null)
    {
        $data['created_by'] = $actorId ?? auth()->id();
        $data['status'] = $data['status'] ?? 'draft';
        $data['is_active'] = false;

        return parent::create($data);
    }

    public function delete(int $id)
    {
        $period = $this->repository->find($id);

        if ($period->positions()->exists()) {
            throw ValidationException::withMessages([
                'organization_period' => 'Periode tidak dapat dihapus karena masih memiliki jabatan. Arsipkan periode ini sebagai gantinya.',
            ]);
        }

        return parent::delete($id);
    }

    public function publish(int $id): OrganizationPeriod
    {
        return $this->chartService->publishPeriod($this->repository->find($id), auth()->id());
    }

    public function copy(int $sourceId, array $data): OrganizationPeriod
    {
        $source = $this->repository->find($sourceId);

        return $this->chartService->copyPeriod(
            $source,
            $data['name'],
            $data['start_date'],
            $data['end_date'] ?? null,
            auth()->id()
        );
    }
}
