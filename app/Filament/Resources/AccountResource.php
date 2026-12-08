<?php

namespace App\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

use Filament\Schemas\Schema;
use App\Filament\Resources\AccountResource\Pages\ListAccounts;
use App\Filament\Resources\AccountResource\Pages\CreateAccount;
use App\Filament\Resources\AccountResource\Pages\EditAccount;
use App\Filament\Resources\AccountResource\Pages;
use App\Models\Account;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\TextColumn;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static ?string $slug = 'accounts';

    protected static ?string $recordTitleAttribute = 'title';

    protected static string | \UnitEnum | null $navigationGroup = 'Finance Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->required(),

            Select::make('type')
                ->options(Account::TYPES)
                ->required(),

            TextInput::make('account_number')
                ->required(),

            TextInput::make('amount')
                ->label('Opening Balance')
                ->numeric()
                ->prefix('PKR')
                ->default(0)
                ->required()
                ->helperText('The starting balance of this account before any transfers or transactions were recorded here.')
                ->disabled(fn (?Account $record): bool => $record !== null)
                ->dehydrated(fn (?Account $record): bool => $record === null),

            TextInput::make('oversee_by_id')
                ->label('Overseen By (Employee ID)')
                ->required(),

            Toggle::make('is_active')
                ->default(true),

            Placeholder::make('current_balance')
                ->label('Current Balance')
                ->visible(fn (?Account $record): bool => $record !== null)
                ->content(fn (?Account $record): string => $record ? 'PKR '.number_format($record->current_balance, 2) : '-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn ($state): string => Account::TYPES[$state] ?? (string) $state)
                    ->badge(),
                TextColumn::make('account_number')
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Opening Balance')
                    ->prefix('PKR ')
                    ->numeric(decimalPlaces: 2)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('current_balance')
                    ->label('Current Balance')
                    ->prefix('PKR ')
                    ->numeric(decimalPlaces: 2),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(Account::TYPES),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                Action::make('ledger')
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->color('gray')
                    ->url(fn (Account $record): string => JournalEntryResource::getUrl('index', ['filters' => ['account' => ['value' => $record->id]]])),
                EditAction::make(),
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
            'index' => ListAccounts::route('/'),
            'create' => CreateAccount::route('/create'),
            'edit' => EditAccount::route('/{record}/edit'),
        ];
    }
}
