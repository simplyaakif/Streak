<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use App\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use App\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use App\Filament\Resources\ExpenseResource\Pages\EditExpense;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Table;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $slug = 'expenses';

    protected static ?string $recordTitleAttribute = 'id';

    protected static string | \UnitEnum | null $navigationGroup = 'Finance Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->options(Expense::types),

            TextInput::make('amount')
                ->numeric()
                ->prefix('PKR'),

            DatePicker::make('paid_on'),

            Select::make('paid_by')->relationship('employee', 'name')->searchable(),

            TextInput::make('paid_to'),

            Select::make('vendor_id')->relationship('vendor', 'name')->searchable(),

            DatePicker::make('due_date'),

            Select::make('account_id')
                ->label('Paid From')
                ->relationship('account', 'title')
                ->searchable()
                ->required(fn (Get $get): bool => (bool) $get('is_paid'))
                ->helperText('Required to mark this expense as paid; the amount is deducted from this account.'),

            Checkbox::make('is_paid')
                ->live(),

            Placeholder::make('created_at')->label('Created Date')->content(fn (?Expense $record): string => $record?->created_at?->diffForHumans() ?? '-'),

            Placeholder::make('updated_at')->label('Last Modified Date')->content(fn (?Expense $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('type'),

            TextColumn::make('amount')
                ->prefix('PKR ')
                ->numeric(decimalPlaces: 2),

            BooleanColumn::make('is_paid'),

            TextColumn::make('paid_on')->date(),

            TextColumn::make('employee.name')->searchable()->sortable(),

            TextColumn::make('paid_to'),

            TextColumn::make('vendor.name')->searchable()->sortable(),

            TextColumn::make('account.title')->label('Paid From'),

            TextColumn::make('due_date')->date(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpenses::route('/'),
            'create' => CreateExpense::route('/create'),
            'edit' => EditExpense::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with([
            'employee',
            'vendor',
        ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [
            'employee.name',
            'vendor.name',
        ];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->employee) {
            $details['Employee'] = $record->employee->name;
        }

        if ($record->vendor) {
            $details['Vendor'] = $record->vendor->name;
        }

        return $details;
    }
}
