<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;
use App\Models\AuthorityReportSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class AuthorityReportSettingResource extends Resource
{
    protected static ?string $model = AuthorityReportSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Personalmanagement';

    protected static ?string $navigationLabel = 'Behördenmeldungen - Einstellungen';

    protected static ?int $navigationSort = 99;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Behördeneinstellungen')
                    ->description('Konfigurieren Sie die Einstellungen für Behördenmeldungen')
                    ->schema([
                        Forms\Components\TextInput::make('authority_email')
                            ->label('Email-Adresse der Behörde')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->helperText('Alle Behördenmeldungen werden an diese Email-Adresse gesendet.'),

                        Forms\Components\TextInput::make('competence_check_interval_months')
                            ->label('Intervall für Überprüfung der Fachkenntnisse (Monate)')
                            ->numeric()
                            ->required()
                            ->default(36)
                            ->minValue(1)
                            ->maxValue(120)
                            ->suffix('Monate')
                            ->helperText('Minimaler Abstand zwischen zwei Überprüfungsmeldungen'),

                        Forms\Components\TextInput::make('retention_period_years')
                            ->label('Aufbewahrungsfrist (Jahre)')
                            ->numeric()
                            ->required()
                            ->default(10)
                            ->minValue(1)
                            ->maxValue(50)
                            ->suffix('Jahre')
                            ->helperText('Wie lange sollen Meldungen archiviert werden?'),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('authority_email')
                    ->label('Behörden-Email')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('competence_check_interval_months')
                    ->label('Überprüfungsintervall')
                    ->formatStateUsing(fn ($state) => $state . ' Monate')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('interval_description')
                    ->label('Beschreibung')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('retention_period_years')
                    ->label('Aufbewahrungsfrist')
                    ->formatStateUsing(fn ($state) => $state . ' Jahre')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Zuletzt geändert')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                // No bulk actions for single-record resource
            ])
            ->emptyStateHeading('Keine Einstellungen vorhanden')
            ->emptyStateDescription('Erstellen Sie die Einstellungen für Behördenmeldungen')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Einstellungen erstellen'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAuthorityReportSettings::route('/'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', Auth::user()->tenant_id);
    }

    public static function canCreate(): bool
    {
        // Only allow creating if no settings exist for this tenant
        return !AuthorityReportSetting::where('tenant_id', Auth::user()->tenant_id)->exists();
    }

    public static function getNavigationBadge(): ?string
    {
        $hasSettings = AuthorityReportSetting::where('tenant_id', Auth::user()->tenant_id)->exists();
        return $hasSettings ? null : '!';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
