@php
    use App\Models\Tenant;

    $user = auth()->user();
    if (!$user) return;

    $tenant = current_tenant();
    $context = current_module_context();

    $hasPersonnel = $tenant?->hasModule('personal_management') ?? false;
    $hasInfra     = $tenant?->hasModule('infrastructure_module') ?? false;
    $hasBoth      = $hasPersonnel && $hasInfra;

    $canAccessSettings = $user->hasAnyRole(['tenant_admin', 'super_admin']);
@endphp

<div class="flex items-center gap-2 pe-2">

    {{-- Module Switcher — only shown when both modules are subscribed --}}
    @if($hasBoth)
        <div class="flex items-center rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 text-xs font-medium">
            <form method="POST" action="{{ route('admin.switch-module') }}" class="inline">
                @csrf
                <input type="hidden" name="module" value="personnel">
                <input type="hidden" name="redirect" value="{{ url()->current() }}">
                <button type="submit"
                    class="flex items-center gap-1.5 px-3 py-1.5 transition-colors
                        {{ $context === 'personnel'
                            ? 'bg-primary-500 text-white dark:bg-primary-600'
                            : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    title="{{ __('railsky.navigation.modules.personnel') }}"
                >
                    <x-heroicon-o-users class="w-3.5 h-3.5" />
                    <span class="hidden lg:inline">{{ __('railsky.navigation.modules.personnel') }}</span>
                </button>
            </form>

            <div class="w-px h-5 bg-gray-200 dark:bg-gray-700"></div>

            <form method="POST" action="{{ route('admin.switch-module') }}" class="inline">
                @csrf
                <input type="hidden" name="module" value="infrastructure">
                <input type="hidden" name="redirect" value="{{ url()->current() }}">
                <button type="submit"
                    class="flex items-center gap-1.5 px-3 py-1.5 transition-colors
                        {{ $context === 'infrastructure'
                            ? 'bg-primary-500 text-white dark:bg-primary-600'
                            : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    title="{{ __('railsky.navigation.modules.infrastructure') }}"
                >
                    <x-heroicon-o-building-office-2 class="w-3.5 h-3.5" />
                    <span class="hidden lg:inline">{{ __('railsky.navigation.modules.infrastructure') }}</span>
                </button>
            </form>
        </div>
    @endif

    {{-- Settings link --}}
    @if($canAccessSettings)
        <a
            href="{{ route('filament.admin.pages.settings-page') }}"
            class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium
                   text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700
                   transition-colors border border-gray-200 dark:border-gray-700"
            title="{{ __('railsky.settings.title') }}"
        >
            <x-heroicon-o-cog-6-tooth class="w-4 h-4" />
            <span class="hidden sm:inline text-xs">{{ __('railsky.settings.title') }}</span>
        </a>
    @endif

</div>
