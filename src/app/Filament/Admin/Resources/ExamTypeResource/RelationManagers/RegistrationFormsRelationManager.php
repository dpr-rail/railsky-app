<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;

use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class RegistrationFormsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrationForms';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->label('Form Name'),

                Forms\Components\Textarea::make('description')
                    ->rows(2)
                    ->label('Description'),

                Forms\Components\Repeater::make('schema')
                    ->schema([
                        Forms\Components\TextInput::make('field_name')
                            ->required()
                            ->label('Field Name'),

                        Forms\Components\Select::make('field_type')
                            ->required()
                            ->options([
                                'text' => 'Text',
                                'textarea' => 'Text Area',
                                'number' => 'Number',
                                'date' => 'Date',
                                'datetime' => 'Date & Time',
                                'select' => 'Dropdown',
                                'checkbox' => 'Checkbox',
                                'file' => 'File Upload',
                            ])
                            ->label('Field Type')
                            ->reactive(),

                        Forms\Components\TextInput::make('label')
                            ->required()
                            ->label('Field Label'),

                        Forms\Components\Toggle::make('required')
                            ->default(false)
                            ->label('Required'),

                        Forms\Components\Textarea::make('options')
                            ->rows(2)
                            ->label('Options (one per line)')
                            ->visible(fn (Get $get) => $get('field_type') === 'select')
                            ->helperText('Enter each option on a new line'),

                        Forms\Components\TextInput::make('accept')
                            ->label('Accepted File Types')
                            ->helperText('e.g., .pdf,.jpg,.png')
                            ->visible(fn (Get $get) => $get('field_type') === 'file'),

                        Forms\Components\TextInput::make('max_size')
                            ->numeric()
                            ->suffix('MB')
                            ->label('Max File Size')
                            ->visible(fn (Get $get) => $get('field_type') === 'file'),
                    ])
                    ->columns(2)
                    ->label('Form Fields')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label('Active'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\TextColumn::make('schema')
                    ->label('Fields')
                    ->formatStateUsing(fn ($state) => count($state ?? []).' field(s)'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
