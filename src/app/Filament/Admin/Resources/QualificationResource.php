<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\QualificationResource\Pages;
use App\Models\EmployeeQualification;
use App\Models\QualificationType;
use App\Models\Employee;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class QualificationResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EmployeeQualification::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-clipboard-document-list";



    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.qualification.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.qualification.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.qualification.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.qualification_details'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(__('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),
                        Forms\Components\Select::make('qualification_type_id')
                            ->label(__('railsky.labels.qualification_type'))
                            ->relationship('qualificationType', 'name_de')
                            ->required(),
                        Forms\Components\TextInput::make('certificate_number')
                            ->label(__('railsky.labels.certificate_number')),
                        Forms\Components\DatePicker::make('issue_date')
                            ->label(__('railsky.labels.issue_date'))
                            ->required(),
                        Forms\Components\DatePicker::make('expiry_date')
                            ->label(__('railsky.labels.expiry_date')),
                        Forms\Components\TextInput::make('issuing_authority')
                            ->label(__('railsky.labels.issuing_authority')),
                        Forms\Components\Select::make('status')
                            ->label(__('railsky.labels.status'))
                            ->options([
                                'valid' => __('railsky.options.qualification_status.valid'),
                                'expiring' => __('railsky.options.qualification_status.expiring'),
                                'expired' => __('railsky.options.qualification_status.expired'),
                                'suspended' => __('railsky.options.qualification_status.suspended'),
                                'revoked' => __('railsky.options.qualification_status.revoked'),
                            ])
                            ->default('valid')
                            ->required(),
                        Forms\Components\DatePicker::make('last_refresher_date')
                            ->label(__('railsky.labels.last_refresher_date')),
                        Forms\Components\DatePicker::make('next_refresher_date')
                            ->label(__('railsky.labels.next_refresher_date')),
                        Forms\Components\FileUpload::make('document_path')
                            ->label(__('railsky.labels.document'))
                            ->directory('qualifications')
                            ->acceptedFileTypes(['application/pdf', 'image/*']),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.notes'))
                            ->rows(3),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(__('railsky.labels.employee_number'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employee.first_name')
                    ->label(__('railsky.labels.first_name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.last_name')
                    ->label(__('railsky.labels.last_name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('qualificationType.name_de')
                    ->label(__('railsky.labels.qualification'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('certificate_number')
                    ->label(__('railsky.labels.certificate_number'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('issue_date')
                    ->label(__('railsky.labels.issued'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(__('railsky.labels.expires'))
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => match (true) {
                        !$record->expiry_date => null,
                        $record->expiry_date->isPast() => 'danger',
                        $record->expiry_date->diffInDays() <= 30 => 'warning',
                        default => 'success'
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('railsky.labels.status'))
                    ->colors([
                        'success' => 'valid',
                        'warning' => 'expiring',
                        'danger' => ['expired', 'suspended', 'revoked'],
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'valid' => __('railsky.options.qualification_status.valid'),
                        'expiring' => __('railsky.options.qualification_status.expiring'),
                        'expired' => __('railsky.options.qualification_status.expired'),
                        'suspended' => __('railsky.options.qualification_status.suspended'),
                        'revoked' => __('railsky.options.qualification_status.revoked'),
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.labels.status'))
                    ->options([
                        'valid' => __('railsky.options.qualification_status.valid'),
                        'expiring' => __('railsky.options.qualification_status.expiring'),
                        'expired' => __('railsky.options.qualification_status.expired'),
                        'suspended' => __('railsky.options.qualification_status.suspended'),
                        'revoked' => __('railsky.options.qualification_status.revoked'),
                    ]),
                Tables\Filters\SelectFilter::make('qualification_type_id')
                    ->label(__('railsky.labels.qualification_type'))
                    ->relationship('qualificationType', 'name_de'),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label(__('railsky.filters.expiring_soon'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('expiry_date')
                        ->whereBetween('expiry_date', [now(), now()->addDays(60)])
                    ),
                Tables\Filters\Filter::make('expired')
                    ->label(__('railsky.filters.expired'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('expiry_date')
                        ->where('expiry_date', '<', now())
                    ),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('renew')
                    ->label(__('railsky.actions.renew'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'expiring' || $record->status === 'expired')
                    ->form([
                        Forms\Components\DatePicker::make('new_expiry_date')
                            ->label('Neues Ablaufdatum')
                            ->required(),
                        Forms\Components\TextInput::make('new_certificate_number')
                            ->label('Neue Zertifikatsnummer'),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'expiry_date' => $data['new_expiry_date'],
                            'certificate_number' => $data['new_certificate_number'] ?? $record->certificate_number,
                            'status' => 'valid',
                            'last_refresher_date' => now(),
                        ]);

                        Notification::make()
                            ->title('Qualifikation verlängert')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('expiry_date', 'asc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQualifications::route('/'),
            'create' => Pages\CreateQualification::route('/create'),
            'edit' => Pages\EditQualification::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('employee', function (Builder $query) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            });
    }

    public static function getNavigationBadge(): ?string
    {
        $expiringCount = static::getEloquentQuery()
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now(), now()->addDays(30)])
            ->count();

        return $expiringCount > 0 ? (string) $expiringCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getNavigationBadge() ? 'warning' : null;
    }
}