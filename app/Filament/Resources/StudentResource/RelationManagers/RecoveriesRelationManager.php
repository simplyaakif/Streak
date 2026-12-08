<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Models\Account;
use App\Models\BatchStudent;
use App\Models\Recovery;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecoveriesRelationManager extends RelationManager
{
    protected static string $relationship = 'recoveries';

    protected static ?string $title = 'Fee';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('batch_student_id')
                    ->label('Admission')
                    ->options(fn (): array => $this->getOwnerRecord()->admissions()->with('batch')->get()
                        ->mapWithKeys(fn (BatchStudent $admission): array => [$admission->id => $admission->batch?->title ?? "Admission #{$admission->id}"])
                        ->all())
                    ->required(),
                TextInput::make('amount')->numeric()->prefix('Rs')->required(),
                DatePicker::make('due_date')->required(),
                Toggle::make('is_paid')->label('Paid')->live()->inline(false),
                DatePicker::make('paid_on')->visible(fn (Get $get): bool => (bool) $get('is_paid')),
                Select::make('account_id')
                    ->label('Paid Into')
                    ->options(fn (): array => Account::query()->pluck('title', 'id')->all())
                    ->visible(fn (Get $get): bool => (bool) $get('is_paid')),
                TextInput::make('slip_number')->label('Slip #')->visible(fn (Get $get): bool => (bool) $get('is_paid')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutGlobalScope('without_special')->with(['batch', 'account']))
            ->defaultSort('due_date')
            ->columns([
                TextColumn::make('batch.title'),
                TextColumn::make('meta.installment_number')
                    ->label('Installment')
                    ->state(fn (Recovery $record): ?int => $record->meta['installment_number'] ?? null)
                    ->formatStateUsing(fn (?int $state): string => $state === 1 ? 'Admission Fee' : ($state ? "Installment #{$state}" : '—'))
                    ->badge(),
                TextColumn::make('amount')->numeric()->prefix('Rs ')->summarize(Sum::make()->prefix('Rs ')),
                TextColumn::make('due_date')->date()->sortable(),
                IconColumn::make('is_paid')->label('Paid')->boolean(),
                TextColumn::make('paid_on')->date(),
                TextColumn::make('account.title')->label('Account'),
                TextColumn::make('slip_number')->label('Slip #'),
            ])
            ->filters([
                TernaryFilter::make('is_paid')->label('Paid'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add recovery')
                    ->mutateDataUsing(function (array $data): array {
                        $admission = BatchStudent::query()->with('batch')->findOrFail($data['batch_student_id']);

                        return [
                            ...$data,
                            'batch_id' => $admission->batch_id,
                            'course_id' => $admission->batch?->course_id,
                            'meta' => ['installment_number' => Recovery::query()->withoutGlobalScopes()->where('batch_student_id', $admission->id)->count() + 1],
                        ];
                    }),
            ])
            ->recordActions([
                Action::make('pay')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (Recovery $record): bool => ! $record->is_paid)
                    ->fillForm(['paid_on' => now()->toDateString()])
                    ->schema([
                        Select::make('account_id')
                            ->label('Paid Into')
                            ->options(fn (): array => Account::query()->where('is_active', true)->pluck('title', 'id')->all())
                            ->required(),
                        TextInput::make('slip_number')->label('Transaction ID / Slip #'),
                        DatePicker::make('paid_on')->required(),
                    ])
                    ->action(function (Recovery $record, array $data): void {
                        $record->update([...$data, 'is_paid' => 1]);

                        Notification::make()->title('Payment recorded')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
