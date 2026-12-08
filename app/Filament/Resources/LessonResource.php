<?php

namespace App\Filament\Resources;

use App\Filament\Support\TableFilters;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

use Filament\Schemas\Schema;
use App\Filament\Resources\LessonResource\Pages\ListLessons;
use App\Filament\Resources\LessonResource\Pages\CreateLesson;
use App\Filament\Resources\LessonResource\Pages\EditLesson;
use App\Filament\Resources\LessonResource\Pages;
use App\Models\Lesson;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $slug = 'lessons';

    protected static ?string $recordTitleAttribute = 'title';

    protected static string | \UnitEnum | null $navigationGroup = 'Academic Management';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required(),

            Textarea::make('short_description')->required(),

            Textarea::make('long_description')->required(),

            DatePicker::make('date'),

            Select::make('user_id')->relationship('user', 'name')->searchable()->required(),

            Select::make('batch_id')->relationship('batch', 'title')->searchable()->required(),

            Placeholder::make('created_at')->label('Created Date')->content(fn (?Lesson $record): string => $record?->created_at?->diffForHumans() ?? '-'),

            Placeholder::make('updated_at')->label('Last Modified Date')->content(fn (?Lesson $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'batch']))
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('short_description')->limit(50)->searchable()->toggleable(),
                TextColumn::make('date')->date()->sortable(),
                TextColumn::make('user.name')->label('Instructor')->searchable()->sortable(),
                TextColumn::make('batch.title')->searchable()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('date', 'desc')
            ->filters([
                SelectFilter::make('batch_id')->label('Batch')->relationship('batch', 'title')->multiple()->searchable()->preload(),
                SelectFilter::make('user_id')->label('Instructor')->relationship('user', 'name')->searchable()->preload(),
                TableFilters::dateRange('date', 'Lesson date'),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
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
            'index' => ListLessons::route('/'),
            'create' => CreateLesson::route('/create'),
            'edit' => EditLesson::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['user', 'batch']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [
            'title',
            'user.name',
        ];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->user) {
            $details['User'] = $record->user->name;
        }

        return $details;
    }
}
