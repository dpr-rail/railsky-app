@php
    $statePath = $getStatePath();
    $canvasHeight = $getCanvasHeight();
    $penColor = $getPenColor();
    $id = $getId();
@endphp

@once
<style>
    .signature-pad-wrapper {
        width: 100%;
    }

    .signature-pad-container {
        position: relative;
        width: 100%;
    }

    .signature-canvas {
        cursor: crosshair !important;
        display: block;
        background: white;
    }

    .dark .signature-pad-container {
        border-color: #374151;
    }
</style>
@endonce

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="signaturePadComponent({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            canvasHeight: {{ $canvasHeight }},
            penColor: '{{ $penColor }}',
        })"
        x-init="init()"
        class="signature-pad-wrapper"
    >
        <div class="signature-pad-container" style="border: 2px solid #e5e7eb; border-radius: 0.5rem; background: white; min-height: {{ $canvasHeight }}px;">
            <canvas
                x-ref="canvas"
                class="signature-canvas"
                width="500"
                height="{{ $canvasHeight }}"
                style="width: 100%; height: {{ $canvasHeight }}px; touch-action: none; display: block;"
            ></canvas>
        </div>

        <div class="flex gap-2 mt-2">
            <button
                type="button"
                @click="clear()"
                class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition"
            >
                {{ \App\Models\Translation::getTranslation('railsky.actions.clear', 'Löschen') }}
            </button>

            <button
                type="button"
                @click="undo()"
                class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition"
            >
                {{ \App\Models\Translation::getTranslation('railsky.actions.undo', 'Rückgängig') }}
            </button>
        </div>

    </div>
</x-dynamic-component>
