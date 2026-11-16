<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfServiceOrderResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfRailwayOperator;
use App\Models\InfServiceOrder;
use App\Models\InfTrainPathOrder;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class InfServiceOrderResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfServiceOrder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 32;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.service_order.navigation');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.service_order.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.service_order.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = InfServiceOrder::where('status', InfServiceOrder::STATUS_OPEN)->count();

        return $open ? (string) $open : null;
    }

    private static function l(string $key): string
    {
        return __('railsky.infrastructure.service_order.labels.'.$key);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.infrastructure.service_order.sections.order'))->schema([
                Forms\Components\Placeholder::make('conflict')->hiddenLabel()->columnSpanFull()
                    ->visible(fn ($record) => (bool) $record?->has_conflict)
                    ->content(fn ($record) => new HtmlString('<div class="text-danger-600 font-medium">⚠ '.nl2br(e((string) $record->conflict_note)).'</div>')),
                Forms\Components\TextInput::make('order_number')->label(static::l('order_number'))->disabled()->dehydrated(false)->visibleOn('edit'),
                Forms\Components\Select::make('element_id')->label(static::l('element'))->required()->searchable()
                    ->options(fn () => InfElement::serviceFacilities()->orderBy('name')->pluck('name', 'id')),
                Forms\Components\Select::make('railway_operator_id')->label(static::l('operator'))->searchable()->placeholder('—')
                    ->options(fn () => InfRailwayOperator::orderBy('name')->pluck('name', 'id')),
                Forms\Components\Select::make('train_path_order_id')->label(static::l('train_path_order'))->searchable()->placeholder('—')
                    ->options(fn () => InfTrainPathOrder::orderByDesc('id')->limit(200)->pluck('order_number', 'id')),
                Forms\Components\DateTimePicker::make('from_dt')->label(static::l('from'))->required()->seconds(false),
                Forms\Components\DateTimePicker::make('to_dt')->label(static::l('to'))->required()->seconds(false)->after('from_dt'),
                Forms\Components\Select::make('status')->label(static::l('status'))->required()->default(InfServiceOrder::STATUS_OPEN)
                    ->options(collect(InfServiceOrder::STATUSES)->mapWithKeys(fn ($s) => [$s => __('railsky.infrastructure.options.service_order_status.'.$s)])->all()),
            ])->columns(3),

            Section::make(__('railsky.infrastructure.service_order.sections.amounts'))->schema([
                Forms\Components\TextInput::make('quantity')->label(static::l('quantity'))->numeric(),
                Forms\Components\TextInput::make('length_m')->label(static::l('length_m'))->numeric(),
                Forms\Components\TextInput::make('axles')->label(static::l('axles'))->numeric()->minValue(0),
                Forms\Components\TextInput::make('wagons')->label(static::l('wagons'))->numeric()->minValue(0),
                Forms\Components\TextInput::make('vehicles')->label(static::l('vehicles'))->numeric()->minValue(0),
                Forms\Components\TextInput::make('vehicle_ref')->label(static::l('vehicle_ref'))->maxLength(255),
                Forms\Components\TextInput::make('voucher_code')->label(static::l('voucher_code'))->maxLength(64),
                Forms\Components\Textarea::make('comment')->label(static::l('comment'))->columnSpanFull(),
                Forms\Components\Textarea::make('notes')->label(static::l('notes'))->columnSpanFull(),
            ])->columns(4),

            Section::make(__('railsky.infrastructure.service_order.sections.price'))->schema([
                Forms\Components\Placeholder::make('charges')->hiddenLabel()->content(fn ($record) => static::chargesTable($record)),
            ])->visibleOn('edit'),
        ]);
    }

    public static function chargesTable(?InfServiceOrder $record): HtmlString
    {
        $charges = $record?->currentCharges()->get() ?? collect();
        if ($charges->isEmpty()) {
            return new HtmlString('<em>—</em>');
        }

        $fmt = fn ($v) => number_format((float) $v, 2, ',', '.').' €';
        $net = $charges->sum('amount');
        $groups = $charges->whereIn('type', ['charge', 'surcharge', 'manual', 'fee'])->groupBy(fn ($c) => (string) ($c->tax_rate ?? 0));
        $discounts = $charges->whereIn('type', ['discount', 'credit'])->sum('amount');
        $chargeTotal = $charges->whereIn('type', ['charge', 'surcharge', 'manual', 'fee'])->sum('amount');
        $tax = 0.0;
        foreach ($groups as $rate => $items) {
            $share = $chargeTotal > 0 ? $items->sum('amount') / $chargeTotal : 0;
            $tax += round(($items->sum('amount') + $discounts * $share) * (float) $rate / 100, 2);
        }

        $rows = $charges->map(fn ($c) => '<tr><td>'.e($c->description).($c->manual_override ? ' <small>('.e((string) $c->override_reason).')</small>' : '').'</td><td style="text-align:right">'
            .($c->quantity !== null ? e(rtrim(rtrim(number_format((float) $c->quantity, 4, ',', '.'), '0'), ',').' '.($c->unit ?? '')) : '').'</td><td style="text-align:right">'.$fmt($c->amount).'</td></tr>')->implode('');

        return new HtmlString('<table class="w-full text-sm"><tbody>'.$rows.'</tbody><tfoot>'
            .'<tr><td colspan="2"><strong>'.e(static::l('net')).'</strong></td><td style="text-align:right"><strong>'.$fmt($net).'</strong></td></tr>'
            .'<tr><td colspan="2">'.e(static::l('tax')).'</td><td style="text-align:right">'.$fmt($tax).'</td></tr>'
            .'<tr><td colspan="2"><strong>'.e(static::l('gross')).'</strong></td><td style="text-align:right"><strong>'.$fmt($net + $tax).'</strong></td></tr></tfoot></table>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->label(static::l('order_number'))->searchable()->sortable(),
                Tables\Columns\IconColumn::make('reservail_source')->label(static::l('reservail'))->boolean()->trueIcon('heroicon-o-globe-alt')->falseIcon(''),
                Tables\Columns\TextColumn::make('element.name')->label(static::l('element'))->searchable(),
                Tables\Columns\TextColumn::make('railwayOperator.name')->label(static::l('operator'))->placeholder('—'),
                Tables\Columns\TextColumn::make('from_dt')->label(static::l('from'))->dateTime('d.m.Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('to_dt')->label(static::l('to'))->dateTime('d.m.Y H:i'),
                Tables\Columns\TextColumn::make('status')->label(static::l('status'))->badge()
                    ->formatStateUsing(fn ($state) => __('railsky.infrastructure.options.service_order_status.'.$state))
                    ->color(fn ($state) => match ($state) {
                        InfServiceOrder::STATUS_CONFIRMED => 'success',
                        InfServiceOrder::STATUS_OFFERED => 'info',
                        InfServiceOrder::STATUS_REJECTED, InfServiceOrder::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\IconColumn::make('has_conflict')->label(static::l('conflict'))->boolean()->trueIcon('heroicon-o-exclamation-triangle')->trueColor('danger')->falseIcon(''),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(static::l('status'))
                    ->options(collect(InfServiceOrder::STATUSES)->mapWithKeys(fn ($s) => [$s => __('railsky.infrastructure.options.service_order_status.'.$s)])->all()),
                Tables\Filters\TernaryFilter::make('reservail_source')->label(static::l('source')),
                Tables\Filters\TernaryFilter::make('has_conflict')->label(static::l('conflict')),
            ])
            ->defaultSort('from_dt', 'desc')
            ->recordActions([Actions\EditAction::make()])
            ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfServiceOrders::route('/'),
            'create' => Pages\CreateInfServiceOrder::route('/create'),
            'edit' => Pages\EditInfServiceOrder::route('/{record}/edit'),
        ];
    }
}
