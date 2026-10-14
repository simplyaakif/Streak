<?php

namespace App\Filament\Pages;

use App\Mcp\Servers\PortalServer;
use App\Mcp\Tools\PortalTool;
use App\Models\McpAccess;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use ReflectionClass;

class McpPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.mcp';

    protected static ?string $navigationLabel = 'MCP';

    protected static ?string $title = 'MCP';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string | \UnitEnum | null $navigationGroup = 'Integrations';

    protected static ?string $slug = 'mcp';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super;
    }

    public function getServerUrl(): string
    {
        return url('/mcp');
    }

    /**
     * @return array<int, array{name: string, description: string, permission: string, writes: bool}>
     */
    public function getTools(): array
    {
        return collect(PortalServer::TOOLS)
            ->map(fn (string $class): PortalTool => app($class))
            ->map(fn (PortalTool $tool): array => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'permission' => $tool->permission() ?: 'Any user with MCP access',
                'writes' => (new ReflectionClass($tool))->getAttributes(IsReadOnly::class) === [],
            ])
            ->all();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(McpAccess::query()->with(['user.roles', 'grantedBy']))
            ->heading('Users with MCP access')
            ->description('Only these users can connect an AI assistant. Each user still only sees tools their roles permit.')
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (McpAccess $record): ?string => $record->user?->email)
                    ->searchable(),
                TextColumn::make('user.roles.title')
                    ->label('Roles')
                    ->badge(),
                ToggleColumn::make('is_enabled')
                    ->label('Enabled'),
                TextColumn::make('last_used_at')
                    ->label('Last used')
                    ->since()
                    ->placeholder('Never')
                    ->sortable(),
                TextColumn::make('grantedBy.name')
                    ->label('Granted by')
                    ->placeholder('—'),
                TextColumn::make('notes')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Granted')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at')
            ->headerActions([
                Action::make('grantAccess')
                    ->label('Grant access')
                    ->icon(Heroicon::Plus)
                    ->schema([
                        Select::make('user_id')
                            ->label('User')
                            ->options(fn (): array => User::query()
                                ->where('is_staff', 1)
                                ->whereDoesntHave('mcpAccess')
                                ->orderBy('name')
                                ->get(['id', 'name', 'email'])
                                ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} ({$user->email})"])
                                ->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('notes')
                            ->maxLength(255),
                    ])
                    ->action(function (array $data): void {
                        McpAccess::query()->create([
                            'user_id' => $data['user_id'],
                            'notes' => $data['notes'] ?? null,
                            'is_enabled' => true,
                            'granted_by' => auth()->id(),
                        ]);

                        Notification::make()->title('MCP access granted')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('signOutClients')
                    ->label('Sign out clients')
                    ->icon(Heroicon::ArrowRightStartOnRectangle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Revokes every token this user has issued to AI clients. They will need to reconnect and sign in again.')
                    ->action(function (McpAccess $record): void {
                        $record->user->revokeOAuthTokens();

                        Notification::make()->title('Connected clients signed out')->success()->send();
                    }),
                DeleteAction::make()
                    ->label('Remove')
                    ->modalDescription('Removes MCP access and signs out every connected AI client for this user.')
                    ->before(fn (McpAccess $record) => $record->user->revokeOAuthTokens()),
            ]);
    }
}
