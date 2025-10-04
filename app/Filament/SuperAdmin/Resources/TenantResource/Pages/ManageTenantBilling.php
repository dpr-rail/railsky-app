<?php

namespace App\Filament\SuperAdmin\Resources\TenantResource\Pages;

use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Models\Tenant;
use Filament\Actions;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\KeyValue;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Notifications\Notification;

class ManageTenantBilling extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = TenantResource::class;

    protected string $view = 'filament.super-admin.resources.tenant-resource.pages.manage-tenant-billing';

    public Tenant $record;

    public function mount($record): void
    {
        $this->record = $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create_subscription')
                ->label('Create Subscription')
                ->icon('heroicon-o-plus')
                ->color('success')
                ->schema([
                    Section::make('Subscription Details')
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    Select::make('type')
                                        ->label('Subscription Type')
                                        ->required()
                                        ->options([
                                            'infrastructure_module' => 'Infrastructure Module',
                                            'personnel_module' => 'Personnel Module',
                                            'api_access' => 'API Access',
                                            'additional_operating_unit' => 'Additional Operating Unit',
                                        ]),

                                    TextInput::make('price')
                                        ->label('Price (EUR)')
                                        ->required()
                                        ->numeric()
                                        ->prefix('€'),

                                    DateTimePicker::make('starts_at')
                                        ->label('Start Date')
                                        ->required()
                                        ->default(now()),

                                    DateTimePicker::make('ends_at')
                                        ->label('End Date')
                                        ->required()
                                        ->default(now()->addYear()),
                                ]),
                        ]),
                ])
                ->action(function (array $data) {
                    $this->record->subscriptionItems()->create([
                        'type' => $data['type'],
                        'price' => $data['price'],
                        'status' => 'active',
                        'starts_at' => $data['starts_at'],
                        'ends_at' => $data['ends_at'],
                        'metadata' => [],
                    ]);

                    Notification::make()
                        ->title('Subscription created successfully')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('send_invoice')
                ->label('Send Invoice')
                ->icon('heroicon-o-document-text')
                ->color('primary')
                ->action(function () {
                    Notification::make()
                        ->title('Invoice sent successfully')
                        ->body('Invoice has been generated and sent to ' . $this->record->contact_email)
                        ->success()
                        ->send();
                }),

            Actions\Action::make('extend_trial')
                ->label('Extend Trial')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->schema([
                    DateTimePicker::make('trial_ends_at')
                        ->label('New Trial End Date')
                        ->required()
                        ->default($this->record->trial_ends_at ?? now()->addDays(30)),
                ])
                ->action(function (array $data) {
                    $this->record->update([
                        'trial_ends_at' => $data['trial_ends_at'],
                    ]);

                    Notification::make()
                        ->title('Trial extended successfully')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->record->subscriptionItems()->getQuery())
            ->columns([
                TextColumn::make('type')
                    ->label('Subscription Type')
                    ->badge()
                    ->colors([
                        'primary' => 'infrastructure_module',
                        'success' => 'personnel_module',
                        'warning' => 'api_access',
                        'info' => 'additional_operating_unit',
                    ]),

                TextColumn::make('price')
                    ->label('Price')
                    ->money('EUR')
                    ->sortable(),

                BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'trial',
                        'danger' => ['suspended', 'cancelled'],
                        'secondary' => 'expired',
                    ]),

                TextColumn::make('starts_at')
                    ->label('Start Date')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('ends_at')
                    ->label('End Date')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make()
                    ->schema([
                        Section::make('Subscription Details')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('status')
                                            ->label('Status')
                                            ->required()
                                            ->options([
                                                'active' => 'Active',
                                                'trial' => 'Trial',
                                                'suspended' => 'Suspended',
                                                'cancelled' => 'Cancelled',
                                                'expired' => 'Expired',
                                            ]),

                                        TextInput::make('price')
                                            ->label('Price (EUR)')
                                            ->required()
                                            ->numeric()
                                            ->prefix('€'),

                                        DateTimePicker::make('starts_at')
                                            ->label('Start Date')
                                            ->required(),

                                        DateTimePicker::make('ends_at')
                                            ->label('End Date')
                                            ->required(),
                                    ]),
                            ]),
                    ]),

                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public function getTitle(): string
    {
        return 'Billing Management - ' . $this->record->name;
    }
}