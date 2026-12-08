<?php

namespace App\Filament\Support;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filters shared by the Streak panel tables.
 */
class TableFilters
{
    public static function dateRange(string $column, ?string $label = null): Filter
    {
        $label ??= str($column)->replace('_', ' ')->title()->toString();

        return Filter::make($column)
            ->schema([
                DatePicker::make('from')->label("{$label} from"),
                DatePicker::make('until')->label("{$label} until"),
            ])
            ->columns(2)
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate($query->qualifyColumn($column), '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate($query->qualifyColumn($column), '<=', $date)))
            ->indicateUsing(fn (array $data): array => array_values(array_filter([
                ($data['from'] ?? null) ? "{$label} from {$data['from']}" : null,
                ($data['until'] ?? null) ? "{$label} until {$data['until']}" : null,
            ])));
    }

    public static function admissionStatusColor(mixed $status): string
    {
        return match ((int) $status) {
            1 => 'success',
            2 => 'primary',
            3 => 'warning',
            4 => 'danger',
            default => 'gray',
        };
    }
}
