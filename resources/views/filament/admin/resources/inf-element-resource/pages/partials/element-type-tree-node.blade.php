@php
    $isFullyVisible = $this->isNodeFullyVisible($node);
    $isPartiallyVisible = $this->isNodePartiallyVisible($node);
@endphp
<div>
    <div
        class="flex items-center gap-1.5 py-1 px-1 rounded hover:bg-gray-50 dark:hover:bg-gray-700/50"
        style="padding-left: {{ $depth * 16 }}px;"
    >
        <input
            type="checkbox"
            @checked($isFullyVisible)
            wire:click="toggleElementType({{ $node['id'] }}, {{ $isFullyVisible ? 'false' : 'true' }})"
            wire:loading.attr="disabled"
            wire:key="element-type-checkbox-{{ $node['id'] }}"
            title="{{ ! $isFullyVisible && $isPartiallyVisible ? __('railsky.infrastructure.filters.partially_visible') : '' }}"
            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 flex-shrink-0 {{ ! $isFullyVisible && $isPartiallyVisible ? 'opacity-60' : '' }}"
        >

        <span
            class="w-2.5 h-2.5 rounded-full flex-shrink-0 border border-white shadow-sm"
            style="background-color: {{ $node['color'] }}"
        ></span>

        <span class="text-sm {{ $depth === 0 ? 'font-medium' : '' }} text-gray-700 dark:text-gray-300 truncate">
            {{ $node['name'] }}
        </span>
    </div>

    @if(! empty($node['children']))
        <div>
            @foreach($node['children'] as $child)
                @include('filament.admin.resources.inf-element-resource.pages.partials.element-type-tree-node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>
