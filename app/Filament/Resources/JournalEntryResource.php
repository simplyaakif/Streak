<?php

namespace App\Filament\Resources;

use App\Filament\Support\TableFilters;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Filters\SelectFilter;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;
use App\Models\Account;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Recovery;
use App\Models\Transfer;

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
                TextColumn::make('entry_date')->date()->sortable(),
                TextColumn::make('description')->searchable()->wrap(),
                TextColumn::make('sourceable_type')
                    ->label('Source')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : 'Manual')
                    ->badge(),
                TextColumn::make('lines')
                    ->label('Movements')
                    ->getStateUsing(fn (JournalEntry $record): string => $record->lines
                        ->map(fn ($line): string => $line->account->title.': '.($line->amount >= 0 ? '+' : '').number_format((float) $line->amount, 2))
                        ->implode(' | ')),
            ])
            ->defaultSort('entry_date', 'desc')
            ->filters([
                SelectFilter::make('account')
                    ->label('Account')
                    ->options(fn (): array => Account::query()->pluck('title', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $account): Builder => $query->whereHas('lines', fn (Builder $query): Builder => $query->where('account_id', $account)),
                    )),
                SelectFilter::make('sourceable_type')
                    ->label('Source')
                    ->options([
                        Recovery::class => 'Recovery',
                        Income::class => 'Income',
                        Expense::class => 'Expense',
                        Transfer::class => 'Transfer',
                    ]),
                TableFilters::dateRange('entry_date', 'Entry'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournalEntries::route('/'),
        ];
    }
}
