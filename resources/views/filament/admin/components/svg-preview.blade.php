@php
    $svgContent = $getState();
@endphp

@if($svgContent)
<div class="p-4 bg-gray-100 dark:bg-gray-800 rounded-lg">
    <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
        {{ __('railsky.infrastructure.labels.svg_preview') }}
    </div>
    <div class="flex items-center justify-center p-4 bg-white dark:bg-gray-900 rounded border border-gray-200 dark:border-gray-700" style="min-height: 100px;">
        <div class="svg-preview" style="max-width: 200px; max-height: 100px;">
            {!! \App\Helpers\HtmlSanitizer::sanitizeSvg($svgContent) !!}
        </div>
    </div>
</div>
@endif
