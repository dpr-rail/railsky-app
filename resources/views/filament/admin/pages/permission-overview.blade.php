<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <div class="prose dark:prose-invert max-w-none">
                <h3 class="text-lg font-semibold mb-2">{{ __('railsky.admin.permission_overview.intro_heading') }}</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __('railsky.admin.permission_overview.intro_description', ['button' => __('railsky.admin.permission_overview.actions.bulk_permission_management')]) }}
                </p>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
