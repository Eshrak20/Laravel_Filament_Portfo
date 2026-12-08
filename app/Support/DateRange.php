<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class DateRange
{
    public static function apply(Builder $query, string $column, array $filters): Builder
    {
        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $from) => $query->whereDate($column, '>=', $from))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $to) => $query->whereDate($column, '<=', $to));
    }
}
