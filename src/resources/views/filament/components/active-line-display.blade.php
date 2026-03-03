@php
    use App\Services\InfLineAccessService;

    $activeLine = null;

    try {
        if (auth()->check() && tenancy()->initialized) {
            $tenant = tenancy()->tenant;
            if ($tenant && $tenant->hasModule('infrastructure_module')) {
                $lineAccessService = app(InfLineAccessService::class);
                $activeLine = $lineAccessService->getActiveLine();
            }
        }
    } catch (\Exception $e) {
        // Fail silently
    }
@endphp

@if($activeLine)
    <div class="flex items-center gap-2 px-3 py-1.5 bg-primary-50 dark:bg-primary-950 border border-primary-200 dark:border-primary-800 rounded-lg">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-primary-600 dark:text-primary-400">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z" />
        </svg>
        <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
            {{ $activeLine->code }}
        </span>
    </div>
@endif
