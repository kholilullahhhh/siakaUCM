<?php

namespace App\Services;

use App\Models\OrganizationAppointment;
use App\Repositories\OrganizationAppointmentRepository;
use Illuminate\Validation\ValidationException;

class OrganizationAppointmentService extends BaseService
{
    public function __construct(OrganizationAppointmentRepository $repository)
    {
        parent::__construct($repository);
    }

    public function create(array $data)
    {
        $this->validateNoOverlap($data);

        $result = parent::create($data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function update(int $id, array $data)
    {
        $this->validateNoOverlap($data, $id);

        $result = parent::update($id, $data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function delete(int $id)
    {
        $result = parent::delete($id);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    protected function validateNoOverlap(array $data, ?int $ignoreId = null): void
    {
        $start = $data['start_date'] ?? null;
        $end = $data['end_date'] ?? null;

        if ($start && $end && $end < $start) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai penugasan tidak boleh sebelum tanggal mulai.',
            ]);
        }

        if (($data['status'] ?? null) !== 'published') {
            return;
        }

        $query = OrganizationAppointment::query()
            ->where('organization_position_id', $data['organization_position_id'])
            ->where('status', 'published')
            ->where(function ($q) use ($start, $end) {
                $q->where('start_date', '<=', $end ?: now()->toDateString())
                    ->where(fn ($qq) => $qq->whereNull('end_date')->orWhere('end_date', '>=', $start));
            });

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'organization_person_id' => 'Jabatan ini sudah memiliki pejabat published yang masa jabatannya tumpang tindih.',
            ]);
        }
    }
}
