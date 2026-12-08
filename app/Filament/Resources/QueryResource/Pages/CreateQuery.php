<?php

namespace App\Filament\Resources\QueryResource\Pages;

use App\Filament\Resources\QueryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateQuery extends CreateRecord
{
    protected static string $resource = QueryResource::class;

    protected function afterCreate(): void
    {
        $this->record->timelines()->attach($this->data['initial_timeline_id'] ?? 1, [
            'remarks' => $this->record->remarks ?? 'Entry as new query',
            'fw_date_time' => $this->data['initial_follow_up_at'] ?? null,
            'user_id' => auth()->id(),
        ]);
    }
}
