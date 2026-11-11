@php
    use App\Services\InfLineAccessService;
    use App\Services\OperationalDivisionAccessService;

    $context      = null;
    $lines        = collect();
    $divisions    = collect();
    $activeLine   = null;
    $activeDivision = null;

    try {
        if (auth()->check()) {
            $context = current_module_context();
            $tenant  = \App\Models\Settings::current();

            if ($context === 'infrastructure' && $tenant?->hasModule('infrastructure_module')) {
                $lineService = app(InfLineAccessService::class);
                $lines       = $lineService->getAccessibleLines();
                $activeLine  = $lineService->getActiveLine();
            } elseif (in_array($context, ['personnel', 'reports'], true)) {
                $divService     = app(OperationalDivisionAccessService::class);
                $divisions      = $divService->getAccessibleDivisions();
                $activeDivision = $divService->getActiveDivision();
            }
        }
    } catch (\Exception $e) {
        // Fail silently
    }
@endphp

@if($context === 'infrastructure' && $lines->isNotEmpty())
    <div class="flex items-center gap-1.5 flex-wrap">
        @foreach($lines as $line)
            @php $isActive = $activeLine && $activeLine->id === $line->id; @endphp
            <a href="{{ route('admin.select-active-line', $line) }}"
               title="{{ $line->code }} – {{ $line->name }}"
               class="flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors
                      {{ $isActive
                           ? 'bg-primary-500 text-white dark:bg-primary-600 shadow-sm ring-2 ring-primary-300 dark:ring-primary-700'
                           : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z" />
                </svg>
                {{ $line->code }}
            </a>
        @endforeach
    </div>

@elseif(in_array($context, ['personnel', 'reports'], true) && $divisions->isNotEmpty())
    <div class="flex items-center gap-1.5 flex-wrap">
        @if($divisions->count() > 1)
            <a href="{{ route('admin.select-all-divisions') }}"
               title="{{ __('railsky.navigation.all_divisions') }}"
               class="flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors
                      {{ ! $activeDivision
                           ? 'bg-primary-500 text-white dark:bg-primary-600 shadow-sm ring-2 ring-primary-300 dark:ring-primary-700'
                           : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                </svg>
                {{ __('railsky.navigation.all_divisions') }}
            </a>
        @endif
        @foreach($divisions as $division)
            @php $isActive = $activeDivision && $activeDivision->id === $division->id; @endphp
            <a href="{{ route('admin.select-active-division', $division) }}"
               title="{{ $division->name }}"
               class="flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors
                      {{ $isActive
                           ? 'bg-primary-500 text-white dark:bg-primary-600 shadow-sm ring-2 ring-primary-300 dark:ring-primary-700'
                           : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
                {{ $division->code ?: Str::limit($division->name, 12) }}
            </a>
        @endforeach
    </div>
@endif
