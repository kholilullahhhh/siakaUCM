<?php

namespace App\Repositories;

use App\Contracts\Repositories\UserRepository as UserRepositoryContract;
use App\Models\User;

class UserRepository extends BaseRepository implements UserRepositoryContract
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function paginated(array $request)
    {
        $perPage = $request['per_page'] ?? 5;
        $field = $request['sort_field'] ?? 'id';
        $sortOrder = $request['sort_order'] ?? 'desc';

        return $this->model->orderBy($field, $sortOrder)->paginate($perPage);
    }

    public function forRole(string $slug)
    {
        return $this->model->newQuery()
            ->whereHas('role', fn ($role) => $role->where('slug', $slug))
            ->orderBy('name')
            ->get();
    }
}
