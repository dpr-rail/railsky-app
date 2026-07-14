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
                    ->label(__('railsky.training.labels.form_name')),

                Forms\Components\Textarea::make('description')
                    ->rows(2)
                    ->label(__('railsky.labels.description')),

                Forms\Components\Repeater::make('schema')
                    ->schema([
                        Forms\Components\TextInput::make('field_name')
                            ->required()
                            ->label(__('railsky.training.labels.field_name')),

                        Forms\Components\Select::make('field_type')
                            ->required()
                            ->options([
                                'text' => __('railsky.training.options.registration_field_type.text'),
                                'textarea' => __('railsky.training.options.registration_field_type.textarea'),
                                'number' => __('railsky.training.options.registration_field_type.number'),
                                'date' => __('railsky.training.options.registration_field_type.date'),
                                'datetime' => __('railsky.training.options.registration_field_type.datetime'),
                                'select' => __('railsky.training.options.registration_field_type.select'),
                                'checkbox' => __('railsky.training.options.registration_field_type.checkbox'),
                                'file' => __('railsky.training.options.registration_field_type.file'),
                            ])
                            ->label(__('railsky.training.labels.field_type'))
                            ->reactive(),

                        Forms\Components\TextInput::make('label')
                            ->required()
                            ->label(__('railsky.training.labels.field_label')),

                        Forms\Components\Toggle::make('required')
                            ->default(false)
                            ->label(__('railsky.training.labels.required')),

                        Forms\Components\Textarea::make('options')
                            ->rows(2)
                            ->label(__('railsky.training.labels.options_one_per_line'))
                            ->visible(fn (Get $get) => $get('field_type') === 'select')
                            ->helperText(t('railsky.training.help.options_one_per_line_simple_help')),

                        Forms\Components\TextInput::make('accept')
                            ->label(__('railsky.training.labels.accepted_file_types'))
                            ->helperText(t('railsky.training.help.accepted_file_types_help'))
                            ->visible(fn (Get $get) => $get('field_type') === 'file'),

                        Forms\Components\TextInput::make('max_size')
                            ->numeric()
                            ->suffix('MB')
                            ->label(__('railsky.training.labels.max_file_size'))
                            ->visible(fn (Get $get) => $get('field_type') === 'file'),
                    ])
                    ->columns(2)
                    ->label(__('railsky.training.labels.form_fields'))
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label(__('railsky.labels.active')),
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
                    ->label(__('railsky.training.labels.fields'))
                    ->formatStateUsing(fn ($state) => count($state ?? []).' field(s)'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('railsky.labels.active')),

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
            ->recordActions([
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
