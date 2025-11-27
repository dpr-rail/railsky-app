<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <div class="prose dark:prose-invert max-w-none">
                <h3 class="text-lg font-semibold mb-2">Monitoring Event Type Permissions</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    This table shows all configured permissions for employee functions and monitoring event types.
                    Use the filters to narrow down the results, or click on the "Bulk Permission Management" button
                    to create or update permissions for multiple event types at once.
                </p>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
