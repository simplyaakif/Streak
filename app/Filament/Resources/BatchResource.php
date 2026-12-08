<?php

namespace App\Filament\Resources;

use App\Filament\Support\TableFilters;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\BatchResource\Pages\ListBatches;
use App\Filament\Resources\BatchResource\Pages\CreateBatch;
use App\Filament\Resources\BatchResource\Pages\EditBatch;
use App\Filament\Resources\BatchResource\Pages;
use App\Filament\Resources\BatchResource\RelationManagers;
use App\Models\Batch;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-inbox';
    protected static ?int $navigationSort = 5;

    protected static string | \UnitEnum | null $navigationGroup = 'Academic Management';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                TextInput::make('limit')->numeric(),
                TextInput::make('session_duration'),
                Textarea::make('description'),
                Select::make('course_id')
                    ->relationship('course', 'title'),
                TimePicker::make('time')->withoutSeconds(),
                Toggle::make('is_sale_skip'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('course')->withCount('activeStudents'))
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('course.title')->searchable()->sortable(),
                TextColumn::make('active_students_count')
                    ->label('Active students')
                    ->badge()
                    ->sortable(),
                TextColumn::make('limit')->sortable(),
                TextColumn::make('time'),
                TextColumn::make('session_duration')->toggleable(),
                ToggleColumn::make('is_sale_skip')->label('Sale skip'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('course_id')->label('Course')->relationship('course', 'title')->multiple()->preload()->searchable(),
                TernaryFilter::make('is_sale_skip')->label('Sale skip (individual)'),
                Filter::make('has_active_students')
                    ->label('With active students')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('activeStudents')),
                TableFilters::dateRange('created_at', 'Created'),
                TrashedFilter::make(),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('admissions')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('gray')
                    ->url(fn (Batch $record): string => BatchStudentResource::getUrl('index', ['filters' => ['batch_id' => ['values' => [$record->id]]]])),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatches::route('/'),
            'create' => CreateBatch::route('/create'),
            'edit' => EditBatch::route('/{record}/edit'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
