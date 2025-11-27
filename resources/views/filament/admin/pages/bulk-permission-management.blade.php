<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Bulk Permission Management
            </x-slot>
            <x-slot name="description">
                Quickly assign permissions for multiple event types to a function at once.
            </x-slot>

            <form wire:submit="applyPermissions">
                {{ $this->form }}

                <div class="mt-6 flex gap-3">
                    @foreach ($this->getFormActions() as $action)
                        {{ $action }}
                    @endforeach
                </div>
            </form>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Quick Info
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <ul>
                    <li><strong>Can View:</strong> Employee can see events of this type in lists and dashboards</li>
                    <li><strong>Can Execute:</strong> Employee can perform and complete events of this type</li>
                    <li><strong>Can Plan:</strong> Employee can schedule events for themselves</li>
                    <li><strong>Can Plan for Others:</strong> Employee can schedule events for other employees with the same function</li>
                </ul>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
