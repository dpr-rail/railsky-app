@php
    $statePath = $getStatePath();
    $wireModelAttribute = $applyStateBindingModifiers('wire:model');
    $id = $getId();
    $currentState = $getState();
    $tree = $elementTypesTree ?? [];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="fi-fo-radio rounded-lg border border-gray-300 dark:border-gray-600 max-h-96 overflow-y-auto p-2">
        @forelse($tree as $node)
            @include('filament.forms.components.partials.element-type-tree-radio-node', [
                'node' => $node,
                'depth' => 0,
                'id' => $id,
                'wireModelAttribute' => $wireModelAttribute,
                'statePath' => $statePath,
                'currentState' => $currentState,
            ])
        @empty
            <p class="text-sm text-gray-500 dark:text-gray-400 p-2">
                {{ __('railsky.infrastructure.messages.no_element_types_defined') }}
            </p>
        @endforelse
    </div>
</x-dynamic-component>
