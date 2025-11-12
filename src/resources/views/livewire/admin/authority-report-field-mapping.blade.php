<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                Feld-Zuordnung: {{ ucfirst(str_replace('_', ' ', $reportType)) }}
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Ordnen Sie die PDF-Formularfelder den internen Datenfeldern per Drag & Drop zu.
            </p>
        </div>

        @if(!empty($extractedFields))
            <div class="flex gap-2">
                <button
                    wire:click="autoMap"
                    type="button"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    🪄 Auto-Zuordnung
                </button>
                <button
                    wire:click="clearAllMappings"
                    wire:confirm="Möchten Sie wirklich alle Zuordnungen entfernen?"
                    type="button"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 dark:bg-gray-700 dark:text-gray-200"
                >
                    🗑️ Alle löschen
                </button>
                <button
                    wire:click="saveMapping"
                    type="button"
                    class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500"
                >
                    💾 Speichern
                </button>
            </div>
        @endif
    </div>

    @if(empty($extractedFields))
        {{-- No fields extracted yet --}}
        <div class="flex items-center justify-center p-12 bg-gray-50 dark:bg-gray-800 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600">
            <div class="text-center">
                <svg class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    Kein PDF-Template hochgeladen
                </h4>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Bitte laden Sie zuerst ein PDF-Template mit AcroForm-Feldern hoch.
                </p>
            </div>
        </div>
    @else
        {{-- Mapping Interface --}}
        <div class="grid grid-cols-3 gap-6">
            {{-- Left: Available Placeholders --}}
            <div class="col-span-1">
                <div class="sticky top-4">
                    <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                        📦 Verfügbare Datenfelder
                    </h4>
                    <div class="space-y-2 max-h-[600px] overflow-y-auto pr-2">
                        @foreach($availablePlaceholders as $category => $fields)
                            <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                                <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">
                                    <h5 class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ ucfirst(str_replace('_', ' ', $category)) }}
                                    </h5>
                                </div>
                                <div class="p-2 space-y-1">
                                    @foreach($fields as $key => $label)
                                        <div
                                            draggable="true"
                                            ondragstart="event.dataTransfer.setData('placeholder', '@{{ {{ $category }}.{{ $key }} }}'); event.dataTransfer.effectAllowed = 'copy';"
                                            class="px-3 py-2 text-xs bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded cursor-move hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors"
                                            title="Ziehen Sie dieses Feld auf ein PDF-Formularfeld"
                                        >
                                            <div class="font-medium text-blue-900 dark:text-blue-300">
                                                {{ $label }}
                                            </div>
                                            <div class="text-blue-600 dark:text-blue-400 mt-0.5 font-mono">
                                                @{{ {{ $category }}.{{ $key }} }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right: PDF Form Fields (Drop Zones) --}}
            <div class="col-span-2">
                <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3">
                    📄 PDF-Formularfelder ({{ count($extractedFields) }} Felder)
                </h4>
                <div class="space-y-2 max-h-[600px] overflow-y-auto pr-2">
                    @foreach($extractedFields as $index => $field)
                        <div
                            ondragover="event.preventDefault(); event.currentTarget.classList.add('ring-2', 'ring-blue-500', 'bg-blue-50', 'dark:bg-blue-900/20');"
                            ondragleave="event.currentTarget.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50', 'dark:bg-blue-900/20');"
                            ondrop="
                                event.preventDefault();
                                event.currentTarget.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50', 'dark:bg-blue-900/20');
                                const placeholder = event.dataTransfer.getData('placeholder');
                                if (placeholder) {
                                    @this.mapField('{{ $field['name'] }}', placeholder);
                                }
                            "
                            class="bg-white dark:bg-gray-800 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 p-4 transition-all hover:border-gray-400 dark:hover:border-gray-500"
                        >
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="px-2 py-1 text-xs font-mono bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded">
                                            {{ $field['name'] }}
                                        </span>
                                    </div>

                                    @if($field['mapped_to'])
                                        <div class="flex items-center gap-2 mt-2">
                                            <span class="text-sm text-gray-600 dark:text-gray-400">→</span>
                                            <div class="flex-1 flex items-center gap-2 px-3 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded">
                                                <span class="text-sm font-medium text-green-900 dark:text-green-300">
                                                    {{ $field['mapped_to'] }}
                                                </span>
                                                <button
                                                    wire:click="unmapField('{{ $field['name'] }}')"
                                                    type="button"
                                                    class="ml-auto text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200"
                                                    title="Zuordnung entfernen"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    @else
                                        <div class="mt-2 px-3 py-3 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded text-center">
                                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                                ⬅️ Ziehen Sie ein Datenfeld hierher
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Mapping Summary --}}
        <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="flex-1">
                    <h5 class="text-sm font-medium text-blue-900 dark:text-blue-300 mb-1">
                        Zuordnungs-Status
                    </h5>
                    <p class="text-sm text-blue-700 dark:text-blue-400">
                        @php
                            $mappedCount = count(array_filter($extractedFields, fn($f) => !empty($f['mapped_to'])));
                            $totalCount = count($extractedFields);
                            $percentage = $totalCount > 0 ? round(($mappedCount / $totalCount) * 100) : 0;
                        @endphp
                        <strong>{{ $mappedCount }}</strong> von <strong>{{ $totalCount }}</strong> Feldern zugeordnet ({{ $percentage }}%)
                    </p>
                    @if($mappedCount < $totalCount)
                        <p class="text-xs text-blue-600 dark:text-blue-500 mt-1">
                            ⚠️ Nicht zugeordnete Felder werden leer gelassen.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Help Text --}}
    <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg">
        <h5 class="text-sm font-medium text-gray-900 dark:text-white mb-2">
            💡 Anleitung
        </h5>
        <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1 list-disc list-inside">
            <li>Ziehen Sie Datenfelder von links auf die PDF-Formularfelder rechts</li>
            <li>Nutzen Sie die Auto-Zuordnung für eine automatische Vorschlagsfunktion</li>
            <li>Klicken Sie auf das ❌ um einzelne Zuordnungen zu entfernen</li>
            <li>Speichern Sie Ihre Änderungen mit dem "Speichern"-Button</li>
        </ul>
    </div>
</div>
