<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RecoveryResource\Pages\CreateRecovery;
use App\Filament\Resources\RecoveryResource\Pages\EditRecovery;
use App\Filament\Resources\RecoveryResource\Pages\ListRecoveries;
use App\Filament\Support\TableFilters;
use App\Models\Account;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Recovery;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

class RecoveryResource extends Resource
{
    protected static ?string $model = Recovery::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Finance Management';

    /**
     * Streak shows every recovery, including the special-batch ones the model hides by default.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScope('without_special')
            ->with(['student', 'batch', 'account', 'batch_student']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('batch_student_id')
                    ->label('Admission')
                    ->relationship('batch_student', 'id', fn (Builder $query): Builder => $query->with(['student', 'batch']))
                    ->getOptionLabelFromRecordUsing(fn (BatchStudent $record): string => self::admissionLabel($record))
                    ->searchable(['id'])
                    ->getSearchResultsUsing(fn (string $search): array => BatchStudent::query()
                        ->with(['student', 'batch'])
                        ->whereHas('student', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%"))
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (BatchStudent $admission): array => [$admission->id => self::admissionLabel($admission)])
                        ->all())
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $admission = BatchStudent::query()->with('batch')->find($state);

                        if ($admission) {
                            $set('batch_id', $admission->batch_id);
                            $set('student_id', $admission->student_id);
                            $set('course_id', $admission->batch?->course_id);
                        }
                    })
                    ->required()
                    ->columnSpanFull(),
                Select::make('student_id')
                    ->relationship('student', 'name', fn (Builder $query): Builder => $query->withTrashed())
                    ->searchable()
                    ->required(),
                Select::make('batch_id')
                    ->relationship('batch', 'title', fn (Builder $query): Builder => $query->withTrashed())
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('course_id')
                    ->label('Course')
                    ->options(fn (): array => Course::query()->withTrashed()->pluck('title', 'id')->all())
                    ->searchable()
                    ->required(),
                TextInput::make('installment_number')
                    ->label('Installment Number')
                    ->numeric()
                    ->minValue(1)
                    ->helperText('1 = original admission fee, 2+ = subsequent recovery installment')
                    ->afterStateHydrated(fn (TextInput $component, ?Recovery $record) => $component->state($record?->meta['installment_number'] ?? null)),
                TextInput::make('amount')
                    ->numeric()
                    ->prefix('Rs')
                    ->required(),
                DatePicker::make('due_date')
                    ->required(),
                Toggle::make('is_paid')
                    ->label('Paid')
                    ->live()
                    ->columnSpanFull(),
                DatePicker::make('paid_on')
                    ->visible(fn (Get $get): bool => (bool) $get('is_paid')),
                Select::make('account_id')
                    ->label('Paid Into')
                    ->relationship('account', 'title')
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get): bool => (bool) $get('is_paid')),
                TextInput::make('slip_number')
                    ->label('Transaction ID / Slip #')
                    ->maxLength(255)
                    ->visible(fn (Get $get): bool => (bool) $get('is_paid')),
                TextInput::make('campus_id'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')
                    ->description(fn (Recovery $record): ?string => $record->student?->father_name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.mobile')
                    ->label('Mobile')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('batch.title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('batch_student.is_special')
                    ->label('Special')
                    ->formatStateUsing(fn ($state): string => $state ? 'Special Batch' : '')
                    ->badge()
                    ->color('warning')
                    ->toggleable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->prefix('Rs ')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->prefix('Rs ')),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable()
                    ->color(fn (Recovery $record): ?string => ! $record->is_paid && $record->due_date < now()->toDateString() ? 'danger' : null),
                IconColumn::make('is_paid')
                    ->label('Paid')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('meta.installment_number')
                    ->label('Installment')
                    ->state(fn (Recovery $record): ?int => $record->meta['installment_number'] ?? null)
                    ->formatStateUsing(fn (?int $state): string => match (true) {
                        $state === null => '—',
                        $state === 1 => 'Admission Fee',
                        default => "Installment #{$state}",
                    })
                    ->badge()
                    ->color(fn (?int $state): string => $state === 1 ? 'success' : 'gray'),
                TextColumn::make('batch_student.batch_status')
                    ->label('Admission')
                    ->formatStateUsing(fn ($state): string => BatchStudent::STATUS[$state] ?? '—')
                    ->badge()
                    ->color(fn ($state): string => TableFilters::admissionStatusColor($state))
                    ->toggleable(),
                TextColumn::make('paid_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('account.title')
                    ->label('Account')
                    ->toggleable(),
                TextColumn::make('slip_number')
                    ->label('Slip #')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('due_date', 'desc')
            ->filters([
                TernaryFilter::make('special_batch')
                    ->label('Special batch')
                    ->placeholder('All recoveries')
                    ->trueLabel('Special batches only')
                    ->falseLabel('Exclude special batches')
                    ->default(false)
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereRelation('batch_student', 'is_special', 1),
                        false: fn (Builder $query): Builder => $query->whereRelation('batch_student', 'is_special', 0),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                TernaryFilter::make('is_paid')
                    ->label('Paid'),
                Filter::make('overdue')
                    ->label('Overdue only')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('is_paid', 0)->whereDate('due_date', '<', now())),
                SelectFilter::make('batch_id')
                    ->label('Batch')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Batch::query()->pluck('title', 'id')->all()),
                SelectFilter::make('course_id')
                    ->label('Course')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Course::query()->pluck('title', 'id')->all()),
                SelectFilter::make('account_id')
                    ->label('Account')
                    ->options(fn (): array => Account::query()->pluck('title', 'id')->all()),
                SelectFilter::make('admission_status')
                    ->label('Admission status')
                    ->multiple()
                    ->options(BatchStudent::STATUS)
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $statuses): Builder => $query->whereHas('batch_student', fn (Builder $query): Builder => $query->whereIn('batch_status', $statuses)),
                    )),
                TableFilters::dateRange('due_date', 'Due'),
                TableFilters::dateRange('paid_on', 'Paid'),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                Action::make('pay')
                    ->label('Pay')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (Recovery $record): bool => ! $record->is_paid)
                    ->fillForm(fn (Recovery $record): array => [
                        'amount' => $record->amount,
                        'paid_on' => now()->toDateString(),
                    ])
                    ->schema([
                        TextInput::make('amount')->numeric()->prefix('Rs')->required(),
                        Select::make('account_id')
                            ->label('Paid Into')
                            ->options(fn (): array => Account::query()->where('is_active', true)->pluck('title', 'id')->all())
                            ->required(),
                        TextInput::make('slip_number')->label('Transaction ID / Slip #'),
                        DatePicker::make('paid_on')->label('Date of Payment')->required(),
                    ])
                    ->action(function (Recovery $record, array $data): void {
                        $record->update([...$data, 'is_paid' => 1]);

                        Notification::make()->title('Payment recorded')->success()->send();
                    }),
                Action::make('student')
                    ->icon(Heroicon::OutlinedUser)
                    ->color('gray')
                    ->url(fn (Recovery $record): ?string => $record->student_id ? StudentResource::getUrl('edit', ['record' => $record->student_id]) : null),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function admissionLabel(BatchStudent $admission): string
    {
        return sprintf('#%d — %s — %s', $admission->id, $admission->student?->name ?? 'Unknown student', $admission->batch?->title ?? 'Unknown batch');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecoveries::route('/'),
            'create' => CreateRecovery::route('/create'),
            'edit' => EditRecovery::route('/{record}/edit'),
        ];
    }
}
