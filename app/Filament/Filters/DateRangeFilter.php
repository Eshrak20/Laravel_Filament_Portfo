<?php

namespace App\Filament\Filters;

use App\Support\DateRange;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter
{
    public static function make(string $column, string $label): Filter
    {
        return Filter::make($column)
            ->label($label)
            ->schema([
                DatePicker::make('date_from')->label($label.' from'),
                DatePicker::make('date_to')->label($label.' through')
                    ->minDate(fn (Get $get) => $get('date_from')),
            ])
            ->query(fn (Builder $query, array $data): Builder => DateRange::apply($query, $column, $data))
            ->indicateUsing(fn (array $data): array => array_filter([
                filled($data['date_from'] ?? null)
                    ? Indicator::make($label.' from '.$data['date_from'])->removeField('date_from')
                    : null,
                filled($data['date_to'] ?? null)
                    ? Indicator::make($label.' through '.$data['date_to'])->removeField('date_to')
                    : null,
            ]));
    }
}
