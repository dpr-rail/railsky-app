<x-filament-panels::page>
    <div class="flex flex-col items-center justify-center py-12">
        {{-- Icon --}}
        <div class="mb-6">
            <div class="rounded-full bg-warning-100 dark:bg-warning-900/20 p-6">
                <svg class="h-16 w-16 text-warning-600 dark:text-warning-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </div>
        </div>

        {{-- Title --}}
        <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white mb-2">
            Upgrade Required
        </h2>

        {{-- Description --}}
        <p class="text-center text-gray-600 dark:text-gray-400 max-w-md mb-8">
            @if($item)
                This feature requires a subscription to <strong class="font-semibold text-gray-900 dark:text-white">{{ $item->name }}</strong>.
            @else
                This feature is not included in your current plan.
            @endif
        </p>

        @if($item)
            {{-- Item Details Card --}}
            <div class="w-full max-w-2xl mb-8">
                <div class="rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-800 shadow-sm">
                    <div class="p-6">
                        {{-- Item Header --}}
                        <div class="flex items-start gap-4 mb-4">
                            @if($item->icon)
                                <div class="flex-shrink-0">
                                    <div class="rounded-lg bg-primary-100 dark:bg-primary-900/20 p-3">
                                        <svg class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item->icon }}" />
                                        </svg>
                                    </div>
                                </div>
                            @endif
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ $item->name }}
                                </h3>
                                @if($item->description)
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $item->description }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Pricing --}}
                        <div class="rounded-lg border border-gray-200 dark:border-white/10 p-4 bg-gray-50 dark:bg-gray-900/50">
                            <div class="grid grid-cols-2 gap-4">
                                {{-- Monthly Pricing --}}
                                <div class="text-center">
                                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Monthly</div>
                                    <div class="flex items-baseline justify-center gap-x-1">
                                        <span class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                                            &euro;{{ number_format($item->price_monthly, 2) }}
                                        </span>
                                        <span class="text-xs text-gray-600 dark:text-gray-400">/month</span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        &euro;{{ number_format($item->price_monthly * 12, 2) }}/year
                                    </p>
                                </div>

                                {{-- Yearly Pricing --}}
                                <div class="text-center border-l border-gray-200 dark:border-white/10">
                                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Yearly</div>
                                    <div class="flex items-baseline justify-center gap-x-1">
                                        <span class="text-2xl font-bold tracking-tight text-success-600 dark:text-success-400">
                                            &euro;{{ number_format($item->price_yearly, 2) }}
                                        </span>
                                        <span class="text-xs text-gray-600 dark:text-gray-400">/year</span>
                                    </div>
                                    @php
                                        $savings = ($item->price_monthly * 12) - $item->price_yearly;
                                        $savingsPercent = $savings > 0 ? round(($savings / ($item->price_monthly * 12)) * 100) : 0;
                                    @endphp
                                    @if($savings > 0)
                                        <p class="text-xs text-success-600 dark:text-success-400 font-medium mt-1">
                                            Save {{ $savingsPercent }}%
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Trial Available Badge --}}
                        @if($item->trial_days > 0)
                            <div class="mt-4 flex items-center justify-center gap-2 text-sm text-primary-600 dark:text-primary-400">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                </svg>
                                <span class="font-medium">{{ $item->trial_days }}-day free trial available</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Actions --}}
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('filament.admin.pages.marketplace') }}"
               class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-colors">
                <svg class="h-5 w-5 mr-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M1 1.75A.75.75 0 011.75 1h1.628a1.75 1.75 0 011.734 1.51L5.18 3a65.25 65.25 0 0113.36 1.412.75.75 0 01.58.875 48.645 48.645 0 01-1.618 6.2.75.75 0 01-.712.513H6a2.503 2.503 0 00-2.292 1.5H17.25a.75.75 0 010 1.5H2.76a.75.75 0 01-.748-.807 4.002 4.002 0 012.716-3.486L3.626 2.716a.25.25 0 00-.248-.216H1.75A.75.75 0 011 1.75zM6 17.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" />
                </svg>
                View Marketplace
            </a>

            <a href="{{ route('filament.admin.pages.dashboard') }}"
               class="inline-flex items-center justify-center px-6 py-3 border border-gray-300 dark:border-white/10 text-base font-medium rounded-lg text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-colors">
                Go to Dashboard
            </a>
        </div>
    </div>
</x-filament-panels::page>
