<?php

namespace App\Livewire\Settings;

use App\Services\ReservailSyncService;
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

class ReservailSettingsForm extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = \App\Models\Settings::current()->reservail_settings ?? [];

        $this->form->fill([
            'reservail_url' => $settings['url'] ?? null,
            'reservail_api_token' => $settings['api_token'] ?? null,
            'reservail_admin_token' => $settings['admin_token'] ?? null,
            'reservail_webhook_secret' => $settings['webhook_secret'] ?? null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reservail_url')
                    ->label('Reservail URL')
                    ->url()
                    ->maxLength(500)
                    ->placeholder('https://trassen.example.com')
                    ->helperText('Basis-URL des Reservail-Systems ohne abschließenden Schrägstrich.'),

                TextInput::make('reservail_api_token')
                    ->label('Planner-API-Token')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText('Token eines Reservail-Planers – wird für Status-Updates und Datei-Sync verwendet.'),

                TextInput::make('reservail_admin_token')
                    ->label('Admin-Token (Stammdaten-Sync)')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText('Muss mit dem Wert unter Admin → Einstellungen → "Railsky Admin-Token" in Reservail übereinstimmen (dort in der settings-Tabelle gespeichert, nicht in config.php).'),

                TextInput::make('reservail_webhook_secret')
                    ->label('Webhook-Secret')
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText('Bearer-Token den Reservail bei Webhook-Aufrufen senden muss. In Reservail unter Admin → Webhooks konfigurieren.'),

                Placeholder::make('reservail_webhook_url')
                    ->label('Railsky Webhook-URL für Reservail')
                    ->content(fn () => url('/api/v1/reservail/webhook'))
                    ->helperText('Diese URL in Reservail Admin → Webhooks eintragen (Methode: POST, alle Events aktivieren).'),

                SchemaActions::make([
                    Action::make('sync_master_data')
                        ->label('Stammdaten nach Reservail synchronisieren')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Stammdaten synchronisieren?')
                        ->modalDescription('Alle Strecken, Betriebsstellen, EVU-Kunden, Serviceeinrichtungen sowie Tarife, Rabatte und Gebührenregeln werden nach Reservail übertragen (dort nicht mehr vorhandene Preisregeln werden entfernt). Bereits vorhandene Einträge werden aktualisiert.')
                        ->action(fn () => $this->syncMasterDataToReservail()),
                ])->columnSpanFull(),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        \App\Models\Settings::current()->update([
            'reservail_settings' => [
                'url' => $data['reservail_url'] ?? null,
                'api_token' => $data['reservail_api_token'] ?? null,
                'admin_token' => $data['reservail_admin_token'] ?? null,
                'webhook_secret' => $data['reservail_webhook_secret'] ?? null,
            ],
        ]);

        Notification::make()
            ->title(__('railsky.pages.tenant_settings.settings_saved'))
            ->success()
            ->send();
    }

    public function syncMasterDataToReservail(): void
    {
        $tenant = \App\Models\Settings::current();
        $settings = $tenant->reservail_settings ?? [];

        if (empty($settings['url']) || empty($settings['admin_token'])) {
            Notification::make()
                ->danger()
                ->title(__('railsky.pages.tenant_settings.reservail.not_configured_title'))
                ->body(__('railsky.pages.tenant_settings.reservail.not_configured_body'))
                ->send();

            return;
        }

        try {
            $result = app(ReservailSyncService::class)->syncAllMasterData($tenant);

            Notification::make()
                ->success()
                ->title(__('railsky.pages.tenant_settings.reservail.sync_success_title'))
                ->body(__('railsky.pages.tenant_settings.reservail.sync_success_body', [
                    'companies' => $result['companies'],
                    'routes' => $result['routes'],
                    'locations' => $result['locations'],
                    'facilities' => $result['service_facilities'] ?? 0,
                ]))
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->danger()
                ->title(__('railsky.pages.tenant_settings.reservail.sync_failed_title'))
                ->body($e->getMessage())
                ->persistent()
                ->send();
        }
    }

    public function render()
    {
        return view('livewire.settings.reservail-settings-form');
    }
}
