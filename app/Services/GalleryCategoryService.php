<?php

namespace App\Services;

use App\Repositories\GalleryCategoryRepository;
use Illuminate\Validation\ValidationException;

class GalleryCategoryService extends BaseService
{
    public function __construct(GalleryCategoryRepository $repository)
    {
        parent::__construct($repository);
    }

    public function delete(int $id)
    {
        $category = $this->repository->find($id);

        if ($category->items()->exists()) {
            throw ValidationException::withMessages([
                'gallery_category' => 'Kategori galeri tidak dapat dihapus karena sudah memiliki item.',
            ]);
        }

        return parent::delete($id);
    }
}
