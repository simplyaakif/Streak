<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Filament\Support\TableFilters;
use App\Models\BatchStudent;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'admissions';

    protected static ?string $title = 'Admissions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('batch_id')
                    ->relationship('batch', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('batch_status')
                    ->label('Status')
                    ->options(BatchStudent::STATUS)
                    ->default(1)
                    ->required(),
                DatePicker::make('session_start_date')->default(now()),
                DatePicker::make('session_end_date'),
                Toggle::make('is_special')->label('Special batch'),
                Textarea::make('status_comments')->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('batch.course')
                ->withSum(['recoveries as total_fee' => fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')], 'amount')
                ->withSum(['recoveries as paid_fee' => fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')->where('is_paid', 1)], 'amount'))
            ->columns([
                TextColumn::make('batch.title')->searchable(),
                TextColumn::make('batch.course.title')->label('Course'),
                TextColumn::make('batch_status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state): string => BatchStudent::STATUS[$state] ?? (string) $state)
                    ->badge()
                    ->color(fn ($state): string => TableFilters::admissionStatusColor($state)),
                TextColumn::make('is_special')
                    ->label('Special')
                    ->formatStateUsing(fn ($state): string => $state ? 'Special Batch' : '')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('total_fee')->label('Fee')->numeric()->prefix('Rs '),
                TextColumn::make('paid_fee')->label('Paid')->numeric()->prefix('Rs '),
                TextColumn::make('session_start_date')->date(),
                TextColumn::make('session_end_date')->date(),
            ])
            ->filters([
                SelectFilter::make('batch_status')->label('Status')->options(BatchStudent::STATUS),
                TernaryFilter::make('is_special')->label('Special batch'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add admission'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
