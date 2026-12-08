<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BatchStudentResource\Pages\CreateBatchStudent;
use App\Filament\Resources\BatchStudentResource\Pages\EditBatchStudent;
use App\Filament\Resources\BatchStudentResource\Pages\ListBatchStudents;
use App\Filament\Support\TableFilters;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

class BatchStudentResource extends Resource
{
    protected static ?string $model = BatchStudent::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'Admissions';
    protected static string | \UnitEnum | null $navigationGroup = 'Students Management';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student', 'batch.course'])
            ->withSum(['recoveries as total_fee' => fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')], 'amount')
            ->withSum(['recoveries as paid_fee' => fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')->where('is_paid', 1)], 'amount');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('student_id')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->required(),
                Select::make('batch_id')
                    ->relationship('batch', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('session_start_date'),
                DatePicker::make('session_end_date'),
                Select::make('batch_status')
                    ->label('Status')
                    ->options(BatchStudent::STATUS)
                    ->default(1)
                    ->required(),
                Toggle::make('is_special')
                    ->label('Special batch')
                    ->helperText('Special-batch fees are kept out of the regular recovery reports.')
                    ->inline(false),
                Textarea::make('status_comments')
                    ->label('Status comments')
                    ->placeholder('Reason for cancelling, or freeze start and expected end dates, with your name and today\'s date.')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('student.name')
                    ->description(fn (BatchStudent $record): ?string => $record->student?->father_name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.mobile')
                    ->label('Mobile')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('batch.title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('batch.course.title')
                    ->label('Course')
                    ->toggleable(),
                TextColumn::make('batch_status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state): string => BatchStudent::STATUS[$state] ?? (string) $state)
                    ->badge()
                    ->color(fn ($state): string => TableFilters::admissionStatusColor($state))
                    ->sortable(),
                TextColumn::make('is_special')
                    ->label('Special')
                    ->formatStateUsing(fn ($state): string => $state ? 'Special Batch' : '')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('total_fee')
                    ->label('Fee')
                    ->numeric()
                    ->prefix('Rs ')
                    ->sortable(),
                TextColumn::make('paid_fee')
                    ->label('Paid')
                    ->numeric()
                    ->prefix('Rs ')
                    ->sortable(),
                TextColumn::make('balance')
                    ->label('Balance')
                    ->state(fn (BatchStudent $record): float => (float) $record->total_fee - (float) $record->paid_fee)
                    ->numeric()
                    ->prefix('Rs ')
                    ->color(fn (float $state): ?string => $state > 0 ? 'danger' : null),
                TextColumn::make('session_start_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('session_end_date')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status_comments')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Admitted on')
                    ->sortable()
                    ->dateTime()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('batch_status')
                    ->label('Status')
                    ->multiple()
                    ->options(BatchStudent::STATUS),
                TernaryFilter::make('is_special')
                    ->label('Special batch'),
                SelectFilter::make('batch_id')
                    ->label('Batch')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Batch::query()->pluck('title', 'id')->all()),
                SelectFilter::make('course')
                    ->label('Course')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Course::query()->pluck('title', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $courses): Builder => $query->whereHas('batch', fn (Builder $query): Builder => $query->whereIn('course_id', $courses)),
                    )),
                Filter::make('has_balance')
                    ->label('Fee outstanding')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('recoveries', fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')->where('is_paid', 0))),
                TableFilters::dateRange('created_at', 'Admitted'),
                TableFilters::dateRange('session_start_date', 'Session start'),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                Action::make('student')
                    ->icon(Heroicon::OutlinedUser)
                    ->color('gray')
                    ->url(fn (BatchStudent $record): string => StudentResource::getUrl('edit', ['record' => $record->student_id])),
                Action::make('recoveries')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('gray')
                    ->url(fn (BatchStudent $record): string => RecoveryResource::getUrl('index', [
                        'filters' => ['special_batch' => ['value' => ''], 'batch_id' => ['values' => [$record->batch_id]]],
                        'search' => $record->student?->name,
                    ])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('change_status')
                        ->label('Change status')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->schema([
                            Select::make('batch_status')->label('Status')->options(BatchStudent::STATUS)->required(),
                        ])
                        ->action(fn (EloquentCollection $records, array $data) => $records->each->update(['batch_status' => $data['batch_status']]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('mark_special')
                        ->label('Mark as special batch')
                        ->icon(Heroicon::OutlinedStar)
                        ->action(fn (EloquentCollection $records) => $records->each->update(['is_special' => true]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unmark_special')
                        ->label('Remove special batch')
                        ->icon(Heroicon::OutlinedXMark)
                        ->action(fn (EloquentCollection $records) => $records->each->update(['is_special' => false]))
                        ->deselectRecordsAfterCompletion(),
                    ExportBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatchStudents::route('/'),
            'create' => CreateBatchStudent::route('/create'),
            'edit' => EditBatchStudent::route('/{record}/edit'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
