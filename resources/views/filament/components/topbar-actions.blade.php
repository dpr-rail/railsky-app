@php
    $user = auth()->user();
    if (!$user) return;

    $tenant = \App\Models\Settings::current();
    $context = current_module_context();

    $moduleAccess = app(\App\Services\ModuleAccessService::class);

    // Module switcher entries, in display order; only modules the user can actually use.
    $icons = ['personnel' => 'heroicon-o-users', 'infrastructure' => 'heroicon-o-building-office-2', 'reports' => 'heroicon-o-chart-bar-square'];
    $switcher = collect(\App\Reporting\DashboardTargets::available($user))
        ->map(fn ($key) => ['key' => $key, 'icon' => $icons[$key]])
        ->values();

    // Contexts registered by optional packages (hidden unless their module is enabled and usable).
    foreach (\App\Support\ModuleContexts::extra() as $key => $extra) {
        if ($moduleAccess->isModuleEnabled($extra['module']) && $moduleAccess->userCanAccessResourceGroup($extra['module'])) {
            $switcher->push(['key' => $key, 'icon' => $extra['icon']]);
        }
    }

    $canAccessSettings = $user->hasRole('admin') && ! \App\Support\Restrictions::uiLocked();

    $update = $canAccessSettings ? app(\App\Services\UpdateCheckerService::class)->getCachedUpdate() : null;
    $showUpdateBadge = $update && session('dismissed_update_version') !== $update['version'];
@endphp

<div class="flex items-center gap-2 pe-2">

    {{-- Impersonation banner --}}
    @if($user->isImpersonated())
        <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-warning-100 text-warning-800
                    dark:bg-warning-500/20 dark:text-warning-300 text-xs font-medium">
            <x-heroicon-o-exclamation-triangle class="w-3.5 h-3.5" />
            <span>{{ __('railsky.impersonation.banner', ['name' => $user->name]) }}</span>
            <a href="{{ route('impersonate.leave') }}" class="underline">
                {{ __('railsky.actions.stop_impersonating') }}
            </a>
        </div>
    @endif

    {{-- Module Switcher — shown when at least two modules are available to the user --}}
    @if($switcher->count() > 1)
        <div class="flex items-center rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 text-xs font-medium">
            @foreach($switcher as $entry)
                @unless($loop->first)
                    <div class="w-px h-5 bg-gray-200 dark:bg-gray-700"></div>
                @endunless
                <form method="POST" action="{{ route('admin.switch-module') }}" class="inline">
                    @csrf
                    <input type="hidden" name="module" value="{{ $entry['key'] }}">
                    <input type="hidden" name="redirect" value="{{ url()->current() }}">
                    <button type="submit"
                        class="flex items-center gap-1.5 px-3 py-1.5 transition-colors
                            {{ $context === $entry['key']
                                ? 'bg-primary-500 text-white dark:bg-primary-600'
                                : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                        title="{{ __('railsky.navigation.modules.'.$entry['key']) }}"
                        @if($context === $entry['key']) aria-current="true" @endif
                    >
                        @svg($entry['icon'], 'w-3.5 h-3.5')
                        <span class="hidden lg:inline">{{ __('railsky.navigation.modules.'.$entry['key']) }}</span>
                    </button>
                </form>
            @endforeach
        </div>
    @endif

    {{-- Update available badge --}}
    @if($showUpdateBadge)
        <div class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium
                    bg-warning-100 text-warning-800 dark:bg-warning-500/20 dark:text-warning-300">
            <x-heroicon-o-arrow-up-circle class="w-3.5 h-3.5" />
            <a href="{{ route('filament.admin.pages.about') }}" class="underline">
                {{ __('railsky.pages.about_system.update_available', ['version' => $update['version']]) }}
            </a>
            <form method="POST" action="{{ route('admin.dismiss-update-notice') }}" class="inline">
                @csrf
                <input type="hidden" name="version" value="{{ $update['version'] }}">
                <input type="hidden" name="redirect" value="{{ url()->current() }}">
                <button type="submit" class="opacity-60 hover:opacity-100" title="{{ __('railsky.common.cancel') }}">&times;</button>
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
