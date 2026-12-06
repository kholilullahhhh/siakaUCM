<?php

namespace App\Services;

use App\Repositories\NewsCategoryRepository;
use Illuminate\Validation\ValidationException;

class NewsCategoryService extends BaseService
{
    public function __construct(NewsCategoryRepository $repository)
    {
        parent::__construct($repository);
    }

    public function delete(int $id)
    {
        $category = $this->repository->find($id);

        if ($category->articles()->exists()) {
            throw ValidationException::withMessages([
                'news_category' => 'Kategori berita tidak dapat dihapus karena sudah memiliki artikel.',
            ]);
        }

        return parent::delete($id);
    }
}
