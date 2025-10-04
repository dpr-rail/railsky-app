<?php

namespace App\Filament\Admin\Resources\EmployeeFunctions\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmployeeFunctionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Funktionsname')
                    ->required()
                    ->maxLength(255),

                TextInput::make('code')
                    ->label('Funktionscode')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),

                Textarea::make('description')
                    ->label('Beschreibung')
                    ->rows(3)
                    ->columnSpanFull(),

                Toggle::make('requires_medical_exam')
                    ->label('Erfordert medizinische Untersuchung')
                    ->default(false),

                Toggle::make('is_safety_critical')
                    ->label('Sicherheitskritische Funktion')
                    ->default(false),

                Toggle::make('is_driver_function')
                    ->label('Triebfahrzeugführer-Funktion')
                    ->helperText(__('railsky.help.single_train_driver_function'))
                    ->default(false),

                Toggle::make('is_active')
                    ->label('Aktiv')
                    ->default(true),

                TextInput::make('sort_order')
                    ->label('Sortierreihenfolge')
                    ->numeric()
                    ->default(0),
            ]);
    }
}
