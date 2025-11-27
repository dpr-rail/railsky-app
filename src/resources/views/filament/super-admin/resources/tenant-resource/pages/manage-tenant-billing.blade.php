<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-lg shadow p-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                Tenant Information
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Name:</span>
                    <p class="text-sm text-gray-900 dark:text-gray-100">{{ $this->record->name }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Status:</span>
                    <p class="text-sm text-gray-900 dark:text-gray-100">{{ ucfirst($this->record->status) }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Plan:</span>
                    <p class="text-sm text-gray-900 dark:text-gray-100">{{ ucfirst(str_replace('_', ' ', $this->record->plan)) }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Trial Ends:</span>
                    <p class="text-sm text-gray-900 dark:text-gray-100">
                        {{ $this->record->trial_ends_at ? $this->record->trial_ends_at->format('M d, Y H:i') : 'N/A' }}
                    </p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Subscription Ends:</span>
                    <p class="text-sm text-gray-900 dark:text-gray-100">
                        {{ $this->record->subscription_ends_at ? $this->record->subscription_ends_at->format('M d, Y H:i') : 'N/A' }}
                    </p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Contact Email:</span>
                    <p class="text-sm text-gray-900 dark:text-gray-100">{{ $this->record->contact_email ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow p-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                Module Access
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="flex items-center">
                    @if($this->record->has_infrastructure_module)
                        <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mr-2"/>
                    @else
                        <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mr-2"/>
                    @endif
                    <span class="text-sm text-gray-900 dark:text-gray-100">Infrastructure Module</span>
                </div>
                <div class="flex items-center">
                    @if($this->record->has_personnel_module)
                        <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mr-2"/>
                    @else
                        <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mr-2"/>
                    @endif
                    <span class="text-sm text-gray-900 dark:text-gray-100">Personnel Module</span>
                </div>
                <div class="flex items-center">
                    @if($this->record->has_api_access)
                        <x-heroicon-o-check-circle class="w-5 h-5 text-green-500 mr-2"/>
                    @else
                        <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mr-2"/>
                    @endif
                    <span class="text-sm text-gray-900 dark:text-gray-100">API Access</span>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                    Subscription Items
                </h3>
            </div>
            <div class="p-6">
                {{ $this->table }}
            </div>
        </div>
    </div>
</x-filament-panels::page>