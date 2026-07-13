<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                {{ __('railsky.pages.bulk_permission_management.title') }}
            </x-slot>
            <x-slot name="description">
                {{ __('railsky.pages.bulk_permission_management.section_description') }}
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
                {{ __('railsky.pages.bulk_permission_management.quick_info_heading') }}
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <ul>
                    <li><strong>{{ __('railsky.pages.bulk_permission_management.legend_can_view_label') }}</strong> {{ __('railsky.pages.bulk_permission_management.legend_can_view_text') }}</li>
                    <li><strong>{{ __('railsky.pages.bulk_permission_management.legend_can_execute_label') }}</strong> {{ __('railsky.pages.bulk_permission_management.legend_can_execute_text') }}</li>
                    <li><strong>{{ __('railsky.pages.bulk_permission_management.legend_can_plan_label') }}</strong> {{ __('railsky.pages.bulk_permission_management.legend_can_plan_text') }}</li>
                    <li><strong>{{ __('railsky.pages.bulk_permission_management.legend_can_plan_others_label') }}</strong> {{ __('railsky.pages.bulk_permission_management.legend_can_plan_others_text') }}</li>
                </ul>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
