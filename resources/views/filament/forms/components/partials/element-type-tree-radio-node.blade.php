<div>
    <div
        class="flex items-center gap-2 py-1 px-1 rounded hover:bg-gray-50 dark:hover:bg-gray-700/50"
        style="padding-left: {{ $depth * 18 }}px;"
    >
        @if($node['selectable'])
            <input
                type="radio"
                id="{{ $id }}-{{ $node['id'] }}"
                name="{{ $id }}"
                value="{{ $node['id'] }}"
                @checked($currentState == $node['id'])
                {{ $wireModelAttribute }}="{{ $statePath }}"
                class="fi-radio-input {{ $errors->has($statePath) ? 'fi-invalid' : 'fi-valid' }} flex-shrink-0"
            >
        @else
            <span class="w-4 h-4 flex-shrink-0"></span>
        @endif

        <span
            class="w-2.5 h-2.5 rounded-full flex-shrink-0 border border-white shadow-sm"
            style="background-color: {{ $node['color'] }}"
        ></span>

        @if($node['selectable'])
            <label for="{{ $id }}-{{ $node['id'] }}" class="text-sm text-gray-700 dark:text-gray-300 truncate cursor-pointer">
                {{ $node['name'] }}
            </label>
        @else
            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 truncate">
                {{ $node['name'] }}
            </span>
        @endif
    </div>

    @if(! empty($node['children']))
        <div>
            @foreach($node['children'] as $child)
                @include('filament.forms.components.partials.element-type-tree-radio-node', [
                    'node' => $child,
                    'depth' => $depth + 1,
                    'id' => $id,
                    'wireModelAttribute' => $wireModelAttribute,
                    'statePath' => $statePath,
                    'currentState' => $currentState,
                ])
            @endforeach
        </div>
    @endif
</div>
