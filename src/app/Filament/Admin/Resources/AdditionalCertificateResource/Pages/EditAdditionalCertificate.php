<?php

namespace App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;

use App\Filament\Admin\Resources\AdditionalCertificateResource;
use App\Models\AdditionalCertificate;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

class EditAdditionalCertificate extends EditRecord
{
    protected static string $resource = AdditionalCertificateResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\ViewAction::make(),
        ];

        // Actions based on status
        if ($this->record->status === 'in_progress' || !$this->record->status) {
            // Preview and Issue actions for in_progress
            $actions[] = Actions\Action::make('generate_preview')
                ->label('Vorschau')
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\Action::make('generate_certificate')
                ->label('Ausgabe')
                ->icon('heroicon-o-document-check')
                ->color('success')
                ->url(fn () => route('additional-certificate.generate', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\DeleteAction::make();

        } elseif ($this->record->status === 'valid') {
            // Preview, Suspend, and Revoke actions for valid
            $actions[] = Actions\Action::make('generate_preview')
                ->label('Vorschau')
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\Action::make('suspend')
                ->label('Aussetzen')
                ->icon('heroicon-o-pause')
                ->color('warning')
                ->form([
                    Forms\Components\Textarea::make('suspension_reason')
                        ->label('Begründung für Aussetzung')
                        ->required()
                        ->rows(4)
                        ->helperText('Bitte geben Sie einen ausführlichen Grund für die Aussetzung an.'),
                ])
                ->action(function (array $data) {
                    $timestamp = now()->format('Y-m-d H:i:s');
                    $reason = "[{$timestamp}] AUSGESETZT: " . $data['suspension_reason'];

                    // Append to existing notes or create new
                    $existingNotes = $this->record->notes ? $this->record->notes . "\n\n" : '';

                    $this->record->update([
                        'status' => 'suspended',
                        'notes' => $existingNotes . $reason,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Zusatzbescheinigung ausgesetzt')
                        ->success()
                        ->send();
                });

            $actions[] = Actions\Action::make('revoke')
                ->label('Widerrufen')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('revocation_reason')
                        ->label('Begründung für Widerruf')
                        ->required()
                        ->rows(4)
                        ->helperText('Bitte geben Sie einen ausführlichen Grund für den Widerruf an.'),
                ])
                ->action(function (array $data) {
                    $timestamp = now()->format('Y-m-d H:i:s');
                    $reason = "[{$timestamp}] WIDERRUFEN: " . $data['revocation_reason'];

                    // Append to existing notes or create new
                    $existingNotes = $this->record->notes ? $this->record->notes . "\n\n" : '';

                    $this->record->update([
                        'status' => 'revoked',
                        'notes' => $existingNotes . $reason,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Zusatzbescheinigung widerrufen')
                        ->success()
                        ->send();
                });

        } else {
            // Only preview for suspended/revoked/expired
            $actions[] = Actions\Action::make('generate_preview')
                ->label('Vorschau')
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();
        }

        return $actions;
    }

    public function form(Schema $schema): Schema
    {
        // If certificate is valid, suspended, or revoked - make form read-only
        if ($this->record && in_array($this->record->status, ['valid', 'suspended', 'revoked'])) {
            return $schema->schema([
                Section::make('Zusatzbescheinigung (Schreibgeschützt)')
                    ->description('Diese Zusatzbescheinigung wurde bereits ausgegeben und kann nicht mehr bearbeitet werden. Nutzen Sie die Aktions-Buttons für Statusänderungen.')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label('Mitarbeiter')
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                            )
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Ausstellungsdatum')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\DatePicker::make('expiry_date')
                            ->label('Ablaufdatum')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Placeholder::make('status_display')
                            ->label('Status')
                            ->content(fn () => AdditionalCertificate::STATUSES[$this->record->status] ?? $this->record->status),

                        Forms\Components\Toggle::make('has_class_a')
                            ->label('Klasse A')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Select::make('class_b_type')
                            ->label('Klasse B-Variante')
                            ->options(AdditionalCertificate::CLASS_B_TYPES)
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Textarea::make('notes')
                            ->label('Notizen')
                            ->disabled()
                            ->dehydrated(false)
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
        }

        // For "in_progress" - use default form (full editing)
        return parent::form($schema);
    }
}