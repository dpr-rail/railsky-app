@php
    $user = auth()->user();
    $canAccess = $user && (
        $user->hasRole('tenant_admin') ||
        $user->hasAnyRole(['super_admin', 'tenant_admin'])
    );
@endphp

@if($canAccess)
    <a
        href="{{ route('filament.admin.pages.settings-page') }}"
        class="fi-btn fi-btn-size-sm fi-color-gray fi-btn-color-gray flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700 transition-colors"
        title="{{ __('railsky.settings.title') }}"
    >
        <x-heroicon-o-cog-6-tooth class="w-5 h-5" />
        <span class="hidden sm:inline">{{ __('railsky.settings.title') }}</span>
    </a>
@endif
