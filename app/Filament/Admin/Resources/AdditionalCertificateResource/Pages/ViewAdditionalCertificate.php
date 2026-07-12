<?php

namespace App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;

use App\Filament\Admin\Resources\AdditionalCertificateResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ViewRecord;

class ViewAdditionalCertificate extends ViewRecord
{
    protected static string $resource = AdditionalCertificateResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\EditAction::make(),
        ];

        // Always show preview
        $actions[] = Actions\Action::make('generate_preview')
            ->label('Vorschau')
            ->icon('heroicon-o-eye')
            ->color('info')
            ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
            ->openUrlInNewTab();

        // Status-based actions
        if ($this->record->status === 'in_progress' || ! $this->record->status) {
            // Issue action for in_progress
            $actions[] = Actions\Action::make('generate_certificate')
                ->label('Ausgabe')
                ->icon('heroicon-o-document-check')
                ->color('success')
                ->url(fn () => route('additional-certificate.generate', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\DeleteAction::make();

        } elseif ($this->record->status === 'valid') {
            // Suspend and Revoke actions for valid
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
                    $reason = "[{$timestamp}] AUSGESETZT: ".$data['suspension_reason'];

                    $existingNotes = $this->record->notes ? $this->record->notes."\n\n" : '';

                    $this->record->update([
                        'status' => 'suspended',
                        'notes' => $existingNotes.$reason,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title(__('railsky.resources.additional_certificate.messages.suspended'))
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
                    $reason = "[{$timestamp}] WIDERRUFEN: ".$data['revocation_reason'];

                    $existingNotes = $this->record->notes ? $this->record->notes."\n\n" : '';

                    $this->record->update([
                        'status' => 'revoked',
                        'notes' => $existingNotes.$reason,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title(__('railsky.resources.additional_certificate.messages.revoked'))
                        ->success()
                        ->send();
                });
        }

        return $actions;
    }
}
