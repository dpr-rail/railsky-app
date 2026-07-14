<?php

namespace App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;

use App\Filament\Admin\Resources\AdditionalCertificateResource;
use App\Models\AdditionalCertificate;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EditAdditionalCertificate extends EditRecord
{
    protected static string $resource = AdditionalCertificateResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\ViewAction::make(),
        ];

        // Actions based on status
        if ($this->record->status === 'in_progress' || ! $this->record->status) {
            // Preview and Issue actions for in_progress
            $actions[] = Actions\Action::make('generate_preview')
                ->label(t('railsky.actions.preview'))
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\Action::make('generate_certificate')
                ->label(t('railsky.actions.issue'))
                ->icon('heroicon-o-document-check')
                ->color('success')
                ->url(fn () => route('additional-certificate.generate', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\DeleteAction::make();

        } elseif ($this->record->status === 'valid') {
            // Preview, Suspend, and Revoke actions for valid
            $actions[] = Actions\Action::make('generate_preview')
                ->label(t('railsky.actions.preview'))
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\Action::make('suspend')
                ->label(t('railsky.actions.suspend'))
                ->icon('heroicon-o-pause')
                ->color('warning')
                ->form([
                    Forms\Components\Textarea::make('suspension_reason')
                        ->label(t('railsky.labels.suspension_justification'))
                        ->required()
                        ->rows(4)
                        ->helperText(t('railsky.help.suspension_justification_detail')),
                ])
                ->action(function (array $data) {
                    $timestamp = now()->format('Y-m-d H:i:s');
                    $reason = "[{$timestamp}] ".__('railsky.labels.suspended').': '.$data['suspension_reason'];

                    // Append to existing notes or create new
                    $existingNotes = $this->record->notes ? $this->record->notes."\n\n" : '';

                    $this->record->update([
                        'status' => 'suspended',
                        'notes' => $existingNotes.$reason,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title(__('railsky.notifications.certificate_suspended'))
                        ->success()
                        ->send();
                });

            $actions[] = Actions\Action::make('revoke')
                ->label(t('railsky.actions.revoke_certificate'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('revocation_reason')
                        ->label(t('railsky.labels.revocation_justification'))
                        ->required()
                        ->rows(4)
                        ->helperText(t('railsky.help.revocation_justification_detail')),
                ])
                ->action(function (array $data) {
                    $timestamp = now()->format('Y-m-d H:i:s');
                    $reason = "[{$timestamp}] ".__('railsky.labels.revoked').': '.$data['revocation_reason'];

                    // Append to existing notes or create new
                    $existingNotes = $this->record->notes ? $this->record->notes."\n\n" : '';

                    $this->record->update([
                        'status' => 'revoked',
                        'notes' => $existingNotes.$reason,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title(__('railsky.notifications.certificate_revoked'))
                        ->success()
                        ->send();
                });

        } else {
            // Only preview for suspended/revoked/expired
            $actions[] = Actions\Action::make('generate_preview')
                ->label(t('railsky.actions.preview'))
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
            return $schema->components([
                Section::make(__('railsky.sections.additional_certificate_readonly'))
                    ->description(t('railsky.help.additional_certificate_readonly'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                            )
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\DatePicker::make('issue_date')
                            ->label(t('railsky.labels.issued_date'))
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\DatePicker::make('expiry_date')
                            ->label(t('railsky.labels.expiry_date'))
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Placeholder::make('status_display')
                            ->label(t('railsky.labels.status'))
                            ->content(fn () => AdditionalCertificate::STATUSES[$this->record->status] ?? $this->record->status),

                        Forms\Components\Toggle::make('has_class_a')
                            ->label(t('railsky.labels.class_a'))
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Select::make('class_b_type')
                            ->label(t('railsky.labels.class_b_variant'))
                            ->options(AdditionalCertificate::CLASS_B_TYPES)
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Textarea::make('notes')
                            ->label(t('railsky.labels.notes'))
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
