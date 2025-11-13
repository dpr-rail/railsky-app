<?php

namespace App\Filament\Resources\AuthorityReports\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AuthorityReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->relationship('tenant', 'name')
                    ->required(),
                Select::make('employee_id')
                    ->relationship('employee', 'title')
                    ->required(),
                Select::make('additional_certificate_id')
                    ->relationship('additionalCertificate', 'id'),
                TextInput::make('employee_function_assignment_id')
                    ->numeric(),
                TextInput::make('employee_monitoring_event_execution_id')
                    ->numeric(),
                TextInput::make('report_type')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
                TextInput::make('thread_id'),
                Select::make('parent_id')
                    ->relationship('parent', 'id'),
                TextInput::make('direction')
                    ->required()
                    ->default('outgoing'),
                Textarea::make('subject')
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->columnSpanFull(),
                TextInput::make('pdf_path'),
                Select::make('signature_user_id')
                    ->relationship('signatureUser', 'name'),
                TextInput::make('timeline_data'),
                TextInput::make('attachments'),
                TextInput::make('email_to')
                    ->email(),
                TextInput::make('email_from')
                    ->email(),
                DateTimePicker::make('sent_at'),
                Select::make('sent_by_user_id')
                    ->relationship('sentByUser', 'name'),
                Textarea::make('error_message')
                    ->columnSpanFull(),
                TextInput::make('retry_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('last_retry_at'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
