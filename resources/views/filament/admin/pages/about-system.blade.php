<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Version & update status --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6 lg:col-span-2">
            <h3 class="text-base font-medium text-gray-900 dark:text-white mb-3">{{ __('railsky.pages.about_system.version') }}</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $version }}</p>

            @if($update)
                <div class="mt-4 rounded-lg border border-warning-300 bg-warning-50 p-4 dark:border-warning-700 dark:bg-warning-950">
                    <p class="text-sm font-medium text-warning-800 dark:text-warning-200">
                        {{ __('railsky.pages.about_system.update_available', ['version' => $update['version']]) }}
                    </p>
                    @if($update['has_core'])
                        <p class="text-sm text-warning-700 dark:text-warning-300 mt-1">
                            {{ __('railsky.pages.about_system.update_core') }}
                        </p>
                    @elseif(!empty($update['matches_active']))
                        <p class="text-sm text-warning-700 dark:text-warning-300 mt-1">
                            {{ __('railsky.pages.about_system.update_matches', ['modules' => implode(', ', $update['matches_active'])]) }}
                        </p>
                    @endif
                    <a href="{{ $update['url'] }}" target="_blank" rel="noopener"
                       class="fi-btn fi-btn-size-sm fi-color-warning fi-btn-color-warning text-xs mt-3 inline-block">
                        {{ __('railsky.pages.about_system.view_release') }}
                    </a>
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">{{ __('railsky.pages.about_system.update_none') }}</p>
            @endif
        </div>

        {{-- License & repository --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <h3 class="text-base font-medium text-gray-900 dark:text-white mb-3">{{ __('railsky.pages.about_system.license') }}</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300">AGPL-3.0</p>
            <a href="https://github.com/{{ $github_repo }}/blob/main/LICENSE" target="_blank" rel="noopener"
               class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
                {{ __('railsky.pages.about_system.repository') }}: github.com/{{ $github_repo }}
            </a>
            <br>
            <a href="https://github.com/{{ $github_repo }}/blob/main/docs/README.md" target="_blank" rel="noopener"
               class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
                {{ __('railsky.pages.about_system.documentation') }}
            </a>
            <br>
            <a href="https://github.com/{{ $github_repo }}/blob/main/docs/CHANGELOG.md" target="_blank" rel="noopener"
               class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
                {{ __('railsky.pages.about_system.changelog') }}
            </a>
            <br>
            <a href="https://github.com/{{ $github_repo }}/blob/main/docs/legal/THIRD_PARTY_COMPONENTS.md" target="_blank" rel="noopener"
               class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
                {{ __('railsky.pages.about_system.third_party_components') }}
            </a>
        </div>

        {{-- Imprint --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-medium text-gray-900 dark:text-white">{{ __('railsky.pages.about_system.imprint') }}</h3>
                <a href="{{ route('filament.admin.pages.tenant-settings') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">
                    {{ __('railsky.common.edit') }}
                </a>
            </div>
            @if($imprint_text)
                <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $imprint_text }}</p>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('railsky.pages.about_system.imprint_empty') }}</p>
            @endif
        </div>

    </div>
</x-filament-panels::page>
