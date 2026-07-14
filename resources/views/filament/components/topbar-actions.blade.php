@php
    $user = auth()->user();
    if (!$user) return;

    $tenant = current_tenant();
    $context = current_module_context();

    $moduleAccess = app(\App\Services\ModuleAccessService::class);
    $hasPersonnel = $tenant->hasModule('personal_management') && $moduleAccess->userCanAccessResourceGroup('personal_management');
    $hasInfra     = $tenant->hasModule('infrastructure_module') && $moduleAccess->userCanAccessResourceGroup('infrastructure_module');
    $hasBoth      = $hasPersonnel && $hasInfra;

    $canAccessSettings = $user->hasRole('tenant_admin');
    $inlineTranslateActive = session('inline_translate_mode', false);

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

    {{-- Inline translation edit mode toggle --}}
    @if($canAccessSettings)
        <form method="POST" action="{{ route('admin.toggle-inline-translate') }}" class="inline">
            @csrf
            <input type="hidden" name="redirect" value="{{ url()->current() }}">
            <button type="submit"
                class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium transition-colors border
                    {{ $inlineTranslateActive
                        ? 'bg-primary-500 text-white border-primary-500 dark:bg-primary-600 dark:border-primary-600'
                        : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 border-gray-200 dark:border-gray-700' }}"
                title="{{ __('railsky.inline_translate.toggle_button') }}"
            >
                <x-heroicon-o-language class="w-4 h-4" />
                <span class="hidden sm:inline text-xs">{{ __('railsky.inline_translate.toggle_button') }}</span>
            </button>
        </form>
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
