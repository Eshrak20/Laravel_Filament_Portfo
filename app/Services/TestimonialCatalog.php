<?php

namespace App\Services;

use App\Models\Testimonial;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class TestimonialCatalog
{
    public const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'highest_rated' => ['star', 'desc'],
        'lowest_rated' => ['star', 'asc'],
    ];

    public function list(array $filters): Collection|LengthAwarePaginator
    {
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'newest'];

        $query = Testimonial::query()->where('is_published', true);

        if (isset($filters['star'])) {
            $query->where('star', $filters['star']);
        }

        $query->orderBy($column, $direction);

        if ($column === 'star') {
            $query->latest('created_at');
        }

        $query->orderBy('id', $column === 'created_at' ? $direction : 'desc');

        if (isset($filters['per_page']) || isset($filters['page'])) {
            return $query->paginate($filters['per_page'] ?? 20, page: $filters['page'] ?? 1);
        }

        return $query->get();
    }
}
