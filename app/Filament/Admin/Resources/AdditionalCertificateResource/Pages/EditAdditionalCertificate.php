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
                ->label(__('railsky.actions.preview'))
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\Action::make('generate_certificate')
                ->label(__('railsky.actions.issue'))
                ->icon('heroicon-o-document-check')
                ->color('success')
                ->url(fn () => route('additional-certificate.generate', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\DeleteAction::make();

        } elseif ($this->record->status === 'valid') {
            // Preview, Suspend, and Revoke actions for valid
            $actions[] = Actions\Action::make('generate_preview')
                ->label(__('railsky.actions.preview'))
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn () => route('additional-certificate.generate-preview', ['employee' => $this->record->employee_id]))
                ->openUrlInNewTab();

            $actions[] = Actions\Action::make('suspend')
                ->label(__('railsky.actions.suspend'))
                ->icon('heroicon-o-pause')
                ->color('warning')
                ->form([
                    Forms\Components\Textarea::make('suspension_reason')
                        ->label(__('railsky.labels.suspension_justification'))
                        ->required()
                        ->rows(4)
                        ->helperText(__('railsky.help.suspension_justification_detail')),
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
                ->label(__('railsky.actions.revoke_certificate'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('revocation_reason')
                        ->label(__('railsky.labels.revocation_justification'))
                        ->required()
                        ->rows(4)
                        ->helperText(__('railsky.help.revocation_justification_detail')),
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
                ->label(__('railsky.actions.preview'))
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
                    ->description(__('railsky.help.additional_certificate_readonly'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(__('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                            )
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\DatePicker::make('issue_date')
                            ->label(__('railsky.labels.issued_date'))
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\DatePicker::make('expiry_date')
                            ->label(__('railsky.labels.expiry_date'))
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Placeholder::make('status_display')
                            ->label(__('railsky.labels.status'))
                            ->content(fn () => AdditionalCertificate::STATUSES[$this->record->status] ?? $this->record->status),

                        Forms\Components\Toggle::make('has_class_a')
                            ->label(__('railsky.labels.class_a'))
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Select::make('class_b_type')
                            ->label(__('railsky.labels.class_b_variant'))
                            ->options(AdditionalCertificate::CLASS_B_TYPES)
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.notes'))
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
