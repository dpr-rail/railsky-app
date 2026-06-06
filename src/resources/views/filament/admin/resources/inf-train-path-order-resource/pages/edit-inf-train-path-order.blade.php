<x-filament-panels::page>
    {{ $this->content }}

    <div class="mt-6">
        @livewire(\App\Livewire\OrderTrassen::class, ['orderId' => $this->getRecord()->id], key('order-trassen-' . $this->getRecord()->id))
    </div>
</x-filament-panels::page>
