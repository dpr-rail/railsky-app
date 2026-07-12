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
                    ->label(__('railsky.labels.function_name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('code')
                    ->label(__('railsky.labels.function_code'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),

                Textarea::make('description')
                    ->label(__('railsky.fields.description'))
                    ->rows(3)
                    ->columnSpanFull(),

                Toggle::make('requires_medical_exam')
                    ->label(__('railsky.labels.requires_medical_exam'))
                    ->default(false),

                Toggle::make('is_safety_critical')
                    ->label(__('railsky.labels.is_safety_critical'))
                    ->default(false),

                Toggle::make('is_driver_function')
                    ->label(__('railsky.labels.is_driver_function'))
                    ->helperText(__('railsky.help.single_train_driver_function'))
                    ->default(false),

                Toggle::make('is_active')
                    ->label(__('railsky.fields.active'))
                    ->default(true),

                TextInput::make('sort_order')
                    ->label(__('railsky.labels.sort_order'))
                    ->numeric()
                    ->default(0),
            ]);
    }
}
