<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        $record = $getRecord();
        $modelClass = $record ? get_class($record) : null;
        $recordId = $record?->getKey();
        $fieldName = $getStatePath();
        $returnUrl = request()->url();

        $editorUrl = $modelClass && $recordId
            ? '/svg-editor?' . http_build_query([
                'model' => $modelClass,
                'record' => $recordId,
                'field' => $fieldName,
                'return' => $returnUrl,
            ])
            : null;
    @endphp

    <div
        x-data="{ state: $wire.$entangle('{{ $getStatePath() }}') }"
        class="flex items-center gap-3"
    >
        {{-- Preview --}}
        <div class="w-16 h-16 bg-white dark:bg-gray-800 rounded-lg border-2 border-gray-200 dark:border-gray-600 p-1 flex items-center justify-center overflow-hidden">
            <template x-if="state">
                <div class="w-full h-full [&>svg]:max-w-full [&>svg]:max-h-full [&>svg]:mx-auto [&>svg]:block" x-html="state"></div>
            </template>
            <template x-if="!state">
                <span class="text-xs text-gray-400">{{ __('railsky.components.svg_editor.no_svg') }}</span>
            </template>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col gap-1">
            @if($editorUrl)
            <a href="{{ $editorUrl }}" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                </svg>
                {{ __('railsky.components.svg_editor.edit_svg') }}
            </a>
            @else
            <span class="text-xs text-gray-500">{{ __('railsky.components.svg_editor.save_first_hint') }}</span>
            @endif

            <button
                type="button"
                x-show="state"
                @click="state = ''"
                class="inline-flex items-center gap-2 px-3 py-1.5 text-sm text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                {{ __('railsky.actions.delete') }}
            </button>
        </div>
    </div>
</x-dynamic-component>
