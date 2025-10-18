<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\CombinationDiscountResource\Pages;
use App\Models\CombinationDiscount;
use App\Models\BillableItem;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use BackedEnum;

class CombinationDiscountResource extends Resource
{
    protected static ?string $model = CombinationDiscount::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Combination Discounts';

    public static function getLabel(): string
    {
        return 'Combination Discount';
    }

    public static function getPluralLabel(): string
    {
        return 'Combination Discounts';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.billing_subscriptions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Discount Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Discount Name')
                            ->required()
                            ->maxLength(255)
                            ->helperText('e.g., "EVU + EIU Bundle Discount"'),
                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->helperText('Describe when this discount applies'),
                    ])->columns(1),

                Section::make('Modules Included')
                    ->description('Select which modules must be purchased together to get this discount')
                    ->schema([
                        Forms\Components\CheckboxList::make('module_codes')
                            ->label('Required Modules')
                            ->options(fn () => BillableItem::modules()->pluck('name', 'code'))
                            ->required()
                            ->minItems(2)
                            ->helperText('Customer must purchase ALL selected modules to qualify for this discount')
                            ->columns(2)
                            ->gridDirection('row'),
                        Forms\Components\TextInput::make('min_modules')
                            ->label('Minimum Number of Modules')
                            ->numeric()
                            ->default(2)
                            ->minValue(2)
                            ->helperText('Minimum total modules the customer must have (useful for "any 2 modules" type discounts)'),
                    ])->columns(1),

                Section::make('Discount Settings')
                    ->schema([
                        Forms\Components\Select::make('discount_type')
                            ->label('Discount Type')
                            ->required()
                            ->options([
                                CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE => 'Percentage Discount',
                                CombinationDiscount::DISCOUNT_TYPE_FIXED => 'Fixed Amount (€)',
                            ])
                            ->live()
                            ->default(CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE),
                        Forms\Components\TextInput::make('discount_value')
                            ->label(fn ($get) => $get('discount_type') === CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE ? 'Discount Percentage (%)' : 'Discount Amount (€)')
                            ->required()
                            ->numeric()
                            ->step(0.01)
                            ->suffix(fn ($get) => $get('discount_type') === CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE ? '%' : '€')
                            ->helperText(fn ($get) => $get('discount_type') === CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE
                                ? 'e.g., 10 for 10% discount'
                                : 'e.g., 50 for €50 off'),
                    ])->columns(2),

                Section::make('Validity Period')
                    ->description('Optional: Set when this discount is valid. Leave blank for always active.')
                    ->schema([
                        Forms\Components\DatePicker::make('valid_from')
                            ->label('Valid From')
                            ->nullable(),
                        Forms\Components\DatePicker::make('valid_until')
                            ->label('Valid Until')
                            ->nullable()
                            ->after('valid_from'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive discounts will not be applied'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('modules_count')
                    ->label('Modules')
                    ->badge()
                    ->getStateUsing(fn ($record) => $record->modules->count())
                    ->color('info')
                    ->tooltip(fn ($record) => $record->modules->pluck('name')->join(', ')),
                Tables\Columns\TextColumn::make('discount_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE => 'Percentage',
                        CombinationDiscount::DISCOUNT_TYPE_FIXED => 'Fixed Amount',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE => 'success',
                        CombinationDiscount::DISCOUNT_TYPE_FIXED => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('discount_value')
                    ->label('Discount')
                    ->formatStateUsing(function ($record): string {
                        if ($record->discount_type === CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE) {
                            return $record->discount_value . '%';
                        }
                        return '€' . number_format($record->discount_value, 2);
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('valid_from')
                    ->label('Valid From')
                    ->date('d.m.Y')
                    ->placeholder('Always')
                    ->sortable(),
                Tables\Columns\TextColumn::make('valid_until')
                    ->label('Valid Until')
                    ->date('d.m.Y')
                    ->placeholder('Always')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
                Tables\Filters\SelectFilter::make('discount_type')
                    ->label('Discount Type')
                    ->options([
                        CombinationDiscount::DISCOUNT_TYPE_PERCENTAGE => 'Percentage',
                        CombinationDiscount::DISCOUNT_TYPE_FIXED => 'Fixed Amount',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->iconButton(),
                Actions\DeleteAction::make()
                    ->iconButton(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\ForceDeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListCombinationDiscounts::route('/'),
            'create' => Pages\CreateCombinationDiscount::route('/create'),
            'edit' => Pages\EditCombinationDiscount::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                \Illuminate\Database\Eloquent\SoftDeletingScope::class,
            ]);
    }
}
