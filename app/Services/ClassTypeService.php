<?php

namespace App\Services;

use App\Repositories\ClassTypeRepository;

class ClassTypeService extends BaseService
{
    public function __construct(ClassTypeRepository $repository)
    {
        parent::__construct($repository);
    }
}
