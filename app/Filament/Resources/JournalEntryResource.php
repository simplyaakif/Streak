<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use App\Filament\Resources\JournalEntryResource\Pages\ListJournalEntries;
use App\Filament\Resources\JournalEntryResource\Pages;
use App\Models\JournalEntry;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JournalEntryResource extends Resource
{
    protected static ?string $model = JournalEntry::class;

    protected static ?string $slug = 'ledger';

    protected static ?string $navigationLabel = 'Ledger';

    protected static ?string $modelLabel = 'Ledger Entry';

    protected static ?string $recordTitleAttribute = 'description';

    protected static string | \UnitEnum | null $navigationGroup = 'Finance Management';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('lines.account', 'sourceable'))
            ->columns([
                TextColumn::make('entry_date')->date(),

                TextColumn::make('description'),

                TextColumn::make('sourceable_type')
                    ->label('Source')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : 'Manual'),

                TextColumn::make('lines')
                    ->label('Movements')
                    ->getStateUsing(fn (JournalEntry $record): string => $record->lines
                        ->map(fn ($line): string => $line->account->title.': '.($line->amount >= 0 ? '+' : '').number_format((float) $line->amount, 2))
                        ->implode(' | ')),
            ])
            ->defaultSort('entry_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournalEntries::route('/'),
        ];
    }
}
