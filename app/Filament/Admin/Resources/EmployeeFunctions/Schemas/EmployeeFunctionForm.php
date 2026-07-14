<?php

namespace App\Filament\Admin\Resources\EmployeeFunctions\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmployeeFunctionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(t('railsky.labels.function_name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('code')
                    ->label(t('railsky.labels.function_code'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),

                Textarea::make('description')
                    ->label(t('railsky.fields.description'))
                    ->rows(3)
                    ->columnSpanFull(),

                Toggle::make('requires_medical_exam')
                    ->label(t('railsky.labels.requires_medical_exam'))
                    ->default(false),

                Toggle::make('is_safety_critical')
                    ->label(t('railsky.labels.is_safety_critical'))
                    ->default(false),

                Toggle::make('is_driver_function')
                    ->label(t('railsky.labels.is_driver_function'))
                    ->helperText(t('railsky.help.single_train_driver_function'))
                    ->default(false),

                Toggle::make('is_active')
                    ->label(t('railsky.fields.active'))
                    ->default(true),

                TextInput::make('sort_order')
                    ->label(t('railsky.labels.sort_order'))
                    ->numeric()
                    ->default(0),
            ]);
    }
}
