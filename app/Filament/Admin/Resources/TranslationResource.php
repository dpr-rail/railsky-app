<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TranslationResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\Translation;
use Filament\Actions;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TranslationResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?string $model = Translation::class;

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.translation.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.translation.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.translation.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.sections.translation_details'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('key')
                                ->label(__('railsky.columns.key'))
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->helperText(t('railsky.help.translation_key_example'))
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                    if ($state && $get('locale') === 'en' && ! $get('value')) {
                                        $set('value', ucwords(str_replace(['_', '.'], [' ', ' '], $state)));
                                    }
                                }),

                            Select::make('locale')
                                ->label(__('railsky.columns.locale'))
                                ->required()
                                ->options([
                                    'en' => 'English (Default)',
                                    'de' => 'Deutsch (German)',
                                ])
                                ->default('en')
                                ->live(),

                            Textarea::make('value')
                                ->label(__('railsky.columns.value'))
                                ->required()
                                ->rows(4)
                                ->helperText(t('railsky.help.translated_text_placeholders'))
                                ->columnSpanFull(),

                            Select::make('group')
                                ->label(__('railsky.columns.group'))
                                ->required()
                                ->options([
                                    'general' => 'General System',
                                    'auth' => 'Authentication',
                                    'users' => 'User Management',
                                    'tenants' => 'Tenant Management',
                                    'permissions' => 'Permissions & Roles',
                                    'billing' => 'Billing & Subscriptions',
                                    'infrastructure' => 'Infrastructure Management (EIU)',
                                    'personnel' => 'Personnel Management (EVU)',
                                    'reports' => 'Reports & Analytics',
                                    'notifications' => 'Notifications',
                                    'validation' => 'Form Validation',
                                    'emails' => 'Email Templates',
                                    'api' => 'API Messages',
                                ])
                                ->default('general')
                                ->helperText(t('railsky.help.categorize_translations')),

                            Toggle::make('is_html')
                                ->label(__('railsky.labels.contains_html'))
                                ->helperText(t('railsky.help.contains_html_markup')),

                            Toggle::make('is_system')
                                ->label(__('railsky.labels.system_translation'))
                                ->helperText(t('railsky.help.system_translations_protected')),
                        ]),
                ]),

            Section::make(__('railsky.sections.placeholders_variables'))
                ->schema([
                    KeyValue::make('placeholders')
                        ->label(__('railsky.labels.available_placeholders'))
                        ->keyLabel('Placeholder')
                        ->valueLabel('Description')
                        ->helperText(t('railsky.help.define_placeholders'))
                        ->columnSpanFull(),
                ])
                ->collapsible(),

            Section::make(__('railsky.sections.context_notes'))
                ->schema([
                    Textarea::make('context')
                        ->label(__('railsky.labels.translation_context'))
                        ->rows(2)
                        ->helperText(t('railsky.help.translation_context_usage'))
                        ->columnSpanFull(),

                    Textarea::make('notes')
                        ->label(__('railsky.labels.translator_notes'))
                        ->rows(2)
                        ->helperText(t('railsky.help.translator_instructions'))
                        ->columnSpanFull(),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label(__('railsky.columns.key'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable()
                    ->copyMessage(__('railsky.messages.translation_key_copied')),

                BadgeColumn::make('locale')
                    ->label(__('railsky.columns.locale'))
                    ->colors([
                        'primary' => 'en',
                        'success' => 'de',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'en' => 'EN',
                        'de' => 'DE',
                        default => strtoupper($state)
                    }),

                TextColumn::make('value')
                    ->label(__('railsky.columns.value'))
                    ->searchable()
                    ->limit(60)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        return strlen($state) > 60 ? $state : null;
                    })
                    ->wrap(),

                TextColumn::make('group')
                    ->label(__('railsky.columns.group'))
                    ->badge()
                    ->colors([
                        'primary' => 'general',
                        'success' => ['users', 'auth'],
                        'warning' => ['tenants', 'billing'],
                        'info' => ['permissions', 'notifications'],
                        'secondary' => ['infrastructure', 'personnel'],
                        'danger' => ['validation', 'api'],
                    ])
                    ->sortable()
                    ->searchable(),

                BooleanColumn::make('is_html')
                    ->label(__('railsky.labels.html'))
                    ->toggleable(),

                BooleanColumn::make('is_system')
                    ->label(__('railsky.labels.system'))
                    ->toggleable(),

                TextColumn::make('completion_percentage')
                    ->label(__('railsky.labels.completion'))
                    ->getStateUsing(function (Translation $record): string {
                        $total = Translation::where('key', $record->key)->count();
                        $locales = ['en', 'de'];
                        $existing = Translation::where('key', $record->key)
                            ->whereIn('locale', $locales)
                            ->count();
                        $percentage = $total > 0 ? round(($existing / count($locales)) * 100) : 0;

                        return $percentage.'%';
                    })
                    ->badge()
                    ->colors([
                        'danger' => fn (string $state): bool => (int) str_replace('%', '', $state) < 50,
                        'warning' => fn (string $state): bool => (int) str_replace('%', '', $state) < 100,
                        'success' => fn (string $state): bool => (int) str_replace('%', '', $state) === 100,
                    ])
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label(__('railsky.labels.last_modified'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('locale')
                    ->options([
                        'en' => 'English',
                        'de' => 'German',
                    ]),

                Tables\Filters\SelectFilter::make('group')
                    ->options([
                        'general' => 'General System',
                        'auth' => 'Authentication',
                        'users' => 'User Management',
                        'tenants' => 'Tenant Management',
                        'permissions' => 'Permissions & Roles',
                        'billing' => 'Billing & Subscriptions',
                        'infrastructure' => 'Infrastructure Management',
                        'personnel' => 'Personnel Management',
                        'reports' => 'Reports & Analytics',
                        'notifications' => 'Notifications',
                        'validation' => 'Form Validation',
                        'emails' => 'Email Templates',
                        'api' => 'API Messages',
                    ]),

                Tables\Filters\TernaryFilter::make('is_html')
                    ->label('Contains HTML'),

                Tables\Filters\TernaryFilter::make('is_system')
                    ->label('System Translation'),

                Tables\Filters\Filter::make('missing_translations')
                    ->label(__('railsky.filters.missing_translations'))
                    ->query(fn (Builder $query): Builder => $query->whereNotExists(function ($query) {
                        $query->select(\DB::raw(1))
                            ->from('translations as t2')
                            ->whereRaw('t2.key = translations.key')
                            ->where('t2.locale', 'de');
                    })
                    ),
            ])
            ->recordActions([
                Actions\EditAction::make(),

                Actions\Action::make('create_missing_locales')
                    ->label(__('railsky.actions.create_missing'))
                    ->icon('heroicon-o-language')
                    ->color('warning')
                    ->visible(fn (Translation $record) => Translation::where('key', $record->key)->count() < 2)
                    ->action(function (Translation $record) {
                        $locales = ['en', 'de'];
                        $existingLocales = Translation::where('key', $record->key)->pluck('locale')->toArray();

                        foreach ($locales as $locale) {
                            if (! in_array($locale, $existingLocales)) {
                                Translation::create([
                                    'key' => $record->key,
                                    'locale' => $locale,
                                    'value' => $record->value, // Copy from source as template
                                    'group' => $record->group,
                                    'context' => $record->context,
                                    'notes' => 'Auto-generated - needs translation',
                                    'is_html' => $record->is_html,
                                    'is_system' => $record->is_system,
                                ]);
                            }
                        }

                        Notification::make()
                            ->title(__('railsky.admin.translation.messages.missing_created'))
                            ->success()
                            ->send();
                    }),

                Actions\Action::make('export_key')
                    ->label(__('railsky.actions.export_key'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->action(function (Translation $record) {
                        $translations = Translation::where('key', $record->key)->get();
                        $export = [];

                        foreach ($translations as $translation) {
                            $export[$translation->locale] = [
                                'value' => $translation->value,
                                'group' => $translation->group,
                                'context' => $translation->context,
                                'is_html' => $translation->is_html,
                            ];
                        }

                        $filename = 'translation_'.str_replace('.', '_', $record->key).'.json';

                        return response()->streamDownload(
                            fn () => print json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                            $filename,
                            ['Content-Type' => 'application/json']
                        );
                    }),

                Actions\DeleteAction::make()
                    ->before(function (Translation $record) {
                        if ($record->is_system) {
                            Notification::make()
                                ->title(__('railsky.admin.translation.messages.cannot_delete_system'))
                                ->danger()
                                ->send();

                            return false;
                        }
                    }),
            ])
            ->headerActions([
                Actions\Action::make('import_translations')
                    ->label(__('railsky.actions.import_translations'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->schema([
                        Select::make('format')
                            ->label(__('railsky.filters.import_format'))
                            ->required()
                            ->options([
                                'json' => 'JSON File',
                                'csv' => 'CSV File',
                                'laravel' => 'Laravel Language Files',
                            ])
                            ->default('json'),
                    ])
                    ->action(function (array $data) {
                        Notification::make()
                            ->title(__('railsky.admin.translation.messages.import_coming_soon'))
                            ->info()
                            ->send();
                    }),

                Actions\Action::make('export_all')
                    ->label(__('railsky.actions.export_all'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->schema([
                        Select::make('format')
                            ->label(__('railsky.filters.export_format'))
                            ->required()
                            ->options([
                                'json' => 'JSON Files (by locale)',
                                'csv' => 'CSV File',
                                'laravel' => 'Laravel Language Files',
                            ])
                            ->default('json'),

                        Select::make('locale')
                            ->label(__('railsky.filters.locale_optional'))
                            ->options([
                                'all' => 'All Locales',
                                'en' => 'English only',
                                'de' => 'German only',
                            ])
                            ->default('all'),
                    ])
                    ->action(function (array $data) {
                        Notification::make()
                            ->title(__('railsky.admin.translation.messages.export_started'))
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\BulkAction::make('change_group')
                        ->label(__('railsky.actions.change_group'))
                        ->icon('heroicon-o-tag')
                        ->color('warning')
                        ->schema([
                            Select::make('group')
                                ->label(__('railsky.filters.new_group'))
                                ->required()
                                ->options([
                                    'general' => 'General System',
                                    'auth' => 'Authentication',
                                    'users' => 'User Management',
                                    'tenants' => 'Tenant Management',
                                    'permissions' => 'Permissions & Roles',
                                    'billing' => 'Billing & Subscriptions',
                                    'infrastructure' => 'Infrastructure Management',
                                    'personnel' => 'Personnel Management',
                                    'reports' => 'Reports & Analytics',
                                    'notifications' => 'Notifications',
                                    'validation' => 'Form Validation',
                                    'emails' => 'Email Templates',
                                    'api' => 'API Messages',
                                ]),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->each->update(['group' => $data['group']]);

                            Notification::make()
                                ->title(__('railsky.admin.translation.messages.groups_updated'))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Actions\BulkAction::make('mark_system')
                        ->label(__('railsky.actions.mark_as_system'))
                        ->icon('heroicon-o-shield-check')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each->update(['is_system' => true]);

                            Notification::make()
                                ->title(__('railsky.admin.translation.messages.marked_as_system'))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Actions\DeleteBulkAction::make()
                        ->before(function (Collection $records) {
                            $systemTranslations = $records->filter(fn (Translation $record) => $record->is_system);

                            if ($systemTranslations->count() > 0) {
                                Notification::make()
                                    ->title(__('railsky.admin.translation.messages.cannot_delete_system_bulk'))
                                    ->body(__('railsky.admin.translation.messages.cannot_delete_system_bulk_body'))
                                    ->danger()
                                    ->send();

                                return false;
                            }
                        }),
                ]),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTranslations::route('/'),
            'create' => Pages\CreateTranslation::route('/create'),
            'edit' => Pages\EditTranslation::route('/{record}/edit'),
        ];
    }
}
