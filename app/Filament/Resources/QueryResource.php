<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QueryResource\Pages\CreateQuery;
use App\Filament\Resources\QueryResource\Pages\EditQuery;
use App\Filament\Resources\QueryResource\Pages\ListQueries;
use App\Filament\Resources\QueryResource\RelationManagers\TimelinesRelationManager;
use App\Filament\Support\TableFilters;
use App\Models\Query;
use App\Models\Timeline;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

class QueryResource extends Resource
{
    protected static ?string $model = Query::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';

    protected static string|\UnitEnum|null $navigationGroup = 'Query Management';

    /**
     * Adds the latest timeline entry's status and follow-up date to every row.
     */
    public static function getEloquentQuery(): Builder
    {
        $latest = fn (string $column) => DB::table('query_timeline')
            ->select($column)
            ->whereColumn('query_timeline.query_id', 'queries.id')
            ->orderByDesc('query_timeline.id')
            ->limit(1);

        return parent::getEloquentQuery()
            ->with(['courses', 'staff'])
            ->addSelect([
                'latest_timeline_id' => $latest('timeline_id'),
                'latest_follow_up_at' => $latest('fw_date_time'),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('mobile')->tel()->required(),
                TextInput::make('email')->email(),
                TextInput::make('telephone'),
                Textarea::make('address')->columnSpanFull(),
                Select::make('courses')
                    ->relationship('courses', 'title')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                Select::make('contact_type')
                    ->options(Query::contact_type),
                Select::make('reference')
                    ->label('Heard about us from')
                    ->options(Query::marketing),
                TextInput::make('p_timings')->label('Preferred timings'),
                Select::make('staff_user_id')
                    ->label('Entered by')
                    ->relationship('staff', 'name')
                    ->searchable()
                    ->default(fn (): ?int => auth()->id()),
                Textarea::make('remarks')->columnSpanFull(),
                Section::make('First contact')
                    ->description('Recorded as the first entry in the query timeline.')
                    ->visibleOn('create')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('initial_timeline_id')
                            ->label('Status')
                            ->options(fn (): array => Timeline::query()->orderBy('title')->pluck('title', 'id')->all())
                            ->default(1)
                            ->required()
                            ->dehydrated(false),
                        DateTimePicker::make('initial_follow_up_at')
                            ->label('Next follow-up')
                            ->seconds(false)
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('courses.title')
                    ->label('Courses')
                    ->badge(),
                TextColumn::make('latest_timeline_id')
                    ->label('Status')
                    ->formatStateUsing(fn ($state): string => self::timelineTitles()[$state] ?? '—')
                    ->badge()
                    ->color(fn ($state): string => match ((int) $state) {
                        5 => 'success',
                        6 => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('latest_follow_up_at')
                    ->label('Next follow-up')
                    ->dateTime('d M Y h:i a')
                    ->sortable()
                    ->color(fn ($state): ?string => $state && $state < now() ? 'danger' : null),
                TextColumn::make('contact_type_label')
                    ->label('Contact type')
                    ->toggleable(),
                TextColumn::make('staff.name')
                    ->label('Entered by')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('latest_status')
                    ->label('Current status')
                    ->multiple()
                    ->options(fn (): array => self::timelineTitles())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $statuses): Builder => $query->whereIn(
                            DB::raw('(select timeline_id from query_timeline where query_timeline.query_id = queries.id order by query_timeline.id desc limit 1)'),
                            $statuses,
                        ),
                    )),
                Filter::make('follow_up_due')
                    ->label('Follow-up due (today or overdue)')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where(
                        DB::raw('(select fw_date_time from query_timeline where query_timeline.query_id = queries.id order by query_timeline.id desc limit 1)'),
                        '<=',
                        now()->endOfDay(),
                    )),
                SelectFilter::make('courses')
                    ->relationship('courses', 'title')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                SelectFilter::make('contact_type')
                    ->options(Query::contact_type),
                SelectFilter::make('reference')
                    ->label('Heard about us from')
                    ->options(Query::marketing),
                SelectFilter::make('staff_user_id')
                    ->label('Entered by')
                    ->relationship('staff', 'name')
                    ->searchable(),
                TableFilters::dateRange('created_at', 'Created'),
                TrashedFilter::make(),
            ], FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                self::addFollowUpAction(),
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

    public static function addFollowUpAction(): Action
    {
        return Action::make('add_follow_up')
            ->label('Follow-up')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('info')
            ->schema([
                Select::make('timeline_id')
                    ->label('Status')
                    ->options(fn (): array => self::timelineTitles())
                    ->required(),
                Textarea::make('remarks')->required(),
                DateTimePicker::make('fw_date_time')
                    ->label('Next follow-up')
                    ->seconds(false),
            ])
            ->action(function (Query $record, array $data): void {
                $record->timelines()->attach($data['timeline_id'], [
                    'remarks' => $data['remarks'],
                    'fw_date_time' => $data['fw_date_time'] ?? null,
                    'user_id' => auth()->id(),
                ]);

                Notification::make()->title('Follow-up recorded')->success()->send();
            });
    }

    /**
     * @return array<int, string>
     */
    public static function timelineTitles(): array
    {
        return once(fn (): array => Timeline::query()->orderBy('title')->pluck('title', 'id')->all());
    }

    public static function getRelations(): array
    {
        return [
            TimelinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQueries::route('/'),
            'create' => CreateQuery::route('/create'),
            'edit' => EditQuery::route('/{record}/edit'),
        ];
    }
}
