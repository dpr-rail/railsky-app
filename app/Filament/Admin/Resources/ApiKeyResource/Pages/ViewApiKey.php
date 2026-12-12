<?php

namespace App\Filament\Admin\Resources\ApiKeyResource\Pages;

use App\Filament\Admin\Resources\ApiKeyResource;
use App\Models\InstalledModule;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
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
                ->label(t('railsky.actions.revoke'))
                ->modalHeading(t('railsky.modals.revoke_api_key'))
                ->modalDescription(t('railsky.modals.revoke_api_key_description')),
        ];
    }

    public function schema(Schema $schema): Schema
    {
        $plainTextKey = session('api_key_plain_text');

        return $schema
            ->components([
                Section::make(__('railsky.sections.api_key_details'))
                    ->schema([
                        TextEntry::make('plain_text_key')
                            ->label('🔑 '.__('railsky.labels.api_key_shown_once'))
                            ->state($plainTextKey)
                            ->visible(fn (): bool => $plainTextKey !== null)
                            ->color('success')
                            ->copyable()
                            ->copyMessage(__('railsky.messages.key_prefix_copied'))
                            ->copyMessageDuration(2000)
                            ->badge()
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'text-lg font-mono bg-green-50 p-4 rounded-lg border-2 border-green-500',
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextEntry::make('name')
                                    ->label(t('railsky.fields.name')),

                                TextEntry::make('key_prefix')
                                    ->label(t('railsky.labels.key_prefix'))
                                    ->formatStateUsing(fn (string $state): string => $state.'...')
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('is_active')
                                    ->label(t('railsky.fields.status'))
                                    ->formatStateUsing(fn (bool $state): string => $state ? __('railsky.options.status.active') : __('railsky.options.status.inactive'))
                                    ->badge()
                                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),

                                TextEntry::make('rate_limit')
                                    ->label(t('railsky.labels.rate_limit'))
                                    ->suffix(' '.__('railsky.labels.requests_per_hour'))
                                    ->badge()
                                    ->color('primary'),
                            ]),
                    ]),

                Section::make(__('railsky.sections.module_access'))
                    ->schema([
                        TextEntry::make('allowed_modules')
                            ->label(t('railsky.labels.allowed_modules'))
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(function ($state) {
                                if (in_array('*', $state ?? [])) {
                                    return '⭐ '.__('railsky.options.all_modules');
                                }

                                $moduleNames = InstalledModule::query()
                                    ->modules()
                                    ->pluck('name', 'code');

                                return collect($state)->map(fn ($code) => $moduleNames[$code] ?? $code)->join(', ');
                            })
                            ->badge()
                            ->color('primary'),

                        TextEntry::make('permissions')
                            ->label(t('railsky.labels.api_permissions'))
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(fn ($state): string => collect($state)->map(fn ($perm) => match ($perm) {
                                'read' => '📖 '.__('railsky.options.permission.read'),
                                'write' => '✏️ '.__('railsky.options.permission.write'),
                                'delete' => '🗑️ '.__('railsky.options.permission.delete'),
                                default => $perm,
                            })->join(', ')
                            )
                            ->badge()
                            ->color('success'),
                    ]),

                Section::make(__('railsky.sections.security_restrictions'))
                    ->schema([
                        TextEntry::make('ip_whitelist')
                            ->label(t('railsky.labels.ip_whitelist'))
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(fn ($state): string => empty($state) ? '🌐 '.__('railsky.labels.all_ips_allowed') : implode(', ', $state)
                            )
                            ->badge()
                            ->color(fn ($state): string => empty($state) ? 'warning' : 'success'),

                        TextEntry::make('expires_at')
                            ->label(t('railsky.labels.expiration_date'))
                            ->dateTime()
                            ->placeholder(__('railsky.labels.never'))
                            ->badge()
                            ->color(function ($state) {
                                if (! $state) {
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

                Section::make(__('railsky.sections.usage_statistics'))
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('last_used_at')
                                    ->label(t('railsky.labels.last_used'))
                                    ->dateTime()
                                    ->since()
                                    ->placeholder(__('railsky.labels.never_used'))
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('created_at')
                                    ->label(t('railsky.fields.created_at'))
                                    ->dateTime()
                                    ->since()
                                    ->badge()
                                    ->color('gray'),

                                TextEntry::make('createdBy.name')
                                    ->label(t('railsky.labels.created_by'))
                                    ->badge()
                                    ->color('primary'),
                            ]),
                    ]),

                Section::make(__('railsky.sections.notes'))
                    ->schema([
                        TextEntry::make('notes')
                            ->label(t('railsky.labels.internal_notes'))
                            ->placeholder(__('railsky.labels.no_notes'))
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record): bool => ! empty($record->notes)),
            ]);
    }
}
