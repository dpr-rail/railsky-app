<?php

namespace App\Filament\Resources\AuthorityReports\Schemas;

use App\Models\AuthorityReport;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AuthorityReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('tenant.name')
                    ->label('Tenant'),
                TextEntry::make('employee.title')
                    ->label('Employee'),
                TextEntry::make('additionalCertificate.id')
                    ->label('Additional certificate')
                    ->placeholder('-'),
                TextEntry::make('employee_function_assignment_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('employee_monitoring_event_execution_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('report_type'),
                TextEntry::make('status'),
                TextEntry::make('thread_id')
                    ->placeholder('-'),
                TextEntry::make('parent.id')
                    ->label('Parent')
                    ->placeholder('-'),
                TextEntry::make('direction'),
                TextEntry::make('subject')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('body')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('pdf_path')
                    ->placeholder('-'),
                TextEntry::make('signatureUser.name')
                    ->label('Signature user')
                    ->placeholder('-'),
                TextEntry::make('email_to')
                    ->placeholder('-'),
                TextEntry::make('email_from')
                    ->placeholder('-'),
                TextEntry::make('sent_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('sentByUser.name')
                    ->label('Sent by user')
                    ->placeholder('-'),
                TextEntry::make('error_message')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('retry_count')
                    ->numeric(),
                TextEntry::make('last_retry_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (AuthorityReport $record): bool => $record->trashed()),
            ]);
    }
}
