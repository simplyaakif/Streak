<?php

namespace App\Filament\Resources\QueryResource\RelationManagers;

use App\Filament\Resources\QueryResource;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TimelinesRelationManager extends RelationManager
{
    protected static string $relationship = 'timelines';

    protected static ?string $title = 'Timeline';

    public function table(Table $table): Table
    {
        $users = User::query()->pluck('name', 'id');

        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('query_timeline.id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Status')->badge(),
                TextColumn::make('remarks')->wrap(),
                TextColumn::make('fw_date_time')->label('Next follow-up')->dateTime('d M Y h:i a'),
                TextColumn::make('user_id')
                    ->label('By')
                    ->formatStateUsing(fn ($state): string => $users[$state] ?? '—'),
                TextColumn::make('pivot.created_at')->label('Recorded')->dateTime(),
            ])
            ->headerActions([
                QueryResource::addFollowUpAction()
                    ->label('Add follow-up')
                    ->record(fn (): mixed => $this->getOwnerRecord()),
            ]);
    }
}
