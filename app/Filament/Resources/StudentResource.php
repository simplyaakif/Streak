<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StudentResource\Pages\CreateStudent;
use App\Filament\Resources\StudentResource\Pages\EditStudent;
use App\Filament\Resources\StudentResource\Pages\ListStudents;
use App\Filament\Resources\StudentResource\RelationManagers\AdmissionsRelationManager;
use App\Filament\Resources\StudentResource\RelationManagers\RecoveriesRelationManager;
use App\Filament\Support\TableFilters;
use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Student;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static string | \UnitEnum | null $navigationGroup = 'Students Management';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('admissions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('father_name'),
                Select::make('gender')
                    ->options(Student::GENDER_SELECT),
                TextInput::make('nationality'),
                DatePicker::make('date_of_birth'),
                TextInput::make('cnic_passport')->label('CNIC / Passport'),
                TextInput::make('mobile')->tel()->required(),
                TextInput::make('email')
                    ->email(),
                Select::make('user_id')
                    ->label('Login account')
                    ->relationship('user', 'name')
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->description(fn (Student $record): ?string => $record->father_name)
                    ->searchable(['name', 'father_name'])
                    ->sortable(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('cnic_passport')->label('CNIC / Passport')->searchable()->toggleable(),
                TextColumn::make('gender')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'male' => 'info',
                        'female' => 'success',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('admissions_count')
                    ->label('Admissions')
                    ->badge()
                    ->sortable(),
                TextColumn::make('date_of_birth')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nationality')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label('Login account')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Registered')
                    ->sortable()
                    ->dateTime(),
            ])->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('gender')
                    ->options(Student::GENDER_SELECT),
                SelectFilter::make('batch')
                    ->label('Batch')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Batch::query()->pluck('title', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $batches): Builder => $query->whereHas('admissions', fn (Builder $query): Builder => $query->whereIn('batch_id', $batches)),
                    )),
                SelectFilter::make('course')
                    ->label('Course')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Course::query()->pluck('title', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $courses): Builder => $query->whereHas('admissions.batch', fn (Builder $query): Builder => $query->whereIn('course_id', $courses)),
                    )),
                SelectFilter::make('admission_status')
                    ->label('Admission status')
                    ->multiple()
                    ->options(BatchStudent::STATUS)
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $statuses): Builder => $query->whereHas('admissions', fn (Builder $query): Builder => $query->whereIn('batch_status', $statuses)),
                    )),
                TernaryFilter::make('special_batch')
                    ->label('Special batch')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('admissions', fn (Builder $query): Builder => $query->where('is_special', 1)),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('admissions', fn (Builder $query): Builder => $query->where('is_special', 1)),
                    ),
                Filter::make('fee_outstanding')
                    ->label('Fee outstanding')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('recoveries', fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')->where('is_paid', 0))),
                TableFilters::dateRange('created_at', 'Registered'),
                TrashedFilter::make(),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AdmissionsRelationManager::class,
            RecoveriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }

}
