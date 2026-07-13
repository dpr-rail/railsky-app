<div>
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">
                {{ __('railsky.admin.authority_report_settings.field_mapping.title_default') }}: {{ ucfirst(str_replace('_', ' ', $reportType)) }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('railsky.admin.authority_report_settings.field_mapping.subtitle') }}
            </p>
        </div>

        @if(!empty($extractedFields))
            <div class="flex gap-2">
                <x-filament::button
                    wire:click="autoMap"
                    color="info"
                    size="sm"
                >
                    🪄 {{ __('railsky.admin.authority_report_settings.field_mapping.auto_map_button') }}
                </x-filament::button>

                <x-filament::button
                    wire:click="clearAllMappings"
                    wire:confirm="{{ __('railsky.admin.authority_report_settings.field_mapping.clear_all_confirm') }}"
                    color="gray"
                    size="sm"
                >
                    🗑️ {{ __('railsky.admin.authority_report_settings.field_mapping.clear_all_button') }}
                </x-filament::button>

                <x-filament::button
                    wire:click="saveMapping"
                    color="success"
                    size="sm"
                >
                    💾 {{ __('railsky.actions.save') }}
                </x-filament::button>
            </div>
        @endif
    </div>

    @if(empty($extractedFields))
        {{-- No fields extracted yet --}}
        <x-filament::section>
            <div class="flex flex-col items-center justify-center p-12">
                <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    {{ __('railsky.admin.authority_report_settings.field_mapping.no_template_title') }}
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ __('railsky.admin.authority_report_settings.field_mapping.no_template_body') }}
                </p>
            </div>
        </x-filament::section>
    @else
        {{-- PDF Preview (Top) --}}
        @if($templatePath && $settingId)
            <div
                x-data="{
                    currentPage: 1,
                    totalPages: 1,
                    showFieldNames: true,
                    lightboxOpen: false,
                    imageLoaded: false,

                    async init() {
                        await this.loadPageCount();
                    },

                    async loadPageCount() {
                        // Test up to 10 pages sequentially
                        for (let page = 1; page <= 10; page++) {
                            try {
                                const testResponse = await fetch(`{{ route('authority-report.template-preview', ['settingId' => $settingId, 'reportType' => $reportType]) }}?page=${page}`, { method: 'HEAD' });
                                if (!testResponse.ok) {
                                    this.totalPages = page - 1;
                                    console.log(`Total pages: ${this.totalPages}`);
                                    break;
                                }
                                this.totalPages = page;
                            } catch (error) {
                                this.totalPages = page - 1;
                                break;
                            }
                        }

                        if (this.totalPages === 0) {
                            this.totalPages = 1;
                        }
                    },

                    previousPage() {
                        if (this.currentPage > 1) {
                            this.currentPage--;
                            this.imageLoaded = false;
                        }
                    },

                    nextPage() {
                        if (this.currentPage < this.totalPages) {
                            this.currentPage++;
                            this.imageLoaded = false;
                        }
                    },

                    openLightbox() {
                        this.lightboxOpen = true;
                    },

                    getCurrentPageFields() {
                        // Use pdftk output to get fields per page
                        // For now, show all fields with page indicator
                        return @js($fieldNames ?? []);
                    }
                }"
                x-init="init()"
            >
                <x-filament::section class="mb-6">
                    <x-slot name="heading">
                        🖼️ {{ __('railsky.admin.authority_report_settings.field_mapping.preview_heading') }}
                    </x-slot>

                    {{-- Page Navigation --}}
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center gap-2">
                            <button
                                @click="previousPage()"
                                :disabled="currentPage <= 1"
                                class="px-3 py-1.5 text-sm font-medium rounded bg-blue-600 text-white hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed"
                            >
                                ← {{ __('railsky.admin.authority_report_settings.field_mapping.previous_page') }}
                            </button>
                            <span class="text-sm font-medium px-4" x-text="{{ Js::from(__('railsky.admin.authority_report_settings.field_mapping.page_of', ['current' => '__CUR__', 'total' => '__TOT__'])) }}.replace('__CUR__', currentPage).replace('__TOT__', totalPages)">
                            </span>
                            <button
                                @click="nextPage()"
                                :disabled="currentPage >= totalPages"
                                class="px-3 py-1.5 text-sm font-medium rounded bg-blue-600 text-white hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed"
                            >
                                {{ __('railsky.admin.authority_report_settings.field_mapping.next_page') }} →
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-2 text-sm font-medium">
                                <input
                                    type="checkbox"
                                    x-model="showFieldNames"
                                    class="rounded border-gray-300"
                                />
                                {{ __('railsky.admin.authority_report_settings.field_mapping.show_field_names') }}
                            </label>

                            <button
                                @click="openLightbox()"
                                class="px-3 py-1.5 text-sm font-medium rounded bg-green-600 text-white hover:bg-green-700"
                            >
                                🔍 {{ __('railsky.admin.authority_report_settings.field_mapping.fullscreen_zoom') }}
                            </button>
                        </div>
                    </div>

                    {{-- PDF Preview with Field Names Side by Side --}}
                    <div style="display: flex; gap: 1rem; background-color: #f9fafb; padding: 1rem; border-radius: 0.5rem;" class="dark:bg-gray-900">
                        {{-- PDF Image (Left) --}}
                        <div style="flex: 0 0 65%; min-width: 0;">
                            <img
                                :src="`{{ route('authority-report.template-preview', ['settingId' => $settingId, 'reportType' => $reportType]) }}?page=${currentPage}`"
                                alt="PDF Template Preview"
                                style="width: 100%; height: auto; max-height: 700px; object-fit: contain; display: block; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-radius: 0.5rem; border: 2px solid #d1d5db;"
                                class="dark:border-gray-600"
                                @load="imageLoaded = true"
                            />
                        </div>

                        {{-- Field Names List (Right) - Filtered by current page with mapping --}}
                        <div style="flex: 0 0 35%; min-width: 0;" x-show="showFieldNames">
                            <h4 style="font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem; color: #111827;" class="dark:text-white">
                                📋 {{ __('railsky.admin.authority_report_settings.field_mapping.fields_on_page', ['page' => '']) }}<span x-text="currentPage"></span>
                                (<span x-text="(@js($fieldNamesByPage ?? []))[currentPage] ? (@js($fieldNamesByPage ?? []))[currentPage].length : 0"></span>)
                            </h4>
                            <p style="font-size: 0.7rem; color: #6b7280; margin-bottom: 0.75rem;" class="dark:text-gray-400">
                                💡 {{ __('railsky.admin.authority_report_settings.field_mapping.multi_placeholder_hint') }}
                            </p>
                            <div style="background-color: white; border-radius: 0.5rem; border: 1px solid #e5e7eb; padding: 0.75rem; max-height: 650px; overflow-y: auto;" class="dark:bg-gray-800 dark:border-gray-700">
                                @php
                                    $fieldsByPageArray = $fieldNamesByPage ?? [];
                                @endphp

                                <template x-if="(@js($fieldsByPageArray))[currentPage] && (@js($fieldsByPageArray))[currentPage].length > 0">
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                        <template x-for="(fieldName, index) in (@js($fieldsByPageArray))[currentPage]" :key="fieldName + '_' + index">
                                            <div style="display: flex; flex-direction: column; gap: 0.25rem; padding: 0.5rem; background-color: #f9fafb; border-radius: 0.5rem; border: 1px solid #e5e7eb;"
                                                class="dark:bg-gray-800 dark:border-gray-700">
                                                {{-- Field name with number --}}
                                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                    <span style="flex-shrink: 0; width: 1.5rem; height: 1.5rem; display: flex; align-items: center; justify-content: center; background-color: #dbeafe; color: #1e40af; border-radius: 9999px; font-weight: 600; font-size: 10px;"
                                                        class="dark:bg-blue-900 dark:text-blue-300"
                                                        x-text="index + 1">
                                                    </span>
                                                    <span style="flex: 1; color: #374151; font-family: monospace; font-size: 11px; font-weight: 600; word-break: break-word;"
                                                        class="dark:text-gray-300"
                                                        x-text="fieldName">
                                                    </span>
                                                </div>

                                                {{-- Mapping dropdown --}}
                                                <div style="margin-left: 2rem;">
                                                    <select
                                                        @change="$wire.call('mapFieldFromDropdown', fieldName, $event.target.value).then(() => { $event.target.value = ''; })"
                                                        style="width: 100%; padding: 0.375rem; font-size: 11px; border: 1px solid #d1d5db; border-radius: 0.375rem; font-family: monospace;"
                                                        class="dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                                        <option value="">{{ __('railsky.admin.authority_report_settings.field_mapping.select_data_field_placeholder') }}</option>
                                                        @foreach($availablePlaceholders as $category => $fields)
                                                            <optgroup label="{{ ucfirst(str_replace('_', ' ', $category)) }}">
                                                                @foreach($fields as $key => $label)
                                                                    @php
                                                                        $placeholderValue = '@{{' . $category . '.' . $key . '}}';
                                                                    @endphp
                                                                    <option value="{{ $placeholderValue }}">
                                                                        {{ $label }}
                                                                    </option>
                                                                @endforeach
                                                            </optgroup>
                                                        @endforeach
                                                    </select>

                                                    {{-- Show current mappings (dynamically rendered for each field) --}}
                                                    @foreach($fieldsByPageArray as $pageNum => $fieldsOnPage)
                                                        @foreach($fieldsOnPage as $fieldNameOnPage)
                                                            <template x-if="fieldName === @js($fieldNameOnPage) && currentPage === {{ $pageNum }}">
                                                                <div style="margin-top: 0.5rem; display: flex; flex-direction: column; gap: 0.25rem;">
                                                                    @if(isset($fieldMapping[$fieldNameOnPage]))
                                                                        @php
                                                                            $mappings = $fieldMapping[$fieldNameOnPage];
                                                                            $mappingsArray = is_array($mappings) ? $mappings : [$mappings];
                                                                        @endphp
                                                                        @foreach($mappingsArray as $placeholder)
                                                                            <div style="padding: 0.375rem; background-color: #d1fae5; border: 1px solid #10b981; border-radius: 0.375rem; display: flex; align-items: center; justify-content: space-between;">
                                                                                <span style="font-size: 10px; color: #065f46; font-family: monospace;">{{ $placeholder }}</span>
                                                                                <button
                                                                                    wire:click="removePlaceholderFromField('{{ $fieldNameOnPage }}', '{{ $placeholder }}')"
                                                                                    type="button"
                                                                                    style="color: #059669; background: none; border: none; cursor: pointer; padding: 0.125rem;"
                                                                                    title="{{ __('railsky.admin.authority_report_settings.field_mapping.remove_placeholder_tooltip') }}">
                                                                                    <svg style="width: 0.75rem; height: 0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                                                    </svg>
                                                                                </button>
                                                                            </div>
                                                                        @endforeach
                                                                    @endif
                                                                </div>
                                                            </template>
                                                        @endforeach
                                                    @endforeach
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="!(@js($fieldsByPageArray))[currentPage] || (@js($fieldsByPageArray))[currentPage].length === 0">
                                    <p style="font-size: 0.75rem; color: #6b7280; text-align: center; padding: 1rem 0;" class="dark:text-gray-400">
                                        {{ __('railsky.admin.authority_report_settings.field_mapping.no_fields_on_page') }}
                                    </p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center">
                        💡 {{ __('railsky.admin.authority_report_settings.field_mapping.numbering_tip') }}
                    </div>

                    {{-- Lightbox Modal --}}
                    <div
                        x-show="lightboxOpen"
                        x-cloak
                        @click.self="lightboxOpen = false"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-90 p-4"
                        style="display: none;"
                    >
                        <div class="relative max-w-7xl w-full">
                            {{-- Close Button --}}
                            <button
                                @click="lightboxOpen = false"
                                class="absolute top-4 right-4 z-10 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-medium shadow-lg"
                            >
                                ✕ {{ __('railsky.admin.authority_report_settings.field_mapping.close') }}
                            </button>

                            {{-- Page Navigation in Lightbox --}}
                            <div class="absolute top-4 left-4 z-10 flex items-center gap-2 bg-white dark:bg-gray-800 rounded-lg shadow-lg p-2">
                                <button
                                    @click="previousPage()"
                                    :disabled="currentPage <= 1"
                                    class="px-3 py-1.5 text-sm font-medium rounded bg-blue-600 text-white hover:bg-blue-700 disabled:bg-gray-300"
                                >
                                    ←
                                </button>
                                <span class="text-sm font-medium px-2">
                                    <span x-text="currentPage"></span> / <span x-text="totalPages"></span>
                                </span>
                                <button
                                    @click="nextPage()"
                                    :disabled="currentPage >= totalPages"
                                    class="px-3 py-1.5 text-sm font-medium rounded bg-blue-600 text-white hover:bg-blue-700 disabled:bg-gray-300"
                                >
                                    →
                                </button>
                            </div>

                            {{-- Toggle Field Names in Lightbox --}}
                            <div class="absolute top-4 left-1/2 transform -translate-x-1/2 z-10 bg-white dark:bg-gray-800 rounded-lg shadow-lg p-2">
                                <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
                                    <input
                                        type="checkbox"
                                        x-model="showFieldNames"
                                        @change="renderPage()"
                                        class="rounded border-gray-300"
                                    />
                                    {{ __('railsky.admin.authority_report_settings.field_mapping.show_field_names') }}
                                </label>
                            </div>

                            {{-- Zoomed Image --}}
                            <div class="relative">
                                <img
                                    :src="`{{ route('authority-report.template-preview', ['settingId' => $settingId, 'reportType' => $reportType]) }}?page=${currentPage}`"
                                    alt="PDF Preview"
                                    class="w-full h-auto rounded shadow-2xl"
                                />
                            </div>
                        </div>
                    </div>
                </x-filament::section>
            </div>
        @endif


        {{-- Mapping Summary --}}
        <x-filament::section class="mt-6" color="info">
            <div class="flex items-start gap-3">
                <x-filament::icon
                    icon="heroicon-o-information-circle"
                    class="w-5 h-5 mt-0.5"
                />
                <div class="flex-1">
                    <h4 class="text-sm font-medium mb-1">
                        {{ __('railsky.admin.authority_report_settings.field_mapping.mapping_status_heading') }}
                    </h4>
                    <p class="text-sm">
                        @php
                            $mappedCount = count(array_filter($extractedFields, fn($f) => !empty($f['mapped_to'])));
                            $totalCount = count($extractedFields);
                            $percentage = $totalCount > 0 ? round(($mappedCount / $totalCount) * 100) : 0;
                        @endphp
                        <strong>{{ $mappedCount }}</strong> {{ __('railsky.admin.authority_report_settings.field_mapping.of') }} <strong>{{ $totalCount }}</strong> {{ __('railsky.admin.authority_report_settings.field_mapping.fields_mapped_suffix') }} ({{ $percentage }}%)
                    </p>
                    @if($mappedCount < $totalCount)
                        <p class="text-xs mt-1">
                            ⚠️ {{ __('railsky.admin.authority_report_settings.field_mapping.unmapped_warning') }}
                        </p>
                    @endif
                </div>
            </div>
        </x-filament::section>
    @endif

    {{-- Help Text --}}
    <x-filament::section class="mt-6">
        <x-slot name="heading">
            💡 {{ __('railsky.admin.authority_report_settings.field_mapping.instructions_heading') }}
        </x-slot>

        <ul class="text-sm space-y-1 list-disc list-inside">
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_new_navigate') }}</li>
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_new_fields') }}</li>
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_new_select') }}</li>
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_new_current') }}</li>
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_automap') }}</li>
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_remove') }}</li>
            <li>{{ __('railsky.admin.authority_report_settings.field_mapping.instructions_save') }}</li>
        </ul>
    </x-filament::section>
</div>
