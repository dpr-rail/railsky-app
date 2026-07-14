<?php

namespace App\Filament\Admin\Resources\InfLineResource\RelationManagers;

use App\Models\InfUserLineAssignment;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class UserAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'userAssignments';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.labels.user_assignments');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label(__('railsky.labels.user'))
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\Select::make('role')
                    ->label(__('railsky.labels.role'))
                    ->options([
                        InfUserLineAssignment::ROLE_ADMIN => __('railsky.infrastructure.options.line_role.admin'),
                        InfUserLineAssignment::ROLE_EDITOR => __('railsky.infrastructure.options.line_role.editor'),
                        InfUserLineAssignment::ROLE_INSPECTOR => __('railsky.infrastructure.options.line_role.inspector'),
                        InfUserLineAssignment::ROLE_VIEWER => __('railsky.infrastructure.options.line_role.viewer'),
                    ])
                    ->required()
                    ->default(InfUserLineAssignment::ROLE_VIEWER),

                Forms\Components\Textarea::make('notes')
                    ->label(__('railsky.labels.notes'))
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user.name')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('railsky.labels.user'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label(__('railsky.labels.email'))
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\BadgeColumn::make('role')
                    ->label(__('railsky.labels.role'))
                    ->colors([
                        'danger' => InfUserLineAssignment::ROLE_ADMIN,
                        'warning' => InfUserLineAssignment::ROLE_EDITOR,
                        'info' => InfUserLineAssignment::ROLE_INSPECTOR,
                        'gray' => InfUserLineAssignment::ROLE_VIEWER,
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InfUserLineAssignment::ROLE_ADMIN => __('railsky.infrastructure.options.line_role.admin'),
                        InfUserLineAssignment::ROLE_EDITOR => __('railsky.infrastructure.options.line_role.editor'),
                        InfUserLineAssignment::ROLE_INSPECTOR => __('railsky.infrastructure.options.line_role.inspector'),
                        InfUserLineAssignment::ROLE_VIEWER => __('railsky.infrastructure.options.line_role.viewer'),
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('assigned_at')
                    ->label(__('railsky.labels.assigned_at'))
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignedBy.name')
                    ->label(__('railsky.labels.assigned_by'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label(__('railsky.labels.role'))
                    ->options([
                        InfUserLineAssignment::ROLE_ADMIN => __('railsky.infrastructure.options.line_role.admin'),
                        InfUserLineAssignment::ROLE_EDITOR => __('railsky.infrastructure.options.line_role.editor'),
                        InfUserLineAssignment::ROLE_INSPECTOR => __('railsky.infrastructure.options.line_role.inspector'),
                        InfUserLineAssignment::ROLE_VIEWER => __('railsky.infrastructure.options.line_role.viewer'),
                    ]),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['assigned_at'] = now();
                        $data['assigned_by_id'] = auth()->id();

                        return $data;
                    }),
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
