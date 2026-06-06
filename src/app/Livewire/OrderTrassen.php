<?php

namespace App\Livewire;

use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Models\InfTrainPathOrder;
use Livewire\Component;

class OrderTrassen extends Component
{
    public int $orderId;

    public string $trassenView = 'grouped'; // 'grouped' | 'flat'

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
    }

    public function setView(string $view): void
    {
        $this->trassenView = $view;
    }

    public function cancelOperatingDay(int $dayId): void
    {
        InfTrainPathOperatingDay::findOrFail($dayId)->delete();
    }

    public function render()
    {
        $order = InfTrainPathOrder::with([
            'trainPaths.stops.element',
            'trainPaths.operatingDays',
            'trainPaths.railwayOperator',
        ])->findOrFail($this->orderId);

        $trainPaths = $order->trainPaths()->with([
            'stops.element',
            'operatingDays',
            'railwayOperator',
        ])->orderBy('train_number')->get();

        if ($this->trassenView === 'flat') {
            $rows = [];
            foreach ($trainPaths as $path) {
                foreach ($path->operatingDays->sortBy('operating_date') as $day) {
                    $rows[] = [
                        'path' => $path,
                        'day' => $day,
                    ];
                }
            }
            usort($rows, fn ($a, $b) => strcmp($a['day']->operating_date, $b['day']->operating_date));
        } else {
            $rows = $trainPaths;
        }

        return view('livewire.order-trassen', [
            'order' => $order,
            'rows' => $rows,
            'viewMode' => $this->trassenView,
        ]);
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            InfTrainPath::STATUS_DRAFT => 'In Bearbeitung',
            InfTrainPath::STATUS_REQUESTED => 'Beantragt',
            InfTrainPath::STATUS_CONFIRMED => 'Bestätigt',
            InfTrainPath::STATUS_REJECTED => 'Abgelehnt',
            InfTrainPath::STATUS_CANCELLED => 'Storniert',
            default => $status,
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            InfTrainPath::STATUS_DRAFT => 'gray',
            InfTrainPath::STATUS_REQUESTED => 'warning',
            InfTrainPath::STATUS_CONFIRMED => 'success',
            InfTrainPath::STATUS_REJECTED => 'danger',
            InfTrainPath::STATUS_CANCELLED => 'secondary',
            default => 'gray',
        };
    }
}
