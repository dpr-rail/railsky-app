<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MonitoringEventTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\MonitoringEventType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class MonitoringEventTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = MonitoringEventType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.monitoring_event_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.monitoring_event_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.monitoring_event_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.event_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->alphaDash(),
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name_en'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_de'))
                            ->maxLength(255),
                        Forms\Components\Select::make('icon')
                            ->label(t('railsky.labels.icon'))
                            ->nullable()
                            ->searchable()
                            ->options(self::getHeroIcons())
                            ->helperText(t('railsky.help.select_icon_for_mobile_app'))
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.labels.description_en'))
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label(t('railsky.labels.description_de'))
                            ->rows(3),
                    ])->columns(2),

                Section::make(__('railsky.sections.visibility_rules'))
                    ->schema([
                        Forms\Components\Select::make('visible_to_roles')
                            ->label(t('railsky.labels.visible_to_roles'))
                            ->multiple()
                            ->options(Role::pluck('name', 'id')->toArray())
                            ->helperText(t('railsky.help.visible_to_all_roles')),
                    ]),

                Section::make(__('railsky.sections.evaluation_criteria'))
                    ->schema([
                        Forms\Components\Repeater::make('default_evaluation_criteria')
                            ->label(t('railsky.labels.default_evaluation_criteria'))
                            ->schema([
                                Forms\Components\TextInput::make('criterion')
                                    ->label(t('railsky.labels.criterion_name'))
                                    ->required(),
                                Forms\Components\Select::make('rating_type')
                                    ->label(t('railsky.labels.rating_type'))
                                    ->options([
                                        'numeric' => __('railsky.options.rating_type.numeric'),
                                        'likert_5' => __('railsky.options.rating_type.likert_5'),
                                        'performance' => __('railsky.options.rating_type.performance'),
                                        'presence' => __('railsky.options.rating_type.presence'),
                                        'custom' => __('railsky.options.rating_type.custom'),
                                    ])
                                    ->default('numeric')
                                    ->reactive(),
                                Forms\Components\KeyValue::make('custom_scale_options')
                                    ->label(t('railsky.labels.custom_scale_options'))
                                    ->keyLabel(__('railsky.labels.value'))
                                    ->valueLabel(__('railsky.labels.label'))
                                    ->visible(fn ($get) => $get('rating_type') === 'custom')
                                    ->default([
                                        '5' => __('railsky.options.rating_scale.excellent'),
                                        '4' => __('railsky.options.rating_scale.good'),
                                        '3' => __('railsky.options.rating_scale.satisfactory'),
                                        '2' => __('railsky.options.rating_scale.needs_improvement'),
                                        '1' => __('railsky.options.rating_scale.unacceptable'),
                                    ]),
                                Forms\Components\TextInput::make('weight')
                                    ->label(t('railsky.labels.weight_percent'))
                                    ->numeric()
                                    ->default(100),
                                Forms\Components\Textarea::make('description')
                                    ->label(t('railsky.labels.description'))
                                    ->rows(2),
                            ])
                            ->columns(2)
                            ->collapsible(),
                    ]),

                Section::make(__('railsky.sections.configuration'))
                    ->schema([
                        Forms\Components\Toggle::make('requires_location')
                            ->label(t('railsky.labels.location_required'))
                            ->default(false),
                        Forms\Components\Toggle::make('requires_documentation')
                            ->label(t('railsky.labels.documentation_required'))
                            ->default(false),
                        Forms\Components\Toggle::make('allows_scoring')
                            ->label(t('railsky.labels.allows_scoring'))
                            ->default(true),
                        Forms\Components\TextInput::make('default_max_score')
                            ->label(t('railsky.labels.default_max_score'))
                            ->numeric()
                            ->step(0.1)
                            ->default(100),
                        Forms\Components\TextInput::make('sort_order')
                            ->label(t('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.labels.is_active'))
                            ->default(true),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(t('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_de')
                    ->label(t('railsky.labels.name_de'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('icon')
                    ->label(t('railsky.labels.icon'))
                    ->icon(fn ($record) => $record->icon ?? 'heroicon-o-question-mark-circle')
                    ->color('primary')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('requires_location')
                    ->label(t('railsky.labels.location_required'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_documentation')
                    ->label(t('railsky.labels.documentation_required'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('allows_scoring')
                    ->label(t('railsky.labels.allows_scoring'))
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(t('railsky.labels.is_active')),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label(t('railsky.labels.sort_order'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(t('railsky.labels.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMonitoringEventTypes::route('/'),
            'create' => Pages\CreateMonitoringEventType::route('/create'),
            'view' => Pages\ViewMonitoringEventType::route('/{record}'),
            'edit' => Pages\EditMonitoringEventType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    /**
     * Get commonly used Heroicons for monitoring event types
     *
     * @return array<string, string>
     */
    protected static function getHeroIcons(): array
    {
        return [
            // ⭐ Most Common / Recommended
            'heroicon-o-calendar' => '📅 Kalender / Calendar',
            'heroicon-o-clipboard-document-check' => '📋 Checkliste / Checklist',
            'heroicon-o-eye' => '👁️ Beobachtung / Observation',
            'heroicon-o-shield-check' => '🛡️ Sicherheit / Safety Check',
            'heroicon-o-user-circle' => '👤 Person / Employee',
            'heroicon-o-clipboard-document-list' => '📋 Liste / List',
            'heroicon-o-clock' => '🕐 Zeit / Time',
            'heroicon-o-bell' => '🔔 Erinnerung / Reminder',

            // 🎓 Education & Training
            'heroicon-o-academic-cap' => '🎓 Schulung / Training',
            'heroicon-o-book-open' => '📖 Buch / Book',
            'heroicon-o-presentation-chart-bar' => '📊 Präsentation / Presentation',
            'heroicon-o-pencil-square' => '✏️ Notizen / Notes',

            // 🏥 Medical & Health
            'heroicon-o-beaker' => '🧪 Labor / Laboratory',
            'heroicon-o-heart' => '❤️ Gesundheit / Health',
            'heroicon-o-lifebuoy' => '🛟 Hilfe / Support',

            // 📋 Documents & Reports
            'heroicon-o-document' => '📄 Dokument / Document',
            'heroicon-o-document-text' => '📄 Bericht / Report',
            'heroicon-o-document-check' => '📄✅ Geprüftes Dokument / Verified Document',
            'heroicon-o-clipboard' => '📋 Zwischenablage / Clipboard',

            // ⚠️ Warnings & Alerts
            'heroicon-o-exclamation-triangle' => '⚠️ Warnung / Warning',
            'heroicon-o-exclamation-circle' => '❗ Wichtig / Important',
            'heroicon-o-bell-alert' => '🔔⚠️ Alarm / Alert',
            'heroicon-o-flag' => '🚩 Markierung / Flag',

            // ✅ Status & Checks
            'heroicon-o-check' => '✓ Erledigt / Done',
            'heroicon-o-check-circle' => '✅ Bestätigt / Confirmed',
            'heroicon-o-check-badge' => '✅ Geprüft / Verified',
            'heroicon-o-x-circle' => '❌ Abgelehnt / Rejected',

            // 👥 People & Teams
            'heroicon-o-user' => '👤 Benutzer / User',
            'heroicon-o-user-group' => '👥 Team / Group',
            'heroicon-o-users' => '👥 Personen / People',
            'heroicon-o-identification' => '🆔 Ausweis / ID',

            // 🏢 Buildings & Places
            'heroicon-o-building-office' => '🏢 Büro / Office',
            'heroicon-o-home' => '🏠 Zuhause / Home',
            'heroicon-o-map-pin' => '📍 Ort / Location',
            'heroicon-o-briefcase' => '💼 Arbeit / Work',

            // 🔧 Tools & Settings
            'heroicon-o-wrench' => '🔧 Werkzeug / Tool',
            'heroicon-o-wrench-screwdriver' => '🔧🪛 Wartung / Maintenance',
            'heroicon-o-cog' => '⚙️ Einstellungen / Settings',

            // 📊 Charts & Statistics
            'heroicon-o-chart-bar' => '📊 Statistik / Statistics',
            'heroicon-o-chart-pie' => '📊 Diagramm / Chart',
            'heroicon-o-arrow-trending-up' => '📈 Trend aufwärts / Trending Up',
            'heroicon-o-arrow-trending-down' => '📉 Trend abwärts / Trending Down',

            // 🔒 Security
            'heroicon-o-lock-closed' => '🔒 Gesperrt / Locked',
            'heroicon-o-lock-open' => '🔓 Entsperrt / Unlocked',
            'heroicon-o-key' => '🔑 Schlüssel / Key',
            'heroicon-o-finger-print' => '👆 Fingerabdruck / Fingerprint',

            // 💬 Communication
            'heroicon-o-chat-bubble-left' => '💬 Nachricht / Message',
            'heroicon-o-envelope' => '✉️ E-Mail / Email',
            'heroicon-o-phone' => '📞 Telefon / Phone',
            'heroicon-o-megaphone' => '📣 Ankündigung / Announcement',

            // 🎯 Actions
            'heroicon-o-play' => '▶️ Start / Play',
            'heroicon-o-play-circle' => '▶️ Starten / Start',
            'heroicon-o-pause' => '⏸️ Pause',
            'heroicon-o-stop' => '⏹️ Stopp / Stop',

            // ℹ️ Information
            'heroicon-o-information-circle' => 'ℹ️ Information',
            'heroicon-o-question-mark-circle' => '❓ Frage / Question',
            'heroicon-o-light-bulb' => '💡 Idee / Idea',

            // 📷 Media
            'heroicon-o-camera' => '📷 Kamera / Camera',
            'heroicon-o-photo' => '📷 Foto / Photo',
            'heroicon-o-video-camera' => '📹 Video',
            'heroicon-o-film' => '🎬 Film / Movie',

            // ⭐ Other Common
            'heroicon-o-star' => '⭐ Stern / Star',
            'heroicon-o-fire' => '🔥 Feuer / Fire',
            'heroicon-o-bolt' => '⚡ Blitz / Lightning',
            'heroicon-o-sparkles' => '✨ Funkeln / Sparkles',
            'heroicon-o-trophy' => '🏆 Pokal / Trophy',
            'heroicon-o-gift' => '🎁 Geschenk / Gift',
            'heroicon-o-rocket-launch' => '🚀 Start / Launch',
        ];
    }
}
