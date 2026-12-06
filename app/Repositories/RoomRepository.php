<?php

namespace App\Repositories;

use App\Contracts\Repositories\RoomRepository as RoomRepositoryContract;
use App\Models\Room;

class RoomRepository extends BaseRepository implements RoomRepositoryContract
{
    public function __construct(Room $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with('building')
            ->orderBy('code')
            ->get();
    }
}
