<?php

namespace App\Filament\Admin\Resources\ApiKeyResource\Pages;

use App\Filament\Admin\Resources\ApiKeyResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Split;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\TextEntry;
use Filament\Schemas\Schema;

class ViewApiKey extends ViewRecord
{
    protected static string $resource = ApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make()
                ->label('Revoke Key')
                ->modalHeading('Revoke API Key')
                ->modalDescription('This will immediately deactivate the API key. All requests using this key will be rejected.'),
        ];
    }

    public function schema(Schema $schema): Schema
    {
        $plainTextKey = session('api_key_plain_text');

        return $schema
            ->components([
                Section::make('API Key Information')
                    ->schema([
                        TextEntry::make('plain_text_key')
                            ->label('🔑 API Key (shown only once)')
                            ->state($plainTextKey)
                            ->visible(fn (): bool => $plainTextKey !== null)
                            ->color('success')
                            ->copyable()
                            ->copyMessage('API key copied to clipboard')
                            ->copyMessageDuration(2000)
                            ->badge()
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'text-lg font-mono bg-green-50 p-4 rounded-lg border-2 border-green-500',
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Name'),

                                TextEntry::make('key_prefix')
                                    ->label('Key Prefix')
                                    ->formatStateUsing(fn (string $state): string => $state . '...')
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('is_active')
                                    ->label('Status')
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive')
                                    ->badge()
                                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),

                                TextEntry::make('rate_limit')
                                    ->label('Rate Limit')
                                    ->suffix(' requests/hour')
                                    ->badge()
                                    ->color('primary'),
                            ]),
                    ]),

                Section::make('Module Access')
                    ->schema([
                        TextEntry::make('allowed_modules')
                            ->label('Allowed Modules')
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(function ($state) {
                                if (in_array('*', $state ?? [])) {
                                    return '⭐ All Modules';
                                }

                                // Map codes to names
                                return collect($state)->map(function ($code) {
                                    $item = \App\Models\BillableItem::where('code', $code)->first();
                                    return $item ? $item->name : $code;
                                })->join(', ');
                            })
                            ->badge()
                            ->color('primary'),

                        TextEntry::make('permissions')
                            ->label('API Permissions')
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(fn ($state): string =>
                                collect($state)->map(fn ($perm) => match ($perm) {
                                    'read' => '📖 Read (GET)',
                                    'write' => '✏️ Write (POST, PUT)',
                                    'delete' => '🗑️ Delete (DELETE)',
                                    default => $perm,
                                })->join(', ')
                            )
                            ->badge()
                            ->color('success'),
                    ]),

                Section::make('Security & Restrictions')
                    ->schema([
                        TextEntry::make('ip_whitelist')
                            ->label('IP Whitelist')
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(fn ($state): string =>
                                empty($state) ? '🌐 All IPs allowed' : implode(', ', $state)
                            )
                            ->badge()
                            ->color(fn ($state): string => empty($state) ? 'warning' : 'success'),

                        TextEntry::make('expires_at')
                            ->label('Expiration Date')
                            ->dateTime()
                            ->placeholder('Never expires')
                            ->badge()
                            ->color(function ($state) {
                                if (!$state) {
                                    return 'gray';
                                }
                                if ($state->isPast()) {
                                    return 'danger';
                                }
                                if ($state->diffInDays(now()) <= 30) {
                                    return 'warning';
                                }
                                return 'success';
                            }),
                    ]),

                Section::make('Usage Statistics')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('last_used_at')
                                    ->label('Last Used')
                                    ->dateTime()
                                    ->since()
                                    ->placeholder('Never used')
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('created_at')
                                    ->label('Created')
                                    ->dateTime()
                                    ->since()
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('createdBy.name')
                                    ->label('Created By')
                                    ->badge()
                                    ->color('primary'),
                            ]),
                    ]),

                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')
                            ->label('Internal Notes')
                            ->placeholder('No notes')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record): bool => !empty($record->notes)),
            ]);
    }
}
