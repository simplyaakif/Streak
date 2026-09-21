<?php

    namespace App\Filament\Resources\AccountResource\Pages;

    use Filament\Actions\DeleteAction;
    use App\Filament\Resources\AccountResource;
    use Filament\Resources\Pages\EditRecord;

    class EditAccount extends EditRecord {

        protected static string $resource = AccountResource::class;

        protected function getHeaderActions(): array
        {
            return [
                DeleteAction::make()
                    ->disabled(fn (): bool => $this->record->journalLines()->exists())
                    ->tooltip(fn (): ?string => $this->record->journalLines()->exists()
                        ? 'This account has recorded activity and cannot be deleted.'
                        : null),
            ];
        }
    }
