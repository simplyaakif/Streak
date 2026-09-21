<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use App\Filament\Resources\TransferResource\Pages\ListTransfers;
use App\Filament\Resources\TransferResource\Pages\CreateTransfer;
use App\Filament\Resources\TransferResource\Pages;
use App\Models\Account;
use App\Models\Transfer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class TransferResource extends Resource
{
    protected static ?string $model = Transfer::class;

    protected static ?string $slug = 'transfers';

    protected static ?string $recordTitleAttribute = 'id';

    protected static string | \UnitEnum | null $navigationGroup = 'Finance Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('from_account_id')
                ->label('From Account')
                ->options(fn (): array => Account::query()->where('is_active', true)->pluck('title', 'id')->all())
                ->searchable()
                ->required()
                ->different('to_account_id'),

            Select::make('to_account_id')
                ->label('To Account')
                ->options(fn (Get $get): array => Account::query()
                    ->where('is_active', true)
                    ->when($get('from_account_id'), fn ($query, $id) => $query->whereKeyNot($id))
                    ->pluck('title', 'id')->all())
                ->searchable()
                ->required(),

            TextInput::make('amount')
                ->numeric()
                ->minValue(0.01)
                ->prefix('PKR')
                ->required(),

            DatePicker::make('transferred_on')
                ->default(now())
                ->required(),

            Textarea::make('note')
                ->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transferred_on')->date(),

                TextColumn::make('fromAccount.title')->label('From'),

                TextColumn::make('toAccount.title')->label('To'),

                TextColumn::make('amount')
                    ->prefix('PKR ')
                    ->numeric(decimalPlaces: 2),

                TextColumn::make('note')->limit(40),

                TextColumn::make('createdBy.name')->label('Recorded By'),
            ])
            ->defaultSort('transferred_on', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransfers::route('/'),
            'create' => CreateTransfer::route('/create'),
        ];
    }
}
