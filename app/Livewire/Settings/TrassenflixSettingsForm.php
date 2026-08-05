<?php

namespace App\Livewire\Settings;

use App\Services\TrassenFlixSyncService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Schema;
use Livewire\Component;

class TrassenflixSettingsForm extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = current_tenant()->trassenflix_settings ?? [];

        $this->form->fill([
            'trassenflix_url' => $settings['url'] ?? null,
            'trassenflix_api_token' => $settings['api_token'] ?? null,
            'trassenflix_admin_token' => $settings['admin_token'] ?? null,
            'trassenflix_webhook_secret' => $settings['webhook_secret'] ?? null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('trassenflix_url')
                    ->label('TrassenFlix URL')
                    ->url()
                    ->maxLength(500)
                    ->placeholder('https://trassen.example.com')
                    ->helperText('Basis-URL des TrassenFlix-Systems ohne abschließenden Schrägstrich.'),

                TextInput::make('trassenflix_api_token')
                    ->label('Planner-API-Token')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText('Token eines TrassenFlix-Planers – wird für Status-Updates und Datei-Sync verwendet.'),

                TextInput::make('trassenflix_admin_token')
                    ->label('Admin-Token (Stammdaten-Sync)')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText('Muss mit dem Wert unter Admin → Einstellungen → "Railsky Admin-Token" in TrassenFlix übereinstimmen (dort in der settings-Tabelle gespeichert, nicht in config.php).'),

                TextInput::make('trassenflix_webhook_secret')
                    ->label('Webhook-Secret')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText('Bearer-Token den TrassenFlix bei Webhook-Aufrufen senden muss. In TrassenFlix unter Admin → Webhooks konfigurieren.'),

                Placeholder::make('trassenflix_webhook_url')
                    ->label('Railsky Webhook-URL für TrassenFlix')
                    ->content(fn () => url('/api/v1/trassenflix/webhook'))
                    ->helperText('Diese URL in TrassenFlix Admin → Webhooks eintragen (Methode: POST, alle Events aktivieren).'),

                SchemaActions::make([
                    Action::make('sync_master_data')
                        ->label('Stammdaten nach TrassenFlix synchronisieren')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Stammdaten synchronisieren?')
                        ->modalDescription('Alle InfLines (Strecken), InfElements (Betriebsstellen) und InfRailwayOperators (EVU-Kunden) werden nach TrassenFlix übertragen. Bereits vorhandene Einträge werden aktualisiert.')
                        ->action(fn () => $this->syncMasterDataToTrassenFlix()),
                ])->columnSpanFull(),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        current_tenant()->update([
            'trassenflix_settings' => [
                'url' => $data['trassenflix_url'] ?? null,
                'api_token' => $data['trassenflix_api_token'] ?? null,
                'admin_token' => $data['trassenflix_admin_token'] ?? null,
                'webhook_secret' => $data['trassenflix_webhook_secret'] ?? null,
            ],
        ]);

        Notification::make()
            ->title(__('railsky.pages.tenant_settings.settings_saved'))
            ->success()
            ->send();
    }

    public function syncMasterDataToTrassenFlix(): void
    {
        $tenant = current_tenant();
        $settings = $tenant->trassenflix_settings ?? [];

        if (empty($settings['url']) || empty($settings['admin_token'])) {
            Notification::make()
                ->danger()
                ->title(__('railsky.pages.tenant_settings.trassenflix.not_configured_title'))
                ->body(__('railsky.pages.tenant_settings.trassenflix.not_configured_body'))
                ->send();

            return;
        }

        try {
            $result = app(TrassenFlixSyncService::class)->syncAllMasterData($tenant);

            Notification::make()
                ->success()
                ->title(__('railsky.pages.tenant_settings.trassenflix.sync_success_title'))
                ->body(__('railsky.pages.tenant_settings.trassenflix.sync_success_body', [
                    'companies' => $result['companies'],
                    'routes' => $result['routes'],
                    'locations' => $result['locations'],
                ]))
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.pages.tenant_settings.trassenflix.sync_failed_title'))
                ->body($e->getMessage())
                ->persistent()
                ->send();
        }
    }

    public function render()
    {
        return view('livewire.settings.trassenflix-settings-form');
    }
}
