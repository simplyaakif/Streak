<?php

namespace App\Filament\Resources;

use App\Filament\Support\TableFilters;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Columns\Summarizers\Sum;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;
use Illuminate\Database\Eloquent\Builder;

use Filament\Schemas\Schema;
use App\Filament\Resources\IncomeResource\Pages\ListIncomes;
use App\Filament\Resources\IncomeResource\Pages\CreateIncome;
use App\Filament\Resources\IncomeResource\Pages\EditIncome;
use App\Filament\Resources\IncomeResource\Pages;
use App\Models\Income;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;

class IncomeResource extends Resource
{
    protected static ?string $model = Income::class;

    protected static ?string $slug = 'incomes';

    protected static ?string $recordTitleAttribute = 'id';

    protected static string | \UnitEnum | null $navigationGroup = 'Finance Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->options(Income::Types)
                ->required(),

            TextInput::make('amount')
                ->numeric()
                ->prefix('PKR')
                ->required(),

            DatePicker::make('paid_on')
                ->default(now()),

            TextInput::make('paid_by')
                ->label('Received From')
                ->required(),

            Select::make('account_id')
                ->label('Received Into')
                ->relationship('account', 'title')
                ->searchable()
                ->required()
                ->helperText('The amount is added to this account.'),

            Select::make('user_id')
                ->label('Recorded By')
                ->relationship('user', 'name')
                ->default(fn () => Auth::id())
                ->searchable()
                ->required(),

            Textarea::make('remarks')
                ->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['account', 'user']))
            ->columns([
                TextColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn ($state): string => Income::Types[$state] ?? (string) $state)
                    ->badge()
                    ->color('gray'),
                TextColumn::make('amount')
                    ->prefix('PKR ')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->prefix('PKR ')),
                TextColumn::make('paid_on')->date()->sortable(),
                TextColumn::make('paid_by')->label('Received From')->searchable(),
                TextColumn::make('account.title')->label('Received Into'),
                TextColumn::make('user.name')->label('Recorded By')->toggleable(),
                TextColumn::make('remarks')->limit(40)->searchable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('paid_on', 'desc')
            ->filters([
                SelectFilter::make('type')->multiple()->options(Income::Types),
                SelectFilter::make('account_id')->label('Received Into')->relationship('account', 'title'),
                SelectFilter::make('user_id')->label('Recorded By')->relationship('user', 'name')->searchable(),
                TableFilters::dateRange('paid_on', 'Received'),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIncomes::route('/'),
            'create' => CreateIncome::route('/create'),
            'edit' => EditIncome::route('/{record}/edit'),
        ];
    }
}
