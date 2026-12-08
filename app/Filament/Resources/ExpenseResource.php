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
use App\Models\Account;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;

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
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['employee', 'vendor', 'account']))
            ->columns([
                TextColumn::make('type')
                    ->formatStateUsing(fn ($state): string => Expense::types[$state] ?? (string) $state)
                    ->badge()
                    ->color('gray'),
                TextColumn::make('amount')
                    ->prefix('PKR ')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->prefix('PKR ')),
                IconColumn::make('is_paid')
                    ->label('Paid')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('paid_on')->date()->sortable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable()
                    ->color(fn (Expense $record): ?string => ! $record->is_paid && $record->due_date && $record->due_date < now()->toDateString() ? 'danger' : null),
                TextColumn::make('employee.name')->label('Paid By')->searchable()->sortable()->toggleable(),
                TextColumn::make('paid_to')->searchable()->toggleable(),
                TextColumn::make('vendor.name')->searchable()->sortable()->toggleable(),
                TextColumn::make('account.title')->label('Paid From')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('is_paid')->label('Paid'),
                SelectFilter::make('type')->multiple()->options(Expense::types),
                SelectFilter::make('vendor_id')->label('Vendor')->relationship('vendor', 'name')->searchable()->preload(),
                SelectFilter::make('paid_by')->label('Paid By')->relationship('employee', 'name')->searchable()->preload(),
                SelectFilter::make('account_id')->label('Paid From')->relationship('account', 'title'),
                Filter::make('overdue')
                    ->label('Overdue only')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('is_paid', 0)->whereDate('due_date', '<', now())),
                TableFilters::dateRange('paid_on', 'Paid'),
                TableFilters::dateRange('due_date', 'Due'),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                Action::make('pay_now')
                    ->label('Pay now')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (Expense $record): bool => ! $record->is_paid)
                    ->fillForm(fn (Expense $record): array => ['paid_on' => now()->toDateString(), 'account_id' => $record->account_id])
                    ->schema([
                        Select::make('account_id')
                            ->label('Paid From')
                            ->options(fn (): array => Account::query()->where('is_active', true)->pluck('title', 'id')->all())
                            ->required(),
                        DatePicker::make('paid_on')->required(),
                    ])
                    ->action(function (Expense $record, array $data): void {
                        $record->update([...$data, 'is_paid' => true]);

                        Notification::make()->title('Expense paid')->success()->send();
                    }),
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
