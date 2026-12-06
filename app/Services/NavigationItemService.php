<?php

namespace App\Services;

use App\Models\NavigationItem;
use App\Repositories\NavigationItemRepository;
use App\Services\Concerns\BumpsLandingCache;
use App\Services\Concerns\PublishesLandingContent;
use Illuminate\Validation\ValidationException;

class NavigationItemService extends BaseService
{
    use BumpsLandingCache, PublishesLandingContent;

    public function __construct(NavigationItemRepository $repository)
    {
        parent::__construct($repository);
    }

    public function create(array $data)
    {
        $this->validateHierarchy($data);

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $this->validateHierarchy($data, $id);

        return parent::update($id, $data);
    }

    protected function validateHierarchy(array $data, ?int $ignoreId = null): void
    {
        if (empty($data['parent_id'])) {
            return;
        }

        $parentId = (int) $data['parent_id'];

        if ($ignoreId !== null && $parentId === $ignoreId) {
            throw ValidationException::withMessages([
                'parent_id' => 'Item navigasi tidak dapat menjadi parent bagi dirinya sendiri.',
            ]);
        }

        $parent = NavigationItem::findOrFail($parentId);

        if (($data['location'] ?? $parent->location) !== $parent->location) {
            throw ValidationException::withMessages([
                'parent_id' => 'Parent navigasi harus berada pada lokasi yang sama.',
            ]);
        }

        if ($ignoreId === null) {
            return;
        }

        $cursor = $parent;

        while ($cursor) {
            if ((int) $cursor->id === $ignoreId) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Pemilihan parent ini akan membentuk siklus navigasi.',
                ]);
            }

            $cursor = $cursor->parent;
        }
    }
}
