<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApiListFilters
{
    public static function apply(Builder $query, Request $request, array $dateFields, array $searchFields): Builder
    {
        $filters = $request->validate([
            'date_field' => ['nullable', 'string', Rule::in($dateFields)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        if (isset($filters['date_from'], $filters['date_to']) && $filters['date_to'] < $filters['date_from']) {
            throw ValidationException::withMessages([
                'date_to' => 'The end date must be on or after the start date.',
            ]);
        }

        DateRange::apply($query, $filters['date_field'] ?? $dateFields[0], $filters);

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->whereAny($searchFields, 'like', '%'.$search.'%');
        }

        return $query;
    }
}
