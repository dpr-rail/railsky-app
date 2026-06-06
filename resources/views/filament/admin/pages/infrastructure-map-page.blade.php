<x-filament-panels::page>
    {{-- Tailwind Play CDN for utility classes --}}
    @push('scripts')
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = {
            important: false,
            darkMode: 'class',
            corePlugins: { preflight: false }
        }
    </script>
    @endpush

    {{-- Leaflet CSS & JS --}}
    @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        .leaflet-container { font-family: inherit; }
        /* Fullscreen styles for schematic view */
        .schematic-view:fullscreen,
        .schematic-view:-webkit-full-screen,
        .schematic-view:-moz-full-screen {
            display: flex !important;
            flex-direction: column !important;
            background: white !important;
        }
        .schematic-view:fullscreen .flex-1,
        .schematic-view:-webkit-full-screen .flex-1 {
            flex: 1 !important;
            min-height: 0 !important;
        }
        .element-marker {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
            font-size: 10px;
            font-weight: bold;
            color: white;
        }
        .defect-marker {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 4px;
            transform: rotate(45deg);
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.4);
            font-size: 11px;
            font-weight: bold;
            color: white;
        }
        .defect-marker-inner {
            transform: rotate(-45deg);
        }
        .defect-marker.historical {
            opacity: 0.6;
        }
        .defect-popup .popup-severity {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            color: white;
            margin-bottom: 4px;
        }
        .defect-popup .popup-status {
            font-size: 11px;
            color: #6b7280;
            margin-bottom: 4px;
        }
        .element-popup .popup-header {
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        .element-popup .popup-type {
            font-size: 11px;
            color: #6b7280;
        }
        .element-popup .popup-attr {
            font-size: 12px;
            margin-top: 4px;
        }
        .element-popup .popup-attr-label {
            color: #6b7280;
        }
        /* Schematic view styles */
        [x-ref="container"] {
            cursor: grab;
        }
        [x-ref="container"]:active {
            cursor: grabbing;
        }
        .element-group:hover circle {
            filter: drop-shadow(0 0 4px rgba(59, 130, 246, 0.5));
        }
        .linear-element rect:hover {
            filter: drop-shadow(0 0 4px rgba(59, 130, 246, 0.5));
        }
        /* Fullscreen styles - native fullscreen API */
        :fullscreen {
            background-color: white !important;
            display: flex !important;
            flex-direction: column !important;
            width: 100vw !important;
            height: 100vh !important;
        }
        :fullscreen > * {
            flex: 1;
            min-height: 0;
        }
        :fullscreen .flex-1 {
            flex: 1 1 0% !important;
            min-height: 0 !important;
        }
        .dark :fullscreen {
            background-color: #111827 !important;
        }
        /* Webkit fullscreen prefix */
        :-webkit-full-screen {
            background-color: white !important;
            display: flex !important;
            flex-direction: column !important;
            width: 100vw !important;
            height: 100vh !important;
        }
        :-webkit-full-screen > * {
            flex: 1;
            min-height: 0;
        }
        .dark :-webkit-full-screen {
            background-color: #111827 !important;
        }
        /* Ensure SVG clips content properly */
        svg[x-ref="svg"] {
            overflow: hidden;
        }
        /* Schematic SVG container fullscreen */
        :fullscreen [x-ref="container"],
        :-webkit-full-screen [x-ref="container"] {
            flex: 1 1 0% !important;
            min-height: 0 !important;
        }
        :fullscreen svg,
        :-webkit-full-screen svg {
            width: 100% !important;
            height: 100% !important;
        }
    </style>
    @endpush
    @php
        $activeLine = $this->activeLine;
        $elementTypesTree = $this->elementTypesTree;
        $mapDataCache = $this->mapDataCache;
    @endphp

    {{-- No active line selected --}}
    @if(!$activeLine)
        <div class="flex items-center justify-center h-[calc(100vh-12rem)]">
            <div class="text-center p-8 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <x-heroicon-o-map class="w-16 h-16 mx-auto mb-4 text-gray-300" />
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Keine Strecke ausgewählt</h3>
                <p class="text-gray-500 mb-4">Bitte wählen Sie eine aktive Strecke über das Benutzermenü aus.</p>
            </div>
        </div>
    @else
        <div
            x-data="{
                mapMode: @entangle('mapMode'),
                visibleTypes: @entangle('visibleTypes'),
                visibleEnumFilters: @entangle('visibleEnumFilters'),
                showDefects: @entangle('showDefects'),
                showHistoricalDefects: @entangle('showHistoricalDefects'),
                mapData: @js($mapDataCache),
                selectedElement: null,
                selectedDefect: null,
                elementTypesTree: @js($elementTypesTree),
                expandedNodes: {},
                showFilters: false,

                init() {
                    // Expand all root nodes by default
                    this.elementTypesTree.forEach(node => {
                        this.expandedNodes[node.id] = true;
                    });
                },

                async switchMapMode(mode) {
                    this.mapMode = mode;
                    await $wire.setMapMode(mode);
                    // Update local data from server after mode change
                    this.elementTypesTree = $wire.elementTypesTree;
                    this.mapData = $wire.mapDataCache;
                    // Re-expand root nodes
                    this.expandedNodes = {};
                    this.elementTypesTree.forEach(node => {
                        this.expandedNodes[node.id] = true;
                    });
                },

                handleSelectElement(elementId) {
                    // Find element in local data - no server call needed
                    // Convert to number for comparison (IDs from events might be strings)
                    const searchId = parseInt(elementId, 10);
                    console.log('handleSelectElement called:', elementId, 'searchId:', searchId);

                    this.selectedDefect = null; // close defect panel when element is selected

                    if (this.mapData && this.mapData.elements) {
                        const element = this.mapData.elements.find(e => parseInt(e.id, 10) === searchId);
                        console.log('Found element:', element);

                        if (element) {
                            this.selectedElement = {
                                id: element.id,
                                name: element.name || element.code,
                                code: element.code,
                                type: element.type_name,
                                km_position: element.km_from ?
                                    (element.km_to && element.km_to !== element.km_from
                                        ? `km ${parseFloat(element.km_from).toFixed(3)} - ${parseFloat(element.km_to).toFixed(3)}`
                                        : `km ${parseFloat(element.km_from).toFixed(3)}`)
                                    : null,
                                coordinates: (element.lat && element.lng)
                                    ? `${parseFloat(element.lat).toFixed(6)}, ${parseFloat(element.lng).toFixed(6)}`
                                    : null,
                                attributes: element.attributes || {},
                                edit_url: `/admin/inf-elements/${element.id}/edit`
                            };
                            console.log('Set selectedElement:', this.selectedElement);
                        } else {
                            console.warn('Element not found in mapData. Available IDs:', this.mapData.elements.map(e => e.id));
                        }
                    } else {
                        console.warn('No mapData or elements available');
                    }
                },

                handleSelectDefect(defectId) {
                    const searchId = parseInt(defectId, 10);
                    this.selectedElement = null; // close element panel when defect is selected

                    if (this.mapData && this.mapData.defects) {
                        const defect = this.mapData.defects.find(d => parseInt(d.id, 10) === searchId);
                        if (defect) {
                            this.selectedDefect = defect;
                        }
                    }
                },

                getKmPosition(km, kmRange) {
                    if (!kmRange || kmRange.max === kmRange.min) return 50;
                    return ((km - kmRange.min) / (kmRange.max - kmRange.min)) * 100;
                },

                isTypeVisible(typeId) {
                    const types = Array.isArray(this.visibleTypes) ? this.visibleTypes : Object.values(this.visibleTypes || {});
                    return types.includes(typeId);
                },

                isEnumFilterActive(typeId, attrCode, value) {
                    const key = `${typeId}_${attrCode}_${value}`;
                    const filters = this.visibleEnumFilters || {};
                    return filters[key] === true;
                },

                toggleNode(nodeId) {
                    this.expandedNodes[nodeId] = !this.expandedNodes[nodeId];
                },

                isNodeExpanded(nodeId) {
                    return this.expandedNodes[nodeId] === true;
                },

                async toggleTypeAndRefresh(typeId) {
                    await $wire.toggleType(typeId);
                    this.mapData = $wire.mapDataCache;
                },

                async toggleTypeWithChildrenAndRefresh(typeId, enable) {
                    await $wire.toggleTypeWithChildren(typeId, enable);
                    this.mapData = $wire.mapDataCache;
                },

                async toggleEnumFilterAndRefresh(typeId, attrCode, value) {
                    await $wire.toggleEnumFilter(typeId, attrCode, value);
                    this.mapData = $wire.mapDataCache;
                },

                async toggleEnumGroupAndRefresh(typeId, attrCode, enable) {
                    await $wire.toggleEnumGroup(typeId, attrCode, enable);
                    this.mapData = $wire.mapDataCache;
                },

                isAllChildrenVisible(node) {
                    if (node.is_enum_group || node.is_enum_value) {
                        return false;
                    }
                    if (!node.children || node.children.length === 0 || node.has_enum_filters) {
                        return this.isTypeVisible(node.id);
                    }
                    const typeChildren = node.children.filter(c => !c.is_enum_group && !c.is_enum_value);
                    if (typeChildren.length === 0) {
                        return this.isTypeVisible(node.id);
                    }
                    return typeChildren.every(child => this.isAllChildrenVisible(child)) && this.isTypeVisible(node.id);
                },

                isSomeChildrenVisible(node) {
                    if (node.is_enum_group || node.is_enum_value) {
                        return false;
                    }
                    if (!node.children || node.children.length === 0 || node.has_enum_filters) {
                        return this.isTypeVisible(node.id);
                    }
                    const typeChildren = node.children.filter(c => !c.is_enum_group && !c.is_enum_value);
                    if (typeChildren.length === 0) {
                        return this.isTypeVisible(node.id);
                    }
                    return typeChildren.some(child => this.isSomeChildrenVisible(child)) || this.isTypeVisible(node.id);
                },

                isEnumGroupAllSelected(node) {
                    if (!node.is_enum_group || !node.children) return false;
                    return node.children.every(child =>
                        this.isEnumFilterActive(child.type_id, child.attr_code, child.attr_value)
                    );
                },

                isEnumGroupSomeSelected(node) {
                    if (!node.is_enum_group || !node.children) return false;
                    return node.children.some(child =>
                        this.isEnumFilterActive(child.type_id, child.attr_code, child.attr_value)
                    );
                }
            }"
            class="h-[calc(100vh-12rem)] flex flex-col"
            @select-map-element.window="handleSelectElement($event.detail.id)"
            @select-map-defect.window="handleSelectDefect($event.detail.id)"
        >
            {{-- Top Toolbar with Map Mode and Controls --}}
            <div class="flex items-center justify-between mb-3 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-2">
                {{-- Map Mode Toggle --}}
                <div class="flex items-center gap-3">
                    <div class="flex rounded-lg overflow-hidden border border-gray-300 dark:border-gray-600">
                        <button
                            @click="switchMapMode('geographic')"
                            :class="mapMode === 'geographic' ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                            class="px-3 py-1.5 text-sm font-medium transition-colors flex items-center gap-1"
                        >
                            <x-heroicon-o-globe-alt class="w-4 h-4" />
                            Geografisch
                        </button>
                        <button
                            @click="switchMapMode('schematic')"
                            :class="mapMode === 'schematic' ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                            class="px-3 py-1.5 text-sm font-medium transition-colors flex items-center gap-1"
                        >
                            <x-heroicon-o-bars-3 class="w-4 h-4" />
                            Schematisch
                        </button>
                        <button
                            @click="switchMapMode('geometric')"
                            :class="mapMode === 'geometric' ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                            class="px-3 py-1.5 text-sm font-medium transition-colors flex items-center gap-1"
                        >
                            <x-heroicon-o-chart-bar class="w-4 h-4" />
                            Geometrisch
                        </button>
                    </div>

                    {{-- Filter Toggle Button --}}
                    <button
                        @click="showFilters = !showFilters; console.log('Filter toggled:', showFilters)"
                        :class="showFilters ? 'bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                        class="px-3 py-1.5 text-sm font-medium rounded-lg transition-colors flex items-center gap-1"
                    >
                        <x-heroicon-o-funnel class="w-4 h-4" />
                        Filter
                        <svg class="w-3 h-3 transition-transform" :class="showFilters ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>

                {{-- Element / Defect Count --}}
                <div class="text-sm text-gray-500 flex items-center gap-3">
                    <span><span x-text="mapData?.elements?.length || 0"></span> Elemente</span>
                    <template x-if="mapMode === 'geographic' && (showDefects || showHistoricalDefects)">
                        <span class="text-red-600 dark:text-red-400">
                            <span x-text="mapData?.defects?.length || 0"></span> Mängel
                        </span>
                    </template>
                </div>
            </div>

            <div class="flex flex-1 gap-3 min-h-0">
                {{-- Collapsible Sidebar with Element Type Tree --}}
                <div
                    x-show="showFilters"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-x-4"
                    x-transition:enter-end="opacity-100 translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-x-0"
                    x-transition:leave-end="opacity-0 -translate-x-4"
                    class="w-72 flex-shrink-0 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col"
                >
                    {{-- Quick Actions --}}
                    <div class="p-2 border-b border-gray-200 dark:border-gray-700 flex gap-2">
                        <button
                            wire:click="showAllTypes"
                            @click="mapData = $wire.mapDataCache"
                            class="flex-1 px-2 py-1.5 text-xs bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded text-gray-700 dark:text-gray-300"
                        >
                            Alle anzeigen
                        </button>
                        <button
                            wire:click="hideAllTypes"
                            @click="mapData = $wire.mapDataCache"
                            class="flex-1 px-2 py-1.5 text-xs bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded text-gray-700 dark:text-gray-300"
                        >
                            Alle ausblenden
                        </button>
                    </div>

                    {{-- Element Types Tree --}}
                    <div class="flex-1 overflow-auto p-2">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2 px-1">Element-Layer</p>

                        {{-- Recursive Tree Component --}}
                        <template x-for="node in elementTypesTree" :key="node.id">
                            <div class="tree-node" x-data="{ depth: 0 }">
                                {{-- Node Row --}}
                                <div
                                    class="flex items-center gap-1.5 py-1 px-1 rounded hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer"
                                    :style="{ paddingLeft: (depth * 16) + 'px' }"
                                >
                                    {{-- Expand/Collapse --}}
                                    <button
                                        x-show="node.children && node.children.length > 0"
                                        @click.stop="toggleNode(node.id)"
                                        class="w-5 h-5 flex items-center justify-center text-gray-400 hover:text-gray-600 flex-shrink-0"
                                    >
                                        <svg class="w-4 h-4 transition-transform" :class="isNodeExpanded(node.id) ? 'rotate-90' : ''" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                    <span x-show="!node.children || node.children.length === 0" class="w-5 flex-shrink-0"></span>

                                    {{-- Checkbox --}}
                                    <input
                                        type="checkbox"
                                        :checked="isAllChildrenVisible(node)"
                                        :indeterminate="!isAllChildrenVisible(node) && isSomeChildrenVisible(node)"
                                        @change="toggleTypeWithChildrenAndRefresh(node.id, $event.target.checked)"
                                        class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 flex-shrink-0"
                                    >

                                    {{-- Color indicator --}}
                                    <span class="w-3 h-3 rounded-full flex-shrink-0 border border-white shadow-sm" :style="{ backgroundColor: node.color }"></span>

                                    {{-- Name --}}
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate" x-text="node.name"></span>
                                </div>

                                {{-- Children Level 1 --}}
                                <template x-if="isNodeExpanded(node.id) && node.children && node.children.length > 0">
                                    <div>
                                        <template x-for="child in node.children" :key="child.id">
                                            <div class="tree-node">
                                                {{-- Type or Enum Group Node --}}
                                                <div
                                                    class="flex items-center gap-1.5 py-1 px-1 rounded hover:bg-gray-50 dark:hover:bg-gray-700/50"
                                                    :class="child.is_enum_group ? 'bg-gray-50/50 dark:bg-gray-700/30' : ''"
                                                    style="padding-left: 24px;"
                                                >
                                                    {{-- Expand/Collapse --}}
                                                    <button
                                                        x-show="child.children && child.children.length > 0"
                                                        @click.stop="toggleNode(child.id)"
                                                        class="w-4 h-4 flex items-center justify-center text-gray-400 hover:text-gray-600 flex-shrink-0"
                                                    >
                                                        <svg class="w-3 h-3 transition-transform" :class="isNodeExpanded(child.id) ? 'rotate-90' : ''" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                        </svg>
                                                    </button>
                                                    <span x-show="!child.children || child.children.length === 0" class="w-4 flex-shrink-0"></span>

                                                    {{-- Checkbox for Type or Enum Group --}}
                                                    <template x-if="!child.is_enum_group">
                                                        <input
                                                            type="checkbox"
                                                            :checked="isAllChildrenVisible(child)"
                                                            :indeterminate="!isAllChildrenVisible(child) && isSomeChildrenVisible(child)"
                                                            @change="toggleTypeWithChildrenAndRefresh(child.id, $event.target.checked)"
                                                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 w-3.5 h-3.5 flex-shrink-0"
                                                        >
                                                    </template>
                                                    <template x-if="child.is_enum_group">
                                                        <input
                                                            type="checkbox"
                                                            :checked="isEnumGroupAllSelected(child)"
                                                            :indeterminate="!isEnumGroupAllSelected(child) && isEnumGroupSomeSelected(child)"
                                                            @change="toggleEnumGroupAndRefresh(child.type_id, child.attr_code, $event.target.checked)"
                                                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 w-3.5 h-3.5 flex-shrink-0"
                                                        >
                                                    </template>

                                                    {{-- Color or Icon --}}
                                                    <template x-if="!child.is_enum_group">
                                                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="{ backgroundColor: child.color }"></span>
                                                    </template>
                                                    <template x-if="child.is_enum_group">
                                                        <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                                        </svg>
                                                    </template>

                                                    {{-- Name --}}
                                                    <span
                                                        class="text-xs truncate"
                                                        :class="child.is_enum_group ? 'text-gray-500 dark:text-gray-400 italic' : 'text-gray-600 dark:text-gray-400'"
                                                        x-text="child.name"
                                                    ></span>
                                                </div>

                                                {{-- Children Level 2 (Types or Enum Values) --}}
                                                <template x-if="isNodeExpanded(child.id) && child.children && child.children.length > 0">
                                                    <div>
                                                        <template x-for="grandchild in child.children" :key="grandchild.id">
                                                            <div class="tree-node">
                                                                <div
                                                                    class="flex items-center gap-1.5 py-0.5 px-1 rounded hover:bg-gray-50 dark:hover:bg-gray-700/50"
                                                                    style="padding-left: 48px;"
                                                                >
                                                                    {{-- Expand/Collapse for deeper levels --}}
                                                                    <button
                                                                        x-show="grandchild.children && grandchild.children.length > 0 && !grandchild.is_enum_value"
                                                                        @click.stop="toggleNode(grandchild.id)"
                                                                        class="w-3 h-3 flex items-center justify-center text-gray-400 hover:text-gray-600 flex-shrink-0"
                                                                    >
                                                                        <svg class="w-2.5 h-2.5 transition-transform" :class="isNodeExpanded(grandchild.id) ? 'rotate-90' : ''" fill="currentColor" viewBox="0 0 20 20">
                                                                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                                        </svg>
                                                                    </button>
                                                                    <span x-show="!grandchild.children || grandchild.children.length === 0 || grandchild.is_enum_value" class="w-3 flex-shrink-0"></span>

                                                                    {{-- Checkbox --}}
                                                                    <template x-if="!grandchild.is_enum_value && !grandchild.is_enum_group">
                                                                        <input
                                                                            type="checkbox"
                                                                            :checked="isTypeVisible(grandchild.id)"
                                                                            @change="toggleTypeAndRefresh(grandchild.id)"
                                                                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 w-3 h-3 flex-shrink-0"
                                                                        >
                                                                    </template>
                                                                    <template x-if="grandchild.is_enum_value">
                                                                        <input
                                                                            type="checkbox"
                                                                            :checked="isEnumFilterActive(grandchild.type_id, grandchild.attr_code, grandchild.attr_value)"
                                                                            @change="toggleEnumFilterAndRefresh(grandchild.type_id, grandchild.attr_code, grandchild.attr_value)"
                                                                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 w-3 h-3 flex-shrink-0"
                                                                        >
                                                                    </template>
                                                                    <template x-if="grandchild.is_enum_group">
                                                                        <input
                                                                            type="checkbox"
                                                                            :checked="isEnumGroupAllSelected(grandchild)"
                                                                            :indeterminate="!isEnumGroupAllSelected(grandchild) && isEnumGroupSomeSelected(grandchild)"
                                                                            @change="toggleEnumGroupAndRefresh(grandchild.type_id, grandchild.attr_code, $event.target.checked)"
                                                                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 w-3 h-3 flex-shrink-0"
                                                                        >
                                                                    </template>

                                                                    {{-- Color/Icon --}}
                                                                    <template x-if="grandchild.is_enum_value">
                                                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400 flex-shrink-0"></span>
                                                                    </template>
                                                                    <template x-if="grandchild.is_enum_group">
                                                                        <svg class="w-3 h-3 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                                                        </svg>
                                                                    </template>
                                                                    <template x-if="!grandchild.is_enum_value && !grandchild.is_enum_group">
                                                                        <span class="w-2 h-2 rounded-full flex-shrink-0" :style="{ backgroundColor: grandchild.color }"></span>
                                                                    </template>

                                                                    {{-- Name --}}
                                                                    <span
                                                                        class="text-xs truncate"
                                                                        :class="grandchild.is_enum_value ? 'text-gray-500 dark:text-gray-500' : grandchild.is_enum_group ? 'text-gray-500 dark:text-gray-400 italic' : 'text-gray-500 dark:text-gray-500'"
                                                                        x-text="grandchild.name"
                                                                    ></span>
                                                                </div>

                                                                {{-- Level 3+ for enum values --}}
                                                                <template x-if="isNodeExpanded(grandchild.id) && grandchild.children && grandchild.children.length > 0">
                                                                    <div>
                                                                        <template x-for="greatgrandchild in grandchild.children" :key="greatgrandchild.id">
                                                                            <div
                                                                                class="flex items-center gap-1.5 py-0.5 px-1 rounded hover:bg-gray-50 dark:hover:bg-gray-700/50"
                                                                                style="padding-left: 72px;"
                                                                            >
                                                                                <span class="w-3 flex-shrink-0"></span>
                                                                                <input
                                                                                    type="checkbox"
                                                                                    :checked="greatgrandchild.is_enum_value ? isEnumFilterActive(greatgrandchild.type_id, greatgrandchild.attr_code, greatgrandchild.attr_value) : isTypeVisible(greatgrandchild.id)"
                                                                                    @change="greatgrandchild.is_enum_value ? toggleEnumFilterAndRefresh(greatgrandchild.type_id, greatgrandchild.attr_code, greatgrandchild.attr_value) : toggleTypeAndRefresh(greatgrandchild.id)"
                                                                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 w-2.5 h-2.5 flex-shrink-0"
                                                                                >
                                                                                <span class="w-1.5 h-1.5 rounded-full bg-gray-300 flex-shrink-0"></span>
                                                                                <span class="text-[11px] text-gray-400 dark:text-gray-500 truncate" x-text="greatgrandchild.name"></span>
                                                                            </div>
                                                                        </template>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Defects Layer (geographic mode only) --}}
                    <template x-if="mapMode === 'geographic'">
                        <div class="border-t border-gray-200 dark:border-gray-700 p-2 flex-shrink-0">
                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2 px-1">Mängel-Layer</p>
                            <div class="space-y-1">
                                <button
                                    @click="$wire.toggleDefects().then(() => { mapData = $wire.mapDataCache; })"
                                    :class="showDefects ? 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 ring-1 ring-red-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                                    class="w-full flex items-center gap-2 px-2 py-1.5 text-xs rounded transition-colors"
                                >
                                    <span class="w-3 h-3 inline-block flex-shrink-0"
                                          style="background:#ef4444; transform: rotate(45deg); border-radius: 2px;"></span>
                                    Offene Mängel
                                    <svg x-show="showDefects" class="w-3 h-3 ml-auto text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <button
                                    @click="$wire.toggleHistoricalDefects().then(() => { mapData = $wire.mapDataCache; })"
                                    :class="showHistoricalDefects ? 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 ring-1 ring-green-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                                    class="w-full flex items-center gap-2 px-2 py-1.5 text-xs rounded transition-colors"
                                >
                                    <span class="w-3 h-3 rounded-full flex-shrink-0 inline-block"
                                          style="background:#22c55e; opacity:0.65;"></span>
                                    Behobene Mängel
                                    <svg x-show="showHistoricalDefects" class="w-3 h-3 ml-auto text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-1.5 px-1"
                               x-show="showDefects || showHistoricalDefects"
                               x-text="'(' + (mapData?.defects?.length || 0) + ' Mängel angezeigt)'">
                            </p>
                        </div>
                    </template>
                </div>

                {{-- Map Area --}}
                <div class="flex-1 relative min-w-0" wire:ignore.self>
                    <div class="absolute inset-0 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                        {{-- Geographic View with Leaflet --}}
                        <div x-show="mapMode === 'geographic'" x-cloak class="absolute inset-0"
                             wire:ignore.self
                             x-data="leafletMap()"
                             x-effect="updateMarkers(mapData)"
                             x-init="initMap(mapData)"
                        >
                            <div id="leaflet-map" class="w-full h-full" wire:ignore></div>

                            {{-- Top right controls: Fullscreen button --}}
                            <div class="absolute top-4 right-14 z-[1000] flex gap-2">
                                <button
                                    @click="toggleFullscreen()"
                                    class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-2 hover:bg-gray-100 dark:hover:bg-gray-700"
                                    title="Vollbild umschalten"
                                >
                                    <svg x-show="!isFullscreen" class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                                    </svg>
                                    <svg x-show="isFullscreen" class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25"/>
                                    </svg>
                                </button>
                            </div>

                            {{-- Bottom left info badge (moved from top to avoid overlap with zoom) --}}
                            <div class="absolute bottom-4 left-4 z-[1000] bg-white dark:bg-gray-800 rounded-lg shadow-lg px-3 py-2 text-sm">
                                <span class="text-gray-500">Mit Koordinaten:</span>
                                <span class="font-semibold" x-text="mapData?.elements?.filter(e => e.lat && e.lng).length || 0"></span>
                                <span class="text-gray-400 text-xs" x-show="mapData?.elements?.some(e => !e.lat || !e.lng)">
                                    | <span x-text="mapData?.elements?.filter(e => !e.lat || !e.lng).length || 0"></span> ohne
                                </span>
                            </div>
                        </div>

                    {{-- Schematic View (VzG-Style) --}}
                    <div x-show="mapMode === 'schematic'" x-cloak class="schematic-view absolute inset-0 flex flex-col bg-white dark:bg-gray-900"
                         wire:ignore.self
                         x-ref="schematicContainer"
                         x-data="schematicView()"
                         x-init="$nextTick(() => initWithData(mapData))"
                         x-effect="if (mapMode === 'schematic' && mapData) { $nextTick(() => updateView(mapData)) }"
                    >
                        {{-- Toolbar --}}
                        <div class="flex items-center justify-between p-2 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                            <div class="flex items-center gap-4">
                                <div class="text-sm">
                                    <span class="text-gray-500">Elemente:</span>
                                    <span class="font-semibold" x-text="elementCount"></span>
                                </div>
                                <div class="text-sm text-gray-500" x-show="totalKmMax > totalKmMin">
                                    km <span class="font-medium" x-text="totalKmMin.toFixed(3)"></span> –
                                    <span class="font-medium" x-text="totalKmMax.toFixed(3)"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                {{-- Paging Controls --}}
                                <div class="flex items-center gap-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-300 dark:border-gray-600 px-1">
                                    <button @click.stop.prevent="pageStart()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded" title="Zum Anfang" :disabled="!canPageBack()" :class="{ 'opacity-30 cursor-not-allowed': !canPageBack() }" type="button">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                                    </button>
                                    <button @click.stop.prevent="pageBack()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded" title="Zurück blättern" :disabled="!canPageBack()" :class="{ 'opacity-30 cursor-not-allowed': !canPageBack() }" type="button">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                    </button>
                                    <span class="text-xs text-gray-500 px-2" x-text="currentPage + '/' + totalPages"></span>
                                    <button @click.stop.prevent="pageForward()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded" title="Vorwärts blättern" :disabled="!canPageForward()" :class="{ 'opacity-30 cursor-not-allowed': !canPageForward() }" type="button">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                    <button @click.stop.prevent="pageEnd()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded" title="Zum Ende" :disabled="!canPageForward()" :class="{ 'opacity-30 cursor-not-allowed': !canPageForward() }" type="button">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                                    </button>
                                </div>

                                {{-- Zoom Controls --}}
                                <div class="flex items-center gap-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-300 dark:border-gray-600 px-1">
                                    <button @click.stop.prevent="zoomOut()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded" title="Mehr anzeigen (herauszoomen)" type="button">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM13 10H7"/></svg>
                                    </button>
                                    <span class="text-xs font-medium w-16 text-center" x-text="kmVisible.toFixed(1) + ' km'"></span>
                                    <button @click.stop.prevent="zoomIn()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded" title="Weniger anzeigen (hineinzoomen)" type="button">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/></svg>
                                    </button>
                                    <button @click.stop.prevent="resetZoom()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded border-l border-gray-300 dark:border-gray-600" title="1km Ansicht" type="button">
                                        <span class="text-xs font-medium pointer-events-none">1km</span>
                                    </button>
                                </div>

                                {{-- View range info --}}
                                <div class="text-xs text-gray-400 ml-2">
                                    km <span x-text="viewKmMin?.toFixed(1)"></span> – <span x-text="viewKmMax?.toFixed(1)"></span>
                                </div>

                                {{-- Debug: show current state --}}
                                <span class="ml-2 text-xs text-red-500" x-text="'pan:' + panKm.toFixed(2)"></span>

                                {{-- Print Button --}}
                                <button
                                    @click.stop.prevent="printSchematic()"
                                    class="ml-2 p-1.5 bg-white dark:bg-gray-800 rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700"
                                    title="Drucken / PDF erstellen"
                                    type="button"
                                >
                                    <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                </button>

                                {{-- Fullscreen Button --}}
                                <button
                                    @click.stop.prevent="toggleFullscreen()"
                                    class="p-1.5 bg-white dark:bg-gray-800 rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700"
                                    title="Vollbild umschalten"
                                    type="button"
                                >
                                    <svg x-show="!isFullscreen" class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                                    </svg>
                                    <svg x-show="isFullscreen" class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Schematic Canvas --}}
                        <div class="flex-1 overflow-hidden relative bg-white dark:bg-gray-900" x-ref="container"
                             style="overflow: hidden;"
                             @wheel.prevent="handleWheel($event)"
                             @mousedown="startPan($event)"
                             @mousemove="doPan($event)"
                             @mouseup="endPan()"
                             @mouseleave="endPan()"
                        >
                            {{-- SVG Schematic - rendered via JavaScript --}}
                            <svg x-ref="svg" class="w-full h-full block" :viewBox="viewBox" preserveAspectRatio="none" style="overflow: hidden; min-height: 200px;">
                                {{-- Background --}}
                                <rect x="0" y="0" :width="viewBoxWidth" :height="svgHeight" fill="#fafafa" class="dark:fill-gray-900" />

                                {{-- Grid lines group (rendered dynamically) --}}
                                <g x-ref="gridGroup"></g>

                                {{-- Main track line --}}
                                <line x-ref="trackMain" stroke="#374151" stroke-width="6" stroke-linecap="round"/>
                                <line x-ref="trackRail1" stroke="#1f2937" stroke-width="1"/>
                                <line x-ref="trackRail2" stroke="#1f2937" stroke-width="1"/>

                                {{-- Dynamic content groups --}}
                                <g x-ref="kmLabelsGroup"></g>
                                <g x-ref="restrictionsGroup"></g>
                                <g x-ref="elementsGroup"></g>
                                <g x-ref="linearElementsGroup"></g>
                            </svg>

                            {{-- Empty State --}}
                            <div x-show="elementCount === 0"
                                 class="absolute inset-0 flex items-center justify-center text-gray-500">
                                <div class="text-center">
                                    <x-heroicon-o-cube-transparent class="w-12 h-12 mx-auto mb-2 text-gray-300" />
                                    <p>Keine Elemente für diese Strecke</p>
                                    <a href="{{ route('filament.admin.resources.inf-elements.create') }}" class="text-primary-600 hover:underline text-sm mt-2 inline-block">
                                        Element erstellen
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Geometric View (Track Geometry Plan / Gleisgeometrischer Lageplan) --}}
                    <div x-show="mapMode === 'geometric'" x-cloak class="absolute inset-0 flex flex-col bg-white dark:bg-gray-900"
                         wire:ignore.self
                         x-ref="geometricContainer"
                         x-data="geometricView()"
                         x-init="$nextTick(() => initWithData(mapData))"
                         x-effect="if (mapMode === 'geometric' && mapData) { $nextTick(() => updateView(mapData)) }"
                    >
                        {{-- Toolbar --}}
                        <div class="flex items-center justify-between px-3 py-2 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 flex-shrink-0">
                            {{-- Left: Paging Controls --}}
                            <div class="flex items-center gap-2">
                                <div class="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                                    <button @click.stop.prevent="pageStart()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-l-lg" title="Zum Anfang" :disabled="!canPageBack()" :class="{ 'opacity-30 cursor-not-allowed': !canPageBack() }" type="button">
                                        <x-heroicon-o-chevron-double-left class="w-4 h-4" />
                                    </button>
                                    <button @click.stop.prevent="pageBack()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700" title="Zurück blättern" :disabled="!canPageBack()" :class="{ 'opacity-30 cursor-not-allowed': !canPageBack() }" type="button">
                                        <x-heroicon-o-chevron-left class="w-4 h-4" />
                                    </button>
                                    <span class="px-2 text-xs text-gray-600 dark:text-gray-300 min-w-[80px] text-center" x-text="currentPage + ' / ' + totalPages"></span>
                                    <button @click.stop.prevent="pageForward()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700" title="Vorwärts blättern" :disabled="!canPageForward()" :class="{ 'opacity-30 cursor-not-allowed': !canPageForward() }" type="button">
                                        <x-heroicon-o-chevron-right class="w-4 h-4" />
                                    </button>
                                    <button @click.stop.prevent="pageEnd()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-r-lg" title="Zum Ende" :disabled="!canPageForward()" :class="{ 'opacity-30 cursor-not-allowed': !canPageForward() }" type="button">
                                        <x-heroicon-o-chevron-double-right class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            {{-- Center: Zoom Controls --}}
                            <div class="flex items-center gap-2">
                                <div class="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                                    <button @click.stop.prevent="zoomOut()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-l-lg" title="Herauszoomen" type="button">
                                        <x-heroicon-o-minus class="w-4 h-4" />
                                    </button>
                                    <span class="px-2 text-xs text-gray-600 dark:text-gray-300 min-w-[60px] text-center" x-text="kmVisible.toFixed(1) + ' km'"></span>
                                    <button @click.stop.prevent="zoomIn()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700" title="Hineinzoomen" type="button">
                                        <x-heroicon-o-plus class="w-4 h-4" />
                                    </button>
                                    <button @click.stop.prevent="resetZoom()" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-r-lg border-l border-gray-300 dark:border-gray-600" title="1km Ansicht" type="button">
                                        <x-heroicon-o-viewfinder-circle class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            {{-- Right: Info & Actions --}}
                            <div class="flex items-center gap-2 text-xs text-gray-500">
                                <span x-text="'km ' + viewKmMin.toFixed(3) + ' - ' + viewKmMax.toFixed(3)"></span>
                                <button
                                    @click.stop.prevent="printGeometric()"
                                    class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded border border-gray-300 dark:border-gray-600"
                                    title="Drucken"
                                    type="button"
                                >
                                    <x-heroicon-o-printer class="w-4 h-4" />
                                </button>
                                <button
                                    @click.stop.prevent="toggleFullscreen()"
                                    class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-700 rounded border border-gray-300 dark:border-gray-600"
                                    title="Vollbild"
                                    type="button"
                                >
                                    <x-heroicon-o-arrows-pointing-out x-show="!isFullscreen" class="w-4 h-4" />
                                    <x-heroicon-o-arrows-pointing-in x-show="isFullscreen" class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        {{-- SVG Container --}}
                        <div class="flex-1 overflow-hidden relative" x-ref="container"
                             @wheel.prevent="handleWheel($event)"
                             @mousedown="startPan($event)"
                             @mousemove="doPan($event)"
                             @mouseup="endPan()"
                             @mouseleave="endPan()"
                        >
                            <svg x-ref="svg"
                                 class="w-full h-full"
                                 :viewBox="viewBox"
                                 preserveAspectRatio="xMidYMid meet"
                                 style="background: white;">
                                {{-- Grid Lines --}}
                                <g x-ref="gridGroup"></g>

                                {{-- Track Band (top section) --}}
                                <g x-ref="trackBandGroup">
                                    <line x-ref="trackMain" stroke="#374151" stroke-width="4" />
                                    <line x-ref="trackRail1" stroke="#6b7280" stroke-width="1" />
                                    <line x-ref="trackRail2" stroke="#6b7280" stroke-width="1" />
                                </g>

                                {{-- Track Elements on band --}}
                                <g x-ref="trackElementsGroup"></g>

                                {{-- KM Labels --}}
                                <g x-ref="kmLabelsGroup"></g>

                                {{-- Gradient Layer (Neigungslinie) --}}
                                <g x-ref="gradientLayerGroup">
                                    <text x="10" :y="gradientLayerY - 20" class="fill-gray-500" style="font-size: 10px; font-weight: 500;">Neigung</text>
                                    <line x-ref="gradientBaseLine" stroke="#e5e7eb" stroke-width="1" />
                                </g>

                                {{-- Curvature Layer (Krümmungslinie) --}}
                                <g x-ref="curvatureLayerGroup">
                                    <text x="10" :y="curvatureLayerY - 20" class="fill-gray-500" style="font-size: 10px; font-weight: 500;">Krümmung</text>
                                    <line x-ref="curvatureBaseLine" stroke="#e5e7eb" stroke-width="1" />
                                </g>

                                {{-- Cant Layer (Überhöhungslinie) --}}
                                <g x-ref="cantLayerGroup">
                                    <text x="10" :y="cantLayerY - 20" class="fill-gray-500" style="font-size: 10px; font-weight: 500;">Überhöhung</text>
                                    <line x-ref="cantBaseLine" stroke="#e5e7eb" stroke-width="1" />
                                </g>
                            </svg>

                            {{-- Empty State --}}
                            <div x-show="elementCount === 0"
                                 class="absolute inset-0 flex items-center justify-center text-gray-500">
                                <div class="text-center">
                                    <x-heroicon-o-chart-bar class="w-12 h-12 mx-auto mb-2 text-gray-300" />
                                    <p>Keine gleisgeometrischen Elemente</p>
                                    <p class="text-xs text-gray-400 mt-1">Elementtypen müssen für den geometrischen Plan aktiviert sein</p>
                                </div>
                            </div>
                        </div>

                        {{-- Legend --}}
                        <div class="px-3 py-2 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 flex-shrink-0">
                            <div class="flex items-center gap-6 text-xs text-gray-600 dark:text-gray-400">
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full bg-green-500"></span>
                                    <span>Neigung</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full bg-yellow-500"></span>
                                    <span>Krümmung</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                                    <span>Überhöhung</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    </div>{{-- Close inner overflow-hidden container --}}
                </div>
            </div>

            {{-- Element Details Panel - Inside x-data scope but with fixed positioning to overlay map --}}
            <div
                id="element-detail-panel"
                x-show="selectedElement"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 transform translate-x-4"
                x-transition:enter-end="opacity-100 transform translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 transform translate-x-0"
                x-transition:leave-end="opacity-0 transform translate-x-4"
                style="position: fixed; top: 100px; right: 40px; z-index: 99999; width: 320px;"
                class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden"
            >
                <div class="p-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between bg-primary-50 dark:bg-primary-900/20">
                    <div>
                        <p class="text-xs text-gray-500" x-text="selectedElement?.type"></p>
                        <p class="font-semibold text-gray-900 dark:text-white" x-text="selectedElement?.name || selectedElement?.code"></p>
                    </div>
                    <button @click="selectedElement = null" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-3 space-y-2 text-sm max-h-64 overflow-auto">
                    <div x-show="selectedElement?.km_position">
                        <span class="text-gray-500">Position:</span>
                        <span class="font-medium" x-text="selectedElement?.km_position"></span>
                    </div>
                    <div x-show="selectedElement?.coordinates">
                        <span class="text-gray-500">Koordinaten:</span>
                        <span class="font-medium text-xs" x-text="selectedElement?.coordinates"></span>
                    </div>
                    <template x-for="(value, key) in (selectedElement?.attributes || {})" :key="key">
                        <div>
                            <span class="text-gray-500" x-text="key + ':'"></span>
                            <span class="font-medium" x-text="value"></span>
                        </div>
                    </template>
                </div>
                <div class="p-3 border-t border-gray-200 dark:border-gray-700">
                    <a :href="selectedElement?.edit_url" class="text-primary-600 hover:underline text-sm">
                        Element bearbeiten →
                    </a>
                </div>
            </div>

            {{-- Defect Details Panel --}}
            <div
                id="defect-detail-panel"
                x-show="selectedDefect"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 transform translate-x-4"
                x-transition:enter-end="opacity-100 transform translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 transform translate-x-0"
                x-transition:leave-end="opacity-0 transform translate-x-4"
                style="position: fixed; top: 100px; right: 40px; z-index: 99999; width: 320px;"
                class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden"
            >
                {{-- Header with severity color --}}
                <div class="p-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between"
                     :style="selectedDefect ? 'background-color:' + selectedDefect.severity_color + '22;' : ''">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold text-white"
                                  :style="selectedDefect ? 'background-color:' + selectedDefect.severity_color : ''"
                                  x-text="selectedDefect?.severity_label"></span>
                            <span class="text-xs text-gray-500" x-text="selectedDefect?.code || ''"></span>
                        </div>
                        <p class="font-semibold text-gray-900 dark:text-white truncate" x-text="selectedDefect?.title"></p>
                    </div>
                    <button @click="selectedDefect = null" class="ml-2 flex-shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>

                {{-- Status badge --}}
                <div class="px-3 pt-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                          :class="{
                              'bg-red-100 text-red-700':    selectedDefect?.status === 'open',
                              'bg-yellow-100 text-yellow-700': selectedDefect?.status === 'in_progress',
                              'bg-green-100 text-green-700':  selectedDefect?.status === 'resolved',
                              'bg-blue-100 text-blue-700':    selectedDefect?.status === 'verified',
                          }"
                          x-text="{
                              open: 'Offen',
                              in_progress: 'In Bearbeitung',
                              resolved: 'Behoben',
                              verified: 'Verifiziert',
                          }[selectedDefect?.status] || selectedDefect?.status">
                    </span>
                </div>

                {{-- Details --}}
                <div class="p-3 space-y-2 text-sm max-h-72 overflow-auto">
                    <template x-if="selectedDefect?.element_name">
                        <div>
                            <span class="text-gray-500">Element:</span>
                            <span class="font-medium ml-1" x-text="selectedDefect?.element_name"></span>
                        </div>
                    </template>
                    <template x-if="selectedDefect?.km_location !== null && selectedDefect?.km_location !== undefined">
                        <div>
                            <span class="text-gray-500">Position:</span>
                            <span class="font-medium ml-1" x-text="'km ' + parseFloat(selectedDefect?.km_location).toFixed(3)"></span>
                        </div>
                    </template>
                    <template x-if="selectedDefect?.due_date">
                        <div>
                            <span class="text-gray-500">Fällig bis:</span>
                            <span class="font-medium ml-1"
                                  :class="selectedDefect?.status === 'open' || selectedDefect?.status === 'in_progress' ? 'text-red-600' : ''"
                                  x-text="selectedDefect?.due_date"></span>
                        </div>
                    </template>
                    <template x-if="selectedDefect?.reported_by">
                        <div>
                            <span class="text-gray-500">Gemeldet von:</span>
                            <span class="font-medium ml-1" x-text="selectedDefect?.reported_by"></span>
                        </div>
                    </template>
                    <template x-if="selectedDefect?.description">
                        <div class="pt-1 border-t border-gray-100 dark:border-gray-700">
                            <p class="text-gray-500 text-xs mb-0.5">Beschreibung:</p>
                            <p class="text-gray-700 dark:text-gray-300 text-xs leading-relaxed" x-text="selectedDefect?.description"></p>
                        </div>
                    </template>
                </div>

                {{-- Footer with link --}}
                <div class="p-3 border-t border-gray-200 dark:border-gray-700">
                    <a :href="selectedDefect?.edit_url" class="text-primary-600 hover:underline text-sm">
                        Mangel bearbeiten →
                    </a>
                </div>
            </div>
        </div>
    @endif
    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        document.addEventListener('alpine:init', () => {
            // Schematic View Component
            Alpine.data('schematicView', () => ({
                // View state
                kmVisible: 1,      // How many km are visible at once (default 1km)
                panKm: 0,          // Current pan position in km from totalKmMin
                isPanning: false,
                panStartX: 0,
                panStartKm: 0,
                isFullscreen: false,

                // Fixed SVG coordinate system - simple approach
                viewBoxWidth: 1000,   // Fixed internal width
                svgHeight: 300,       // Fixed internal height
                trackY: 150,          // Track Y position
                padding: 50,          // Left/right padding

                // Data
                totalKmMin: 0,
                totalKmMax: 10,
                viewKmMin: 0,
                viewKmMax: 1,
                elementCount: 0,
                currentMapData: null,
                lastDataHash: null,
                initialized: false,
                containerWidth: 800,
                containerHeight: 300,

                init() {
                    this.updateContainerSize();

                    // ResizeObserver fires reliably when container size changes (incl. fullscreen)
                    if (window.ResizeObserver && this.$refs.container) {
                        this._resizeObserver = new ResizeObserver(() => {
                            this.updateContainerSize();
                            if (this.currentMapData) this.renderSvg();
                        });
                        this._resizeObserver.observe(this.$refs.container);
                    }

                    window.addEventListener('resize', () => {
                        this.updateContainerSize();
                        if (this.currentMapData) this.renderSvg();
                    });

                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = !!document.fullscreenElement;
                    });
                },

                initWithData(mapData) {
                    console.log('initWithData called, already initialized:', this.initialized);
                    if (!this.initialized) {
                        this.updateView(mapData, true);
                        this.initialized = true;
                    } else {
                        // Just re-render without resetting view state
                        this.currentMapData = mapData;
                        this.renderSvg();
                    }
                },

                toggleFullscreen() {
                    if (!this.isFullscreen) {
                        // Ensure element is visible before requesting fullscreen
                        // (x-show should already have it visible in schematic mode)
                        this.$el.style.display = 'flex';
                        this.$el.requestFullscreen().catch(err => {
                            console.warn('Fullscreen request failed:', err);
                            this.$el.style.display = '';
                        });
                    } else {
                        document.exitFullscreen();
                        this.$el.style.display = '';
                    }
                },

                updateContainerSize() {
                    if (this.$refs.container) {
                        this.containerWidth = Math.max(this.$refs.container.clientWidth, 200);
                        this.containerHeight = Math.max(this.$refs.container.clientHeight, 200);
                        // Adjust SVG height to match container aspect ratio (with min/max limits)
                        const aspectRatio = this.containerHeight / this.containerWidth;
                        this.svgHeight = Math.max(200, Math.min(600, aspectRatio * this.viewBoxWidth));
                        this.trackY = this.svgHeight / 2;
                        console.log('Container size:', this.containerWidth, 'x', this.containerHeight, '-> SVG height:', this.svgHeight);
                    }
                },

                // viewBox always starts at 0,0 with fixed dimensions
                get viewBox() {
                    return `0 0 ${this.viewBoxWidth} ${this.svgHeight}`;
                },

                // Paging calculations
                get totalPages() {
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    return Math.max(1, Math.ceil(totalRange / this.kmVisible));
                },

                get currentPage() {
                    return Math.floor(this.panKm / this.kmVisible) + 1;
                },

                canPageBack() {
                    return this.panKm > 0.001;
                },

                canPageForward() {
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    return (this.panKm + this.kmVisible) < (totalRange - 0.001);
                },

                pageBack() {
                    console.log('pageBack() executing, current panKm:', this.panKm);
                    this.panKm = Math.max(0, this.panKm - this.kmVisible);
                    this.updateViewRange();
                    this.renderSvg();
                    console.log('pageBack() done, new panKm:', this.panKm);
                },

                pageForward() {
                    console.log('pageForward() executing, current panKm:', this.panKm);
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.min(maxPan, this.panKm + this.kmVisible);
                    this.updateViewRange();
                    this.renderSvg();
                    console.log('pageForward() done, new panKm:', this.panKm);
                },

                pageStart() {
                    console.log('pageStart() executing');
                    this.panKm = 0;
                    this.updateViewRange();
                    this.renderSvg();
                },

                pageEnd() {
                    console.log('pageEnd() executing');
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    this.panKm = Math.max(0, totalRange - this.kmVisible);
                    this.updateViewRange();
                    this.renderSvg();
                },

                updateView(mapData, forceReset = false) {
                    // Create a hash to detect if km range changed
                    const newHash = mapData?.kmRange ? `${mapData.kmRange.min}-${mapData.kmRange.max}` : 'empty';
                    const dataChanged = this.lastDataHash !== newHash;

                    console.log('updateView called, forceReset:', forceReset, 'dataChanged:', dataChanged, 'hash:', newHash);

                    this.currentMapData = mapData;

                    let newKmMin = 0;
                    let newKmMax = 10;

                    if (mapData && mapData.kmRange) {
                        newKmMin = Math.floor(parseFloat(mapData.kmRange.min) || 0);
                        newKmMax = Math.ceil(parseFloat(mapData.kmRange.max) || 10);
                        this.elementCount = mapData.elements?.length || 0;
                    } else {
                        this.elementCount = 0;
                    }

                    // Ensure minimum range
                    if (newKmMax - newKmMin < 1) {
                        newKmMax = newKmMin + 1;
                    }

                    // Only reset view state if data actually changed or forced
                    if (forceReset || dataChanged) {
                        this.totalKmMin = newKmMin;
                        this.totalKmMax = newKmMax;
                        this.panKm = 0;
                        const totalRange = this.totalKmMax - this.totalKmMin;
                        this.kmVisible = Math.min(1, totalRange);
                        this.lastDataHash = newHash;

                        console.log('View reset:', {
                            totalKmMin: this.totalKmMin,
                            totalKmMax: this.totalKmMax,
                            kmVisible: this.kmVisible
                        });
                    }

                    this.updateContainerSize();
                    this.updateViewRange();

                    setTimeout(() => {
                        this.renderSvg();
                    }, 50);
                },

                updateViewRange() {
                    this.viewKmMin = this.totalKmMin + this.panKm;
                    this.viewKmMax = this.viewKmMin + this.kmVisible;
                    // Clamp to total range
                    if (this.viewKmMax > this.totalKmMax) {
                        this.viewKmMax = this.totalKmMax;
                        this.viewKmMin = Math.max(this.totalKmMin, this.viewKmMax - this.kmVisible);
                    }
                },

                // Convert km position to SVG x coordinate (relative to visible range)
                kmToX(km) {
                    const usableWidth = this.viewBoxWidth - 2 * this.padding;
                    const relativeKm = km - this.viewKmMin;
                    return this.padding + (relativeKm / this.kmVisible) * usableWidth;
                },

                // Convert SVG x coordinate to km
                xToKm(x) {
                    const usableWidth = this.viewBoxWidth - 2 * this.padding;
                    const relativeX = x - this.padding;
                    return this.viewKmMin + (relativeX / usableWidth) * this.kmVisible;
                },

                // Returns the y coordinate for a side-mounted element.
                // rowIdx = 0 is nearest to track, higher = further away.
                // ROW_SPACING must match the value used in renderElements.
                getElementY(element, rowIdx, _unused, sideOverride = null) {
                    let side = sideOverride ?? element.schematic_side;
                    if (!side) {
                        const f = element.schematic_facing;
                        if (f === 'normal')  side = 'left';
                        else if (f === 'reverse') side = 'right';
                        else side = 'right';
                    }
                    const above = side !== 'right';
                    const ROW_SPACING = 38; // px between row baselines (matches renderElements)
                    const baseOffset = 24;  // px gap from track to first row baseline
                    const offset = baseOffset + rowIdx * ROW_SPACING;
                    return above
                        ? this.trackY - offset
                        : this.trackY + offset;
                },

                // Parse SVG string and return inner elements as a DOM fragment translated/scaled.
                // If valueOverride is set, replaces the first purely-numeric <text> content in the SVG.
                buildSvgSymbol(svgString, targetHeight, valueOverride = null) {
                    const parser = new DOMParser();
                    const svgDoc = parser.parseFromString(svgString, 'image/svg+xml');
                    const svgEl = svgDoc.documentElement;

                    // Substitute value into first numeric text node (e.g. "60" placeholder in Lf7)
                    if (valueOverride !== null) {
                        const textEls = svgEl.querySelectorAll('text');
                        for (const t of textEls) {
                            if (/^\d+$/.test(t.textContent.trim())) {
                                t.textContent = String(valueOverride);
                                break;
                            }
                        }
                    }

                    const vb = (svgEl.getAttribute('viewBox') || '0 0 20 30').split(/\s+/).map(Number);
                    const [, , vbW, vbH] = vb;
                    const scale = targetHeight / vbH;
                    const scaledW = vbW * scale;
                    const g = this.createSvgElement('g', {
                        transform: `translate(${-scaledW / 2}, 0) scale(${scale})`
                    });
                    Array.from(svgEl.children).forEach(child => {
                        g.appendChild(document.importNode(child, true));
                    });
                    return { group: g, width: scaledW, height: targetHeight };
                },

                getMarkerStep() {
                    if (this.kmVisible > 50) return 10;
                    if (this.kmVisible > 20) return 5;
                    if (this.kmVisible > 5) return 1;
                    if (this.kmVisible > 2) return 0.5;
                    if (this.kmVisible > 0.5) return 0.1;
                    return 0.05;
                },

                // SVG helper
                createSvgElement(tag, attrs = {}) {
                    const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
                    for (const [key, value] of Object.entries(attrs)) {
                        el.setAttribute(key, value);
                    }
                    return el;
                },

                renderSvg() {
                    console.log('renderSvg called', {
                        viewKmMin: this.viewKmMin,
                        viewKmMax: this.viewKmMax,
                        kmVisible: this.kmVisible,
                        trackY: this.trackY,
                        svgHeight: this.svgHeight
                    });

                    // Render grid lines
                    this.renderGrid();

                    // Update track lines - always span full visible width
                    const trackMain = this.$refs.trackMain;
                    const trackRail1 = this.$refs.trackRail1;
                    const trackRail2 = this.$refs.trackRail2;

                    if (trackMain) {
                        trackMain.setAttribute('x1', 0);
                        trackMain.setAttribute('y1', this.trackY);
                        trackMain.setAttribute('x2', this.viewBoxWidth);
                        trackMain.setAttribute('y2', this.trackY);
                    }
                    if (trackRail1) {
                        trackRail1.setAttribute('x1', 0);
                        trackRail1.setAttribute('y1', this.trackY - 2);
                        trackRail1.setAttribute('x2', this.viewBoxWidth);
                        trackRail1.setAttribute('y2', this.trackY - 2);
                    }
                    if (trackRail2) {
                        trackRail2.setAttribute('x1', 0);
                        trackRail2.setAttribute('y1', this.trackY + 2);
                        trackRail2.setAttribute('x2', this.viewBoxWidth);
                        trackRail2.setAttribute('y2', this.trackY + 2);
                    }

                    // Render km labels
                    this.renderKmLabels();

                    // Render restrictions
                    this.renderRestrictions();

                    // Render elements
                    this.renderElements();

                    // Render linear elements
                    this.renderLinearElements();
                },

                renderGrid() {
                    const group = this.$refs.gridGroup;
                    if (!group) return;

                    group.innerHTML = '';

                    // Draw vertical grid lines within visible range
                    const step = this.getMarkerStep();
                    let km = Math.ceil(this.viewKmMin / step) * step;

                    while (km <= this.viewKmMax) {
                        const x = this.kmToX(km);
                        if (x >= 0 && x <= this.viewBoxWidth) {
                            const line = this.createSvgElement('line', {
                                x1: x,
                                y1: 0,
                                x2: x,
                                y2: this.svgHeight,
                                stroke: '#e5e7eb',
                                'stroke-width': 1,
                                'stroke-dasharray': '4,4'
                            });
                            group.appendChild(line);
                        }
                        km += step;
                    }
                },

                renderKmLabels() {
                    const group = this.$refs.kmLabelsGroup;
                    if (!group) return;

                    group.innerHTML = '';

                    const step = this.getMarkerStep();
                    let km = Math.ceil(this.viewKmMin / step) * step;

                    while (km <= this.viewKmMax) {
                        const x = this.kmToX(km);
                        if (x >= this.padding && x <= this.viewBoxWidth - this.padding) {
                            const g = this.createSvgElement('g');

                            // Label at the top, horizontal
                            const text = this.createSvgElement('text', {
                                x: x, y: 22,
                                'text-anchor': 'middle',
                                style: 'font-size: 11px; fill: #374151;'
                            });
                            text.textContent = 'km ' + km.toFixed(3);
                            g.appendChild(text);

                            group.appendChild(g);
                        }
                        km += step;
                    }
                },

                renderRestrictions() {
                    const group = this.$refs.restrictionsGroup;
                    if (!group) return;

                    group.innerHTML = '';

                    const restrictions = (this.currentMapData?.restrictions || []).filter(r => {
                        // Show if restriction overlaps visible range
                        return r.km_to >= this.viewKmMin && r.km_from <= this.viewKmMax;
                    });

                    restrictions.forEach(restriction => {
                        const g = this.createSvgElement('g');

                        const x1 = this.kmToX(Math.max(restriction.km_from, this.viewKmMin));
                        const x2 = this.kmToX(Math.min(restriction.km_to, this.viewKmMax));

                        const rect = this.createSvgElement('rect', {
                            x: x1,
                            y: this.trackY - 25,
                            width: Math.max(x2 - x1, 4),
                            height: 15,
                            fill: restriction.type === 'permanent' ? '#fef3c7' : '#fee2e2',
                            stroke: '#d97706',
                            'stroke-width': 1,
                            rx: 2
                        });
                        g.appendChild(rect);

                        const text = this.createSvgElement('text', {
                            x: (x1 + x2) / 2,
                            y: this.trackY - 14,
                            'text-anchor': 'middle',
                            class: 'fill-amber-800',
                            style: 'font-size: 10px; font-weight: bold;'
                        });
                        text.textContent = restriction.speed_kmh + ' km/h';
                        g.appendChild(text);

                        group.appendChild(g);
                    });
                },

                renderElements() {
                    const group = this.$refs.elementsGroup;
                    if (!group) return;

                    group.innerHTML = '';

                    // Filter to point elements within visible range
                    const elements = (this.currentMapData?.elements || []).filter(e => {
                        if (e.km_to && e.km_to !== e.km_from) return false;
                        const km = parseFloat(e.km_from);
                        return km >= this.viewKmMin && km <= this.viewKmMax;
                    });

                    const SYMBOL_H = 32;  // height for side-mounted symbols
                    const CROSS_H  = 40;  // total height for crossing symbols (above + below track)
                    const LABEL_GAP = 11;

                    // Row-occupancy collision avoidance for side-mounted elements.
                    // Each side tracks which x-intervals are occupied per row.
                    // A new element is placed in the lowest row where its x-interval is free.
                    const SYMBOL_H = 32;
                    const ELEM_HALF_W = SYMBOL_H / 2 + 6; // half-width incl. label margin
                    const rowOccupancy = { above: {}, below: {} };

                    const placeElement = (x, above) => {
                        const occ = rowOccupancy[above ? 'above' : 'below'];
                        const x1 = x - ELEM_HALF_W, x2 = x + ELEM_HALF_W;
                        for (let row = 0; row < 20; row++) {
                            if (!occ[row]) occ[row] = [];
                            const conflicts = occ[row].some(([a, b]) => x2 > a && x1 < b);
                            if (!conflicts) { occ[row].push([x1, x2]); return row; }
                        }
                        return 0;
                    };

                    elements.forEach((element) => {
                        // Derive side from direction_validity when not explicitly set:
                        // 'normal' (ascending/RI)  → right side of track → below axis
                        // 'reverse' (descending/GeRi) → left side of track → above axis
                        const facing = element.schematic_facing; // 'normal' | 'reverse' | 'both' | null
                        let side = element.schematic_side;
                        if ((side === null || side === '') && facing === 'normal')  side = 'left';
                        if ((side === null || side === '') && facing === 'reverse') side = 'right';
                        const crossing = side === null || side === '';
                        const above = !crossing && side !== 'right'; // left = above; right = below
                        const x = this.kmToX(parseFloat(element.km_from));
                        const g = this.createSvgElement('g', {
                            class: 'element-group',
                            style: 'cursor: pointer;'
                        });

                        if (crossing) {
                            // Crossing elements (BÜ, Brücke, Durchlass): draw centered on track
                            // Translate so y=0 is at top of crossing zone (trackY - CROSS_H/2)
                            const crossY = this.trackY - CROSS_H / 2;
                            g.setAttribute('transform', `translate(${x}, ${crossY})`);

                            if (element.schematic_svg) {
                                try {
                                    const { group: sym } = this.buildSvgSymbol(
                                        element.schematic_svg, CROSS_H, element.schematic_value ?? null);
                                    g.appendChild(sym);
                                } catch (e) {
                                    g.appendChild(this.createSvgElement('line', {
                                        x1: 0, y1: 0, x2: 0, y2: CROSS_H,
                                        stroke: element.color || '#3b82f6', 'stroke-width': 2
                                    }));
                                }
                            } else {
                                g.appendChild(this.createSvgElement('line', {
                                    x1: 0, y1: 0, x2: 0, y2: CROSS_H,
                                    stroke: element.color || '#3b82f6', 'stroke-width': 2
                                }));
                            }
                            // Label above crossing
                            const lbl = this.createSvgElement('text', {
                                x: 4, y: -3,
                                style: 'font-size: 8px; font-weight: 500; fill: #374151;'
                            });
                            lbl.textContent = element.name || element.code || '';
                            g.appendChild(lbl);

                        } else {
                            // Side-mounted elements (signals, signs, platforms…)
                            const rowIdx = placeElement(x, above);
                            const y = this.getElementY(element, rowIdx, 0, side);
                            g.setAttribute('transform', `translate(${x}, ${y})`);

                            // Connection line from symbol edge to track
                            // For rotated symbols the symbol centre is at (0, SYMBOL_H/2);
                            // we still draw the dashed tie-line along the local y-axis.
                            const connY0 = above ? SYMBOL_H : 0;
                            const connY1 = this.trackY - y;
                            g.appendChild(this.createSvgElement('line', {
                                x1: 0, y1: connY0, x2: 0, y2: connY1,
                                stroke: '#9ca3af', 'stroke-width': 0.8, 'stroke-dasharray': '2,2'
                            }));

                            // --- Signal orientation ---
                            // SVG symbols are stored upright (mast at bottom, face at top).
                            // In the Streckenband the symbol must lie parallel to the track,
                            // rotated around the symbol centre (0, SYMBOL_H/2).
                            //   direction_validity = 'normal'  → train from left → face left  → rotate -90°
                            //   direction_validity = 'reverse' → train from right → face right → rotate +90°
                            //   null / 'both' / no attribute   → no rotation (upright, e.g. milepost)
                            // `facing` already set at forEach scope from schematic_facing
                            let symRotDeg = 0;
                            if (facing === 'normal')  symRotDeg = -90;
                            if (facing === 'reverse') symRotDeg =  90;

                            // Symbol
                            if (element.schematic_svg) {
                                try {
                                    const { group: sym } = this.buildSvgSymbol(
                                        element.schematic_svg, SYMBOL_H, element.schematic_value ?? null);
                                    if (symRotDeg !== 0) {
                                        const cx = 0;
                                        const cy = SYMBOL_H / 2;
                                        const existing = sym.getAttribute('transform') || '';
                                        sym.setAttribute('transform',
                                            `${existing} rotate(${symRotDeg}, ${cx}, ${cy})`);
                                    }
                                    g.appendChild(sym);
                                } catch (e) {
                                    g.appendChild(this.createSvgElement('circle', {
                                        r: 8, fill: element.color || '#3b82f6',
                                        stroke: 'white', 'stroke-width': 1.5
                                    }));
                                }
                            } else {
                                g.appendChild(this.createSvgElement('circle', {
                                    cx: 0, cy: SYMBOL_H / 2,
                                    r: 8, fill: element.color || '#3b82f6',
                                    stroke: 'white', 'stroke-width': 1.5
                                }));
                            }

                            // Labels: rotated or horizontal depending on element type setting
                            if (element.schematic_label_rotated) {
                                // Rotated 90° parallel to track, flowing away from it
                                // Above: translate(4, 0) rotate(-90)  → flows upward
                                // Below: translate(4, SYMBOL_H) rotate(90) → flows downward
                                const nameTransform = above
                                    ? `translate(4, 0) rotate(-90)`
                                    : `translate(4, ${SYMBOL_H}) rotate(90)`;
                                const labelText = this.createSvgElement('text', {
                                    transform: nameTransform,
                                    'text-anchor': 'start',
                                    style: 'font-size: 8px; font-weight: 500; fill: #374151;'
                                });
                                labelText.textContent = element.name || element.code || '';
                                g.appendChild(labelText);

                                // km label — 11 px offset perpendicular → appears beside name
                                const kmTransform = above
                                    ? `translate(4, 11) rotate(-90)`
                                    : `translate(4, ${SYMBOL_H + 11}) rotate(90)`;
                                const kmText = this.createSvgElement('text', {
                                    transform: kmTransform,
                                    'text-anchor': 'start',
                                    style: 'font-size: 7px; fill: #9ca3af;'
                                });
                                kmText.textContent = 'km ' + parseFloat(element.km_from).toFixed(3);
                                g.appendChild(kmText);
                            } else {
                                // Horizontal labels (mileposts, stations, etc.)
                                const labelY = above ? -LABEL_GAP + 4 : SYMBOL_H + LABEL_GAP;
                                const labelText = this.createSvgElement('text', {
                                    x: 0, y: labelY, 'text-anchor': 'middle',
                                    style: 'font-size: 8px; font-weight: 500; fill: #374151;'
                                });
                                labelText.textContent = element.name || element.code || '';
                                g.appendChild(labelText);

                                const kmY = above ? -LABEL_GAP - 5 : SYMBOL_H + LABEL_GAP + 9;
                                const kmText = this.createSvgElement('text', {
                                    x: 0, y: kmY, 'text-anchor': 'middle',
                                    style: 'font-size: 7px; fill: #9ca3af;'
                                });
                                kmText.textContent = parseFloat(element.km_from).toFixed(3);
                                g.appendChild(kmText);
                            }
                        }

                        g.addEventListener('click', (e) => {
                            e.stopPropagation();
                            window.dispatchEvent(new CustomEvent('select-map-element', {
                                detail: { id: element.id }
                            }));
                        });

                        group.appendChild(g);
                    });
                },

                renderLinearElements() {
                    const group = this.$refs.linearElementsGroup;
                    if (!group) return;

                    group.innerHTML = '';

                    const elements = (this.currentMapData?.elements || []).filter(e => {
                        if (!e.km_to || e.km_to === e.km_from) return false;
                        const kmFrom = parseFloat(e.km_from);
                        const kmTo = parseFloat(e.km_to);
                        return kmTo >= this.viewKmMin && kmFrom <= this.viewKmMax;
                    });

                    const LINEAR_H  = 12;  // height of side-mounted strips
                    const CROSS_H   = 40;  // height of crossing symbols (through track)
                    const TRACK_GAP = 4;   // gap between track and side strips

                    // Separate crossing elements (null side) from side-mounted elements
                    const crossingElements = [], aboveLayers = [], belowLayers = [];

                    elements.forEach(element => {
                        let side = element.schematic_side;
                        const f = element.schematic_facing;
                        if ((side === null || side === '') && f === 'normal')  side = 'left';
                        if ((side === null || side === '') && f === 'reverse') side = 'right';
                        if (side === null || side === '') {
                            crossingElements.push(element);
                        } else {
                            const above = side !== 'right'; // left = above; right = below
                            if (above) aboveLayers.push(element); else belowLayers.push(element);
                        }
                    });

                    // Crossing elements: continuous vertical line(s) through the track.
                    // For point elements: one line at km_from.
                    // For linear elements (e.g. Brücke with km_to): two lines (portals) at start and end.
                    // Label collision avoidance: track occupied x-ranges and alternate label rows.
                    const CHAR_PX   = 5.5;  // approx pixel width per character at 8px font
                    const LBL_ROW_H = 10;   // vertical step between label rows
                    const topY    = this.trackY - CROSS_H / 2;
                    const bottomY = this.trackY + CROSS_H / 2;
                    // rows[row] = rightmost used x so far
                    const labelRows = [topY - 4, topY - 4 - LBL_ROW_H, topY - 4 - 2 * LBL_ROW_H];

                    const drawCrossingLine = (parentG, xPos, color) => {
                        parentG.appendChild(this.createSvgElement('line', {
                            x1: xPos, y1: topY, x2: xPos, y2: bottomY,
                            stroke: color, 'stroke-width': 2.5
                        }));
                    };

                    crossingElements.forEach(element => {
                        const kmFrom  = parseFloat(element.km_from);
                        const kmTo    = element.km_to ? parseFloat(element.km_to) : null;
                        const color   = element.color || 'blue';
                        const label   = element.name || element.code || '';
                        const labelW  = label.length * CHAR_PX + 4;

                        const g = this.createSvgElement('g', { class: 'linear-element crossing', style: 'cursor:pointer;' });

                        // Draw vertical line(s)
                        if (kmFrom >= this.viewKmMin && kmFrom <= this.viewKmMax) {
                            drawCrossingLine(g, this.kmToX(kmFrom), color);
                        }
                        if (kmTo !== null && kmTo <= this.viewKmMax && kmTo > kmFrom) {
                            const x2 = this.kmToX(kmTo);
                            const x1 = this.kmToX(kmFrom);
                            if (x2 > x1 + 3) drawCrossingLine(g, x2, color);
                        }

                        // Place label: find lowest row whose right edge doesn't overlap
                        const labelX  = this.kmToX(kmFrom) + 3;
                        let rowIdx = 0;
                        for (let r = 0; r < labelRows.length; r++) {
                            // labelRows stores the rightmost used X in each row
                            // We reuse the array index as a right-edge tracker
                            // Actually store as objects: {y, rightX}
                        }
                        // Simpler: use labelRows as array of {y, rightX}
                        if (!this._crossLabelRows) {
                            this._crossLabelRows = labelRows.map(y => ({ y, rightX: -Infinity }));
                        }
                        let chosenRow = this._crossLabelRows[0];
                        for (const row of this._crossLabelRows) {
                            if (labelX > row.rightX + 2) { chosenRow = row; break; }
                            if (row.rightX < chosenRow.rightX) chosenRow = row;
                        }
                        chosenRow.rightX = labelX + labelW;

                        const lbl = this.createSvgElement('text', {
                            x: labelX, y: chosenRow.y,
                            style: 'font-size: 8px; fill: #4b5563;'
                        });
                        lbl.textContent = label;
                        g.appendChild(lbl);

                        g.addEventListener('click', () => {
                            window.dispatchEvent(new CustomEvent('select-map-element', { detail: { id: element.id } }));
                        });
                        group.appendChild(g);
                    });
                    // Reset row tracker after render
                    this._crossLabelRows = null;

                    // Side-mounted linear elements (Bahnsteig, Tunnel etc.)
                    // ldb = left = above track; rdb = right = below track
                    const renderLinear = (list, above) => {
                        list.forEach((element, layerIdx) => {
                            const kmFromClip = Math.max(parseFloat(element.km_from), this.viewKmMin);
                            const kmToClip   = Math.min(parseFloat(element.km_to),   this.viewKmMax);
                            const x1 = this.kmToX(kmFromClip);
                            const x2 = this.kmToX(kmToClip);
                            const w  = Math.max(x2 - x1, 4);

                            const layerOffset = layerIdx * (LINEAR_H + 2);
                            const stripY = above
                                ? this.trackY - TRACK_GAP - LINEAR_H - layerOffset
                                : this.trackY + TRACK_GAP + layerOffset;

                            const g = this.createSvgElement('g', { class: 'linear-element', style: 'cursor: pointer;' });

                            if (element.schematic_start_svg && element.schematic_end_svg && element.schematic_middle_svg) {
                                try {
                                    const SEG = 20;
                                    const clipG = this.createSvgElement('g', { transform: `translate(${x1}, ${stripY})` });
                                    const { group: startSym, width: sw } = this.buildSvgSymbol(element.schematic_start_svg, LINEAR_H);
                                    clipG.appendChild(startSym);
                                    const midW = Math.max(0, w - sw * 2);
                                    const tiles = Math.ceil(midW / SEG);
                                    const { group: midSym, width: mw } = this.buildSvgSymbol(element.schematic_middle_svg, LINEAR_H);
                                    for (let t = 0; t < tiles; t++) {
                                        const tile = midSym.cloneNode(true);
                                        tile.setAttribute('transform', `translate(${sw + t * mw}, 0)`);
                                        clipG.appendChild(tile);
                                    }
                                    const { group: endSym, width: ew } = this.buildSvgSymbol(element.schematic_end_svg, LINEAR_H);
                                    endSym.setAttribute('transform', `translate(${w - ew}, 0)`);
                                    clipG.appendChild(endSym);
                                    g.appendChild(clipG);
                                } catch (e) {
                                    g.appendChild(this.createSvgElement('rect', {
                                        x: x1, y: stripY, width: w, height: LINEAR_H,
                                        fill: element.color || '#3b82f6', rx: 2
                                    }));
                                }
                            } else {
                                g.appendChild(this.createSvgElement('rect', {
                                    x: x1, y: stripY, width: w, height: LINEAR_H,
                                    fill: element.color || '#3b82f6', rx: 2
                                }));
                            }

                            const labelY = above ? stripY - 3 : stripY + LINEAR_H + 9;
                            const text = this.createSvgElement('text', {
                                x: (x1 + x2) / 2, y: labelY, 'text-anchor': 'middle',
                                style: 'font-size: 8px; fill: #4b5563;'
                            });
                            text.textContent = element.name || element.code || '';
                            g.appendChild(text);

                            g.addEventListener('click', () => {
                                window.dispatchEvent(new CustomEvent('select-map-element', { detail: { id: element.id } }));
                            });
                            group.appendChild(g);
                        });
                    };

                    renderLinear(aboveLayers, true);
                    renderLinear(belowLayers, false);
                },

                // Zoom functions - kmVisible controls how many km are visible
                // zoomIn = show less km (more detail)
                // zoomOut = show more km (less detail)
                zoomIn() {
                    console.log('zoomIn called, current kmVisible:', this.kmVisible);
                    const oldKmVisible = this.kmVisible;
                    // Zoom in: show less km (minimum 0.25km)
                    this.kmVisible = Math.max(0.25, this.kmVisible / 1.5);
                    // Keep center in view
                    const centerKm = this.panKm + oldKmVisible / 2;
                    this.panKm = Math.max(0, centerKm - this.kmVisible / 2);
                    // Clamp pan
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.min(maxPan, this.panKm);
                    this.updateViewRange();
                    this.renderSvg();
                    console.log('After zoomIn:', { kmVisible: this.kmVisible, panKm: this.panKm });
                },

                zoomOut() {
                    console.log('zoomOut called, current kmVisible:', this.kmVisible);
                    const oldKmVisible = this.kmVisible;
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    // Zoom out: show more km (maximum = total range)
                    this.kmVisible = Math.min(totalRange, this.kmVisible * 1.5);
                    // Keep center in view
                    const centerKm = this.panKm + oldKmVisible / 2;
                    this.panKm = Math.max(0, centerKm - this.kmVisible / 2);
                    // Clamp pan
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.min(maxPan, this.panKm);
                    this.updateViewRange();
                    this.renderSvg();
                    console.log('After zoomOut:', { kmVisible: this.kmVisible, panKm: this.panKm });
                },

                resetZoom() {
                    console.log('resetZoom called');
                    this.kmVisible = 1; // Show 1km
                    this.panKm = 0;     // Start at beginning
                    this.updateViewRange();
                    this.renderSvg();
                },

                handleWheel(event) {
                    if (event.ctrlKey || event.metaKey) {
                        // Ctrl+wheel: zoom
                        if (event.deltaY < 0) {
                            this.zoomIn();
                        } else {
                            this.zoomOut();
                        }
                    } else {
                        // Regular wheel: pan
                        const totalRange = this.totalKmMax - this.totalKmMin;
                        const maxPan = Math.max(0, totalRange - this.kmVisible);
                        // Pan by a fraction of visible range
                        const delta = (event.deltaY / 100) * (this.kmVisible * 0.1);
                        this.panKm = Math.max(0, Math.min(maxPan, this.panKm + delta));
                        this.updateViewRange();
                        this.renderSvg();
                    }
                },

                startPan(event) {
                    if (event.button === 0) {
                        this.isPanning = true;
                        this.panStartX = event.clientX;
                        this.panStartKm = this.panKm;
                        if (this.$refs.container) {
                            this.$refs.container.style.cursor = 'grabbing';
                        }
                    }
                },

                doPan(event) {
                    if (!this.isPanning) return;
                    // Convert pixel delta to km delta
                    const pixelDelta = this.panStartX - event.clientX;
                    const kmPerPixel = this.kmVisible / this.containerWidth;
                    const kmDelta = pixelDelta * kmPerPixel;
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.max(0, Math.min(maxPan, this.panStartKm + kmDelta));
                    this.updateViewRange();
                    this.renderSvg();
                },

                endPan() {
                    this.isPanning = false;
                    if (this.$refs.container) {
                        this.$refs.container.style.cursor = 'grab';
                    }
                },

                printSchematic() {
                    console.log('printSchematic called');

                    // Get the SVG element
                    const svgElement = this.$refs.svg;
                    if (!svgElement) {
                        console.error('SVG element not found');
                        return;
                    }

                    // Clone the SVG for printing
                    const svgClone = svgElement.cloneNode(true);

                    // Get line info from parent scope
                    const lineInfo = this.currentMapData?.lineInfo || {};
                    const lineName = lineInfo.name || 'Strecke';
                    const lineCode = lineInfo.code || '';

                    // Format current date
                    const now = new Date();
                    const dateStr = now.toLocaleDateString('de-DE', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric'
                    });
                    const timeStr = now.toLocaleTimeString('de-DE', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    // Create print window
                    const printWindow = window.open('', '_blank', 'width=1200,height=800');
                    if (!printWindow) {
                        alert('Popup-Blocker verhindert das Öffnen des Druckfensters. Bitte erlauben Sie Popups für diese Seite.');
                        return;
                    }

                    // Build HTML using helper to avoid Blade/HTML parser issues
                    // Use hex escapes: \x3C = < and \x3E = >
                    var L = '\x3C';  // <
                    var R = '\x3E';  // >
                    var at = '\x40'; // @

                    var h = '<!DOCTYPE html>' + L + 'html lang="de"' + R + L + 'head' + R + L + 'meta charset="UTF-8"' + R;
                    h += L + 'title' + R + 'Streckenband - ' + lineName + L + '/title' + R;
                    h += L + 'style' + R;
                    h += at + 'page { size: A4 landscape; margin: 10mm; }';
                    h += '* { box-sizing: border-box; }';
                    h += 'body { font-family: Arial, sans-serif; margin: 0; padding: 15px; background: white; }';
                    h += '.plankopf { border: 2px solid #333; margin-bottom: 15px; display: flex; }';
                    h += '.plankopf-left { flex: 1; padding: 10px 15px; border-right: 1px solid #333; }';
                    h += '.plankopf-right { width: 200px; display: flex; flex-direction: column; }';
                    h += '.plankopf-cell { padding: 5px 10px; border-bottom: 1px solid #333; font-size: 11px; }';
                    h += '.plankopf-cell:last-child { border-bottom: none; }';
                    h += '.plankopf-cell label { display: block; font-size: 9px; color: #666; margin-bottom: 2px; }';
                    h += '.plankopf-title { font-size: 18px; font-weight: bold; margin: 0 0 5px 0; }';
                    h += '.plankopf-subtitle { font-size: 12px; color: #666; margin: 0; }';
                    h += '.plankopf-info { font-size: 11px; margin-top: 8px; }';
                    h += '.content { border: 1px solid #ccc; padding: 10px; background: #fafafa; }';
                    h += '.content svg { width: 100%; height: auto; max-height: 500px; }';
                    h += '.legend { margin-top: 15px; padding: 10px; border: 1px solid #ccc; font-size: 10px; }';
                    h += '.legend-title { font-weight: bold; margin-bottom: 8px; }';
                    h += '.legend-items { display: flex; flex-wrap: wrap; gap: 15px; }';
                    h += '.legend-item { display: flex; align-items: center; gap: 5px; }';
                    h += '.legend-color { width: 12px; height: 12px; border-radius: 50%; border: 1px solid #999; }';
                    h += '.footer { margin-top: 15px; font-size: 9px; color: #666; text-align: center; }';
                    h += at + 'media print { body { padding: 0; } .no-print { display: none !important; } }';
                    h += L + '/style' + R + L + '/head' + R + L + 'body' + R;

                    // Print controls (hidden when printing)
                    h += L + 'div class="no-print" style="margin-bottom: 15px; padding: 10px; background: #f0f0f0; border-radius: 5px;"' + R;
                    h += L + 'button onclick="window.print()" style="padding: 8px 20px; font-size: 14px; cursor: pointer; background: #3b82f6; color: white; border: none; border-radius: 4px;"' + R + 'Drucken / Als PDF speichern' + L + '/button' + R;
                    h += L + 'button onclick="window.close()" style="padding: 8px 20px; font-size: 14px; cursor: pointer; margin-left: 10px; background: #6b7280; color: white; border: none; border-radius: 4px;"' + R + 'Schließen' + L + '/button' + R;
                    h += L + 'span style="margin-left: 15px; color: #666; font-size: 12px;"' + R + 'Tipp: Im Druckdialog "Als PDF speichern" wählen.' + L + '/span' + R;
                    h += L + '/div' + R;

                    // Plankopf (Header)
                    h += L + 'div class="plankopf"' + R;
                    h += L + 'div class="plankopf-left"' + R;
                    h += L + 'h1 class="plankopf-title"' + R + 'Streckenband' + L + '/h1' + R;
                    h += L + 'p class="plankopf-subtitle"' + R + lineName + (lineCode ? ' (' + lineCode + ')' : '') + L + '/p' + R;
                    h += L + 'div class="plankopf-info"' + R;
                    h += L + 'strong' + R + 'Kilometerbereich:' + L + '/strong' + R + ' ' + this.viewKmMin.toFixed(3) + ' - ' + this.viewKmMax.toFixed(3) + ' km' + L + 'br' + R;
                    h += L + 'strong' + R + 'Gesamtstrecke:' + L + '/strong' + R + ' ' + this.totalKmMin.toFixed(3) + ' - ' + this.totalKmMax.toFixed(3) + ' km' + L + 'br' + R;
                    h += L + 'strong' + R + 'Elemente im Ausschnitt:' + L + '/strong' + R + ' ' + this.elementCount;
                    h += L + '/div' + R + L + '/div' + R;
                    h += L + 'div class="plankopf-right"' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Erstellt am' + L + '/label' + R + dateStr + L + '/div' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Uhrzeit' + L + '/label' + R + timeStr + L + '/div' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Maßstab' + L + '/label' + R + this.kmVisible.toFixed(1) + ' km sichtbar' + L + '/div' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Seite' + L + '/label' + R + this.currentPage + ' / ' + this.totalPages + L + '/div' + R;
                    h += L + '/div' + R + L + '/div' + R;

                    // SVG Content
                    h += L + 'div class="content"' + R + svgClone.outerHTML + L + '/div' + R;

                    // Legend
                    h += L + 'div class="legend"' + R;
                    h += L + 'div class="legend-title"' + R + 'Legende' + L + '/div' + R;
                    h += L + 'div class="legend-items"' + R + this.getLegendItems() + L + '/div' + R;
                    h += L + '/div' + R;

                    // Footer
                    h += L + 'div class="footer"' + R + 'Erstellt mit RailSky Infrastructure Management | ' + dateStr + ' ' + timeStr + L + '/div' + R;
                    h += L + '/body' + R + L + '/html' + R;

                    printWindow.document.write(h);
                    printWindow.document.close();
                },

                getLegendItems() {
                    var L = '\x3C';
                    var R = '\x3E';
                    // Get unique element types from current data
                    const elementTypes = new Map();
                    const elements = this.currentMapData?.elements || [];

                    elements.forEach(function(el) {
                        if (el.type && !elementTypes.has(el.type)) {
                            elementTypes.set(el.type, el.color || '#3b82f6');
                        }
                    });

                    let html = '';
                    elementTypes.forEach(function(color, type) {
                        html += L + 'div class="legend-item"' + R;
                        html += L + 'span class="legend-color" style="background-color: ' + color + '"' + R + L + '/span' + R;
                        html += L + 'span' + R + type + L + '/span' + R;
                        html += L + '/div' + R;
                    });

                    return html || (L + 'span style="color: #999;"' + R + 'Keine Elementtypen' + L + '/span' + R);
                }
            }));

            // Geometric View Component (Track Geometry Plan)
            Alpine.data('geometricView', () => ({
                // View state (similar to schematic)
                kmVisible: 1,
                panKm: 0,
                isPanning: false,
                panStartX: 0,
                panStartKm: 0,
                isFullscreen: false,

                // Fixed SVG coordinate system
                viewBoxWidth: 1000,
                svgHeight: 500,
                trackY: 80,
                padding: 50,

                // Layer Y positions
                gradientLayerY: 180,
                curvatureLayerY: 300,
                cantLayerY: 420,
                layerHeight: 80,

                // Data
                totalKmMin: 0,
                totalKmMax: 10,
                viewKmMin: 0,
                viewKmMax: 1,
                elementCount: 0,
                currentMapData: null,
                lastDataHash: null,
                initialized: false,
                containerWidth: 800,
                containerHeight: 500,

                init() {
                    console.log('geometricView init called');
                    this.updateContainerSize();
                    window.addEventListener('resize', () => {
                        this.updateContainerSize();
                        if (this.currentMapData) this.renderSvg();
                    });
                },

                initWithData(mapData) {
                    console.log('geometricView initWithData called');
                    if (!this.initialized) {
                        this.updateView(mapData, true);
                        this.initialized = true;
                    } else {
                        this.currentMapData = mapData;
                        this.renderSvg();
                    }
                },

                toggleFullscreen() {
                    const container = this.$el;
                    if (!container) return;

                    if (!this.isFullscreen) {
                        this._originalStyles = {
                            position: container.style.position,
                            inset: container.style.inset,
                            zIndex: container.style.zIndex,
                            width: container.style.width,
                            height: container.style.height
                        };
                        container.style.position = 'fixed';
                        container.style.inset = '0';
                        container.style.zIndex = '99999';
                        container.style.width = '100vw';
                        container.style.height = '100vh';
                        this.isFullscreen = true;
                        setTimeout(() => {
                            this.updateContainerSize();
                            this.renderSvg();
                        }, 50);
                    } else {
                        if (this._originalStyles) {
                            container.style.position = this._originalStyles.position || '';
                            container.style.inset = this._originalStyles.inset || '';
                            container.style.zIndex = this._originalStyles.zIndex || '';
                            container.style.width = this._originalStyles.width || '';
                            container.style.height = this._originalStyles.height || '';
                        }
                        this.isFullscreen = false;
                        setTimeout(() => {
                            this.updateContainerSize();
                            this.renderSvg();
                        }, 50);
                    }
                },

                updateContainerSize() {
                    if (this.$refs.container) {
                        this.containerWidth = Math.max(this.$refs.container.clientWidth, 200);
                        this.containerHeight = Math.max(this.$refs.container.clientHeight, 400);
                        const aspectRatio = this.containerHeight / this.containerWidth;
                        this.svgHeight = Math.max(400, Math.min(800, aspectRatio * this.viewBoxWidth));
                        // Recalculate layer positions
                        this.trackY = this.svgHeight * 0.15;
                        this.gradientLayerY = this.svgHeight * 0.35;
                        this.curvatureLayerY = this.svgHeight * 0.55;
                        this.cantLayerY = this.svgHeight * 0.75;
                        this.layerHeight = this.svgHeight * 0.15;
                    }
                },

                get viewBox() {
                    return '0 0 ' + this.viewBoxWidth + ' ' + this.svgHeight;
                },

                get totalPages() {
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    return Math.max(1, Math.ceil(totalRange / this.kmVisible));
                },

                get currentPage() {
                    return Math.floor(this.panKm / this.kmVisible) + 1;
                },

                canPageBack() {
                    return this.panKm > 0.001;
                },

                canPageForward() {
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    return (this.panKm + this.kmVisible) < (totalRange - 0.001);
                },

                pageBack() {
                    this.panKm = Math.max(0, this.panKm - this.kmVisible);
                    this.updateViewRange();
                    this.renderSvg();
                },

                pageForward() {
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.min(maxPan, this.panKm + this.kmVisible);
                    this.updateViewRange();
                    this.renderSvg();
                },

                pageStart() {
                    this.panKm = 0;
                    this.updateViewRange();
                    this.renderSvg();
                },

                pageEnd() {
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    this.panKm = Math.max(0, totalRange - this.kmVisible);
                    this.updateViewRange();
                    this.renderSvg();
                },

                updateView(mapData, forceReset = false) {
                    const newHash = mapData?.kmRange ? mapData.kmRange.min + '-' + mapData.kmRange.max : 'empty';
                    const dataChanged = this.lastDataHash !== newHash;

                    this.currentMapData = mapData;

                    let newKmMin = 0;
                    let newKmMax = 10;

                    if (mapData && mapData.kmRange) {
                        newKmMin = Math.floor(parseFloat(mapData.kmRange.min) || 0);
                        newKmMax = Math.ceil(parseFloat(mapData.kmRange.max) || 10);
                    }

                    // Count geometric elements
                    const geometricLayers = mapData?.geometricLayers || {};
                    this.elementCount = (geometricLayers.gradient?.length || 0) +
                                       (geometricLayers.curvature?.length || 0) +
                                       (geometricLayers.cant?.length || 0);

                    if (newKmMax - newKmMin < 1) {
                        newKmMax = newKmMin + 1;
                    }

                    if (forceReset || dataChanged) {
                        this.totalKmMin = newKmMin;
                        this.totalKmMax = newKmMax;
                        this.panKm = 0;
                        const totalRange = this.totalKmMax - this.totalKmMin;
                        this.kmVisible = Math.min(1, totalRange);
                        this.lastDataHash = newHash;
                    }

                    this.updateContainerSize();
                    this.updateViewRange();
                    setTimeout(() => this.renderSvg(), 50);
                },

                updateViewRange() {
                    this.viewKmMin = this.totalKmMin + this.panKm;
                    this.viewKmMax = this.viewKmMin + this.kmVisible;
                    if (this.viewKmMax > this.totalKmMax) {
                        this.viewKmMax = this.totalKmMax;
                        this.viewKmMin = Math.max(this.totalKmMin, this.viewKmMax - this.kmVisible);
                    }
                },

                kmToX(km) {
                    const usableWidth = this.viewBoxWidth - 2 * this.padding;
                    const relativeKm = km - this.viewKmMin;
                    return this.padding + (relativeKm / this.kmVisible) * usableWidth;
                },

                getMarkerStep() {
                    if (this.kmVisible > 50) return 10;
                    if (this.kmVisible > 20) return 5;
                    if (this.kmVisible > 5) return 1;
                    if (this.kmVisible > 2) return 0.5;
                    if (this.kmVisible > 0.5) return 0.1;
                    return 0.05;
                },

                createSvgElement(tag, attrs) {
                    attrs = attrs || {};
                    const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
                    for (const key in attrs) {
                        el.setAttribute(key, attrs[key]);
                    }
                    return el;
                },

                renderSvg() {
                    this.renderGrid();
                    this.renderTrackBand();
                    this.renderKmLabels();
                    this.renderGradientLayer();
                    this.renderCurvatureLayer();
                    this.renderCantLayer();
                },

                renderGrid() {
                    const group = this.$refs.gridGroup;
                    if (!group) return;
                    group.innerHTML = '';

                    const step = this.getMarkerStep();
                    let km = Math.ceil(this.viewKmMin / step) * step;

                    while (km <= this.viewKmMax) {
                        const x = this.kmToX(km);
                        if (x >= 0 && x <= this.viewBoxWidth) {
                            const line = this.createSvgElement('line', {
                                x1: x, y1: 0, x2: x, y2: this.svgHeight,
                                stroke: '#e5e7eb', 'stroke-width': 1, 'stroke-dasharray': '4,4'
                            });
                            group.appendChild(line);
                        }
                        km += step;
                    }
                },

                renderTrackBand() {
                    const trackMain = this.$refs.trackMain;
                    const trackRail1 = this.$refs.trackRail1;
                    const trackRail2 = this.$refs.trackRail2;

                    if (trackMain) {
                        trackMain.setAttribute('x1', 0);
                        trackMain.setAttribute('y1', this.trackY);
                        trackMain.setAttribute('x2', this.viewBoxWidth);
                        trackMain.setAttribute('y2', this.trackY);
                    }
                    if (trackRail1) {
                        trackRail1.setAttribute('x1', 0);
                        trackRail1.setAttribute('y1', this.trackY - 2);
                        trackRail1.setAttribute('x2', this.viewBoxWidth);
                        trackRail1.setAttribute('y2', this.trackY - 2);
                    }
                    if (trackRail2) {
                        trackRail2.setAttribute('x1', 0);
                        trackRail2.setAttribute('y1', this.trackY + 2);
                        trackRail2.setAttribute('x2', this.viewBoxWidth);
                        trackRail2.setAttribute('y2', this.trackY + 2);
                    }

                    // Also update base lines for each layer
                    const gradientBase = this.$refs.gradientBaseLine;
                    const curvatureBase = this.$refs.curvatureBaseLine;
                    const cantBase = this.$refs.cantBaseLine;

                    if (gradientBase) {
                        gradientBase.setAttribute('x1', 0);
                        gradientBase.setAttribute('y1', this.gradientLayerY);
                        gradientBase.setAttribute('x2', this.viewBoxWidth);
                        gradientBase.setAttribute('y2', this.gradientLayerY);
                    }
                    if (curvatureBase) {
                        curvatureBase.setAttribute('x1', 0);
                        curvatureBase.setAttribute('y1', this.curvatureLayerY);
                        curvatureBase.setAttribute('x2', this.viewBoxWidth);
                        curvatureBase.setAttribute('y2', this.curvatureLayerY);
                    }
                    if (cantBase) {
                        cantBase.setAttribute('x1', 0);
                        cantBase.setAttribute('y1', this.cantLayerY);
                        cantBase.setAttribute('x2', this.viewBoxWidth);
                        cantBase.setAttribute('y2', this.cantLayerY);
                    }

                    // Render track elements on band
                    this.renderTrackElements();
                },

                renderTrackElements() {
                    const group = this.$refs.trackElementsGroup;
                    if (!group) return;
                    group.innerHTML = '';

                    const elements = this.currentMapData?.elements || [];
                    elements.filter(e => {
                        const km = parseFloat(e.km_from);
                        return km >= this.viewKmMin && km <= this.viewKmMax;
                    }).forEach((element, index) => {
                        const x = this.kmToX(parseFloat(element.km_from));
                        const g = this.createSvgElement('g', {
                            transform: 'translate(' + x + ', ' + this.trackY + ')'
                        });

                        // Small marker on track
                        const marker = this.createSvgElement('circle', {
                            r: 4, fill: element.color || '#3b82f6',
                            stroke: 'white', 'stroke-width': 1
                        });
                        g.appendChild(marker);

                        // Code label
                        const text = this.createSvgElement('text', {
                            x: 0, y: -10, 'text-anchor': 'middle',
                            style: 'font-size: 8px; fill: #374151;'
                        });
                        text.textContent = element.code || '';
                        g.appendChild(text);

                        group.appendChild(g);
                    });
                },

                renderKmLabels() {
                    const group = this.$refs.kmLabelsGroup;
                    if (!group) return;
                    group.innerHTML = '';

                    const step = this.getMarkerStep();
                    let km = Math.ceil(this.viewKmMin / step) * step;

                    while (km <= this.viewKmMax) {
                        const x = this.kmToX(km);
                        if (x >= this.padding && x <= this.viewBoxWidth - this.padding) {
                            const g = this.createSvgElement('g');

                            // Tick mark
                            const line = this.createSvgElement('line', {
                                x1: x, x2: x,
                                y1: this.svgHeight - 25, y2: this.svgHeight - 15,
                                stroke: '#9ca3af', 'stroke-width': 1
                            });
                            g.appendChild(line);

                            // Label
                            const text = this.createSvgElement('text', {
                                x: x, y: this.svgHeight - 5,
                                'text-anchor': 'middle',
                                style: 'font-size: 10px; fill: #6b7280;'
                            });
                            text.textContent = km.toFixed(1);
                            g.appendChild(text);

                            group.appendChild(g);
                        }
                        km += step;
                    }
                },

                renderGradientLayer() {
                    const group = this.$refs.gradientLayerGroup;
                    if (!group) return;

                    // Clear previous elements (keep the label and base line)
                    const elementsToRemove = [];
                    group.childNodes.forEach(child => {
                        if (child.tagName !== 'text' && child !== this.$refs.gradientBaseLine) {
                            elementsToRemove.push(child);
                        }
                    });
                    elementsToRemove.forEach(el => el.remove());

                    const elements = this.currentMapData?.geometricLayers?.gradient || [];
                    if (elements.length === 0) return;

                    const baseY = this.gradientLayerY;
                    const layerHeight = this.layerHeight * 0.8;
                    const color = '#22c55e';

                    // Scale: 1‰ = 5px offset from baseline (adjust as needed)
                    const permilleScale = 3;

                    // Sort by km_from
                    const sorted = [...elements].sort((a, b) => a.km_from - b.km_from);

                    // Draw gradient line segments between consecutive points
                    // Each element represents a gradient change point
                    for (let i = 0; i < sorted.length; i++) {
                        const elem = sorted[i];
                        const kmFrom = parseFloat(elem.km_from);

                        // Skip if completely outside view
                        if (kmFrom > this.viewKmMax) continue;

                        const x = this.kmToX(Math.max(kmFrom, this.viewKmMin));

                        // Get gradient values
                        const gradientStart = elem.gradient_start ?? elem.gradient_end ?? 0;
                        const gradientEnd = elem.gradient_end ?? elem.gradient_start ?? gradientStart;

                        // Calculate Y positions (negative gradient = line goes up visually)
                        const yStart = baseY - (gradientStart * permilleScale);
                        const yEnd = baseY - (gradientEnd * permilleScale);

                        // Draw vertical marker at the gradient change point
                        const marker = this.createSvgElement('line', {
                            x1: x, y1: baseY - layerHeight/2, x2: x, y2: baseY + 5,
                            stroke: color, 'stroke-width': 2
                        });
                        group.appendChild(marker);

                        // Draw gradient value label above
                        const gradientText = gradientStart >= 0 ? '+' + gradientStart.toFixed(1) + '‰' : gradientStart.toFixed(1) + '‰';
                        const label = this.createSvgElement('text', {
                            x: x, y: baseY - layerHeight/2 - 5,
                            'text-anchor': 'middle',
                            style: 'font-size: 9px; fill: ' + color + '; font-weight: bold;'
                        });
                        label.textContent = gradientText;
                        group.appendChild(label);

                        // If there's a next element, draw the gradient line to it
                        if (i < sorted.length - 1) {
                            const nextElem = sorted[i + 1];
                            const nextKm = parseFloat(nextElem.km_from);

                            if (nextKm > this.viewKmMin) {
                                const x2 = this.kmToX(Math.min(nextKm, this.viewKmMax));

                                // Draw gradient line (shows the slope)
                                // The line should reflect the actual gradient
                                const lineY1 = baseY - (gradientEnd * permilleScale);
                                const lineY2 = baseY - ((nextElem.gradient_start ?? gradientEnd) * permilleScale);

                                const gradLine = this.createSvgElement('line', {
                                    x1: x, y1: lineY1, x2: x2, y2: lineY2,
                                    stroke: color, 'stroke-width': 2
                                });
                                group.appendChild(gradLine);

                                // Draw filled area below the gradient line
                                const polygon = this.createSvgElement('polygon', {
                                    points: `${x},${baseY} ${x},${lineY1} ${x2},${lineY2} ${x2},${baseY}`,
                                    fill: color, opacity: 0.2
                                });
                                group.appendChild(polygon);
                            }
                        }

                        // Show radius if present (for crest/sag curves)
                        if (elem.radius) {
                            const radiusLabel = this.createSvgElement('text', {
                                x: x + 5, y: baseY + 15,
                                style: 'font-size: 8px; fill: #6b7280;'
                            });
                            radiusLabel.textContent = 'R=' + elem.radius + 'm';
                            group.appendChild(radiusLabel);
                        }
                    }
                },

                renderCurvatureLayer() {
                    const group = this.$refs.curvatureLayerGroup;
                    if (!group) return;

                    const elementsToRemove = [];
                    group.childNodes.forEach(child => {
                        if (child.tagName !== 'text' && child !== this.$refs.curvatureBaseLine) {
                            elementsToRemove.push(child);
                        }
                    });
                    elementsToRemove.forEach(el => el.remove());

                    const elements = this.currentMapData?.geometricLayers?.curvature || [];
                    if (elements.length === 0) return;

                    const baseY = this.curvatureLayerY;
                    const layerHeight = this.layerHeight * 0.8;
                    const color = '#eab308';

                    // Scale: smaller radius = larger deflection
                    // Max deflection for radius ~200m, minimal for radius > 2000m
                    const maxDeflection = layerHeight / 2;

                    const sorted = [...elements].sort((a, b) => a.km_from - b.km_from);

                    for (let i = 0; i < sorted.length; i++) {
                        const elem = sorted[i];
                        const kmFrom = parseFloat(elem.km_from);
                        const kmTo = elem.km_to ? parseFloat(elem.km_to) : kmFrom;

                        if (kmTo < this.viewKmMin || kmFrom > this.viewKmMax) continue;

                        const x1 = this.kmToX(Math.max(kmFrom, this.viewKmMin));
                        const x2 = this.kmToX(Math.min(kmTo, this.viewKmMax));

                        const radius = elem.radius || 1000;
                        // Deflection inversely proportional to radius
                        // Smaller radius = more deflection
                        const deflection = Math.min(maxDeflection, maxDeflection * (500 / radius));

                        // Direction: 'left' curves deflect upward, 'right' curves deflect downward
                        const dir = elem.direction === 'left' ? -1 : (elem.direction === 'right' ? 1 : 0);
                        const yOffset = deflection * dir;

                        if (elem.curve_type === 'transition' || elem.type_code?.includes('transition')) {
                            // Transition curve: draw as ramp from baseline to deflection
                            const isStart = elem.type_code?.includes('start');
                            const polygon = this.createSvgElement('polygon', {
                                points: isStart
                                    ? `${x1},${baseY} ${x2},${baseY} ${x2},${baseY + yOffset}`
                                    : `${x1},${baseY + yOffset} ${x2},${baseY} ${x1},${baseY}`,
                                fill: color, opacity: 0.3,
                                stroke: color, 'stroke-width': 1
                            });
                            group.appendChild(polygon);
                        } else {
                            // Regular curve: draw as rectangle with deflection
                            const rect = this.createSvgElement('rect', {
                                x: x1,
                                y: dir < 0 ? baseY + yOffset : baseY,
                                width: Math.max(x2 - x1, 4),
                                height: Math.abs(yOffset) || 2,
                                fill: color, opacity: 0.3,
                                stroke: color, 'stroke-width': 1
                            });
                            group.appendChild(rect);
                        }

                        // Vertical markers at start and end
                        const startMarker = this.createSvgElement('line', {
                            x1: x1, y1: baseY - 10, x2: x1, y2: baseY + 10,
                            stroke: color, 'stroke-width': 1.5
                        });
                        group.appendChild(startMarker);

                        if (x2 > x1 + 10) {
                            const endMarker = this.createSvgElement('line', {
                                x1: x2, y1: baseY - 10, x2: x2, y2: baseY + 10,
                                stroke: color, 'stroke-width': 1.5
                            });
                            group.appendChild(endMarker);
                        }

                        // Radius label
                        const centerX = (x1 + x2) / 2;
                        const label = this.createSvgElement('text', {
                            x: centerX, y: baseY + yOffset - 5,
                            'text-anchor': 'middle',
                            style: 'font-size: 9px; fill: ' + color + '; font-weight: bold;'
                        });
                        label.textContent = 'R=' + radius + 'm';
                        group.appendChild(label);

                        // Direction indicator
                        if (elem.direction) {
                            const dirLabel = this.createSvgElement('text', {
                                x: centerX, y: baseY + 20,
                                'text-anchor': 'middle',
                                style: 'font-size: 8px; fill: #6b7280;'
                            });
                            dirLabel.textContent = elem.direction === 'left' ? '←' : '→';
                            group.appendChild(dirLabel);
                        }
                    }
                },

                renderCantLayer() {
                    const group = this.$refs.cantLayerGroup;
                    if (!group) return;

                    const elementsToRemove = [];
                    group.childNodes.forEach(child => {
                        if (child.tagName !== 'text' && child !== this.$refs.cantBaseLine) {
                            elementsToRemove.push(child);
                        }
                    });
                    elementsToRemove.forEach(el => el.remove());

                    const elements = this.currentMapData?.geometricLayers?.cant || [];
                    if (elements.length === 0) return;

                    const baseY = this.cantLayerY;
                    const layerHeight = this.layerHeight * 0.8;
                    const color = '#3b82f6';

                    // Scale: 1mm cant = 0.3px deflection (max ~160mm typical)
                    const cantScale = 0.3;

                    const sorted = [...elements].sort((a, b) => a.km_from - b.km_from);

                    for (let i = 0; i < sorted.length; i++) {
                        const elem = sorted[i];
                        const kmFrom = parseFloat(elem.km_from);
                        const kmTo = elem.km_to ? parseFloat(elem.km_to) : kmFrom;

                        if (kmTo < this.viewKmMin || kmFrom > this.viewKmMax) continue;

                        const x1 = this.kmToX(Math.max(kmFrom, this.viewKmMin));
                        const x2 = this.kmToX(Math.min(kmTo, this.viewKmMax));

                        const cantMm = elem.cant_mm || 0;
                        const yOffset = cantMm * cantScale;
                        const transitionLength = elem.transition_length || 0;

                        if (transitionLength > 0) {
                            // Transition ramp
                            const transX = this.kmToX(Math.min(kmFrom + transitionLength / 1000, kmTo));
                            const polygon = this.createSvgElement('polygon', {
                                points: `${x1},${baseY} ${transX},${baseY - yOffset} ${x2},${baseY - yOffset} ${x2},${baseY}`,
                                fill: color, opacity: 0.2,
                                stroke: color, 'stroke-width': 1
                            });
                            group.appendChild(polygon);
                        } else {
                            // Constant cant area
                            const rect = this.createSvgElement('rect', {
                                x: x1, y: baseY - yOffset,
                                width: Math.max(x2 - x1, 4), height: yOffset || 2,
                                fill: color, opacity: 0.2,
                                stroke: color, 'stroke-width': 1
                            });
                            group.appendChild(rect);
                        }

                        // Vertical markers
                        const startMarker = this.createSvgElement('line', {
                            x1: x1, y1: baseY - 10, x2: x1, y2: baseY + 5,
                            stroke: color, 'stroke-width': 1.5
                        });
                        group.appendChild(startMarker);

                        // Cant value label
                        const label = this.createSvgElement('text', {
                            x: x1 + 5, y: baseY - yOffset - 5,
                            style: 'font-size: 9px; fill: ' + color + '; font-weight: bold;'
                        });
                        label.textContent = cantMm + 'mm';
                        group.appendChild(label);
                    }
                },

                zoomIn() {
                    const oldKmVisible = this.kmVisible;
                    this.kmVisible = Math.max(0.25, this.kmVisible / 1.5);
                    const centerKm = this.panKm + oldKmVisible / 2;
                    this.panKm = Math.max(0, centerKm - this.kmVisible / 2);
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.min(maxPan, this.panKm);
                    this.updateViewRange();
                    this.renderSvg();
                },

                zoomOut() {
                    const oldKmVisible = this.kmVisible;
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    this.kmVisible = Math.min(totalRange, this.kmVisible * 1.5);
                    const centerKm = this.panKm + oldKmVisible / 2;
                    this.panKm = Math.max(0, centerKm - this.kmVisible / 2);
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.min(maxPan, this.panKm);
                    this.updateViewRange();
                    this.renderSvg();
                },

                resetZoom() {
                    this.kmVisible = 1;
                    this.panKm = 0;
                    this.updateViewRange();
                    this.renderSvg();
                },

                handleWheel(event) {
                    if (event.ctrlKey || event.metaKey) {
                        if (event.deltaY < 0) {
                            this.zoomIn();
                        } else {
                            this.zoomOut();
                        }
                    } else {
                        const totalRange = this.totalKmMax - this.totalKmMin;
                        const maxPan = Math.max(0, totalRange - this.kmVisible);
                        const delta = (event.deltaY / 100) * (this.kmVisible * 0.1);
                        this.panKm = Math.max(0, Math.min(maxPan, this.panKm + delta));
                        this.updateViewRange();
                        this.renderSvg();
                    }
                },

                startPan(event) {
                    if (event.button === 0) {
                        this.isPanning = true;
                        this.panStartX = event.clientX;
                        this.panStartKm = this.panKm;
                        if (this.$refs.container) {
                            this.$refs.container.style.cursor = 'grabbing';
                        }
                    }
                },

                doPan(event) {
                    if (!this.isPanning) return;
                    const pixelDelta = this.panStartX - event.clientX;
                    const kmPerPixel = this.kmVisible / this.containerWidth;
                    const kmDelta = pixelDelta * kmPerPixel;
                    const totalRange = this.totalKmMax - this.totalKmMin;
                    const maxPan = Math.max(0, totalRange - this.kmVisible);
                    this.panKm = Math.max(0, Math.min(maxPan, this.panStartKm + kmDelta));
                    this.updateViewRange();
                    this.renderSvg();
                },

                endPan() {
                    this.isPanning = false;
                    if (this.$refs.container) {
                        this.$refs.container.style.cursor = 'grab';
                    }
                },

                printGeometric() {
                    console.log('printGeometric called');
                    // Similar to schematic print but with different layout
                    const svgElement = this.$refs.svg;
                    if (!svgElement) return;

                    const svgClone = svgElement.cloneNode(true);
                    const lineInfo = this.currentMapData?.lineInfo || {};
                    const lineName = lineInfo.name || 'Strecke';
                    const lineCode = lineInfo.code || '';

                    const now = new Date();
                    const dateStr = now.toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' });
                    const timeStr = now.toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' });

                    const printWindow = window.open('', '_blank', 'width=1200,height=800');
                    if (!printWindow) {
                        alert('Popup-Blocker verhindert das Öffnen des Druckfensters.');
                        return;
                    }

                    var L = '\x3C';
                    var R = '\x3E';
                    var at = '\x40';

                    var h = '<!DOCTYPE html>' + L + 'html lang="de"' + R + L + 'head' + R + L + 'meta charset="UTF-8"' + R;
                    h += L + 'title' + R + 'Gleisgeometrischer Lageplan - ' + lineName + L + '/title' + R;
                    h += L + 'style' + R;
                    h += at + 'page { size: A3 landscape; margin: 10mm; }';
                    h += '* { box-sizing: border-box; }';
                    h += 'body { font-family: Arial, sans-serif; margin: 0; padding: 15px; background: white; }';
                    h += '.plankopf { border: 2px solid #333; margin-bottom: 15px; display: flex; }';
                    h += '.plankopf-left { flex: 1; padding: 10px 15px; border-right: 1px solid #333; }';
                    h += '.plankopf-right { width: 200px; display: flex; flex-direction: column; }';
                    h += '.plankopf-cell { padding: 5px 10px; border-bottom: 1px solid #333; font-size: 11px; }';
                    h += '.plankopf-cell:last-child { border-bottom: none; }';
                    h += '.plankopf-cell label { display: block; font-size: 9px; color: #666; margin-bottom: 2px; }';
                    h += '.plankopf-title { font-size: 18px; font-weight: bold; margin: 0 0 5px 0; }';
                    h += '.plankopf-subtitle { font-size: 12px; color: #666; margin: 0; }';
                    h += '.content { border: 1px solid #ccc; padding: 10px; background: #fafafa; }';
                    h += '.content svg { width: 100%; height: auto; }';
                    h += '.legend { margin-top: 15px; padding: 10px; border: 1px solid #ccc; font-size: 10px; display: flex; gap: 30px; }';
                    h += '.legend-item { display: flex; align-items: center; gap: 5px; }';
                    h += '.legend-color { width: 12px; height: 12px; border-radius: 50%; }';
                    h += '.footer { margin-top: 15px; font-size: 9px; color: #666; text-align: center; }';
                    h += at + 'media print { body { padding: 0; } .no-print { display: none !important; } }';
                    h += L + '/style' + R + L + '/head' + R + L + 'body' + R;

                    h += L + 'div class="no-print" style="margin-bottom: 15px; padding: 10px; background: #f0f0f0; border-radius: 5px;"' + R;
                    h += L + 'button onclick="window.print()" style="padding: 8px 20px; font-size: 14px; cursor: pointer; background: #3b82f6; color: white; border: none; border-radius: 4px;"' + R + 'Drucken / Als PDF speichern' + L + '/button' + R;
                    h += L + 'button onclick="window.close()" style="padding: 8px 20px; font-size: 14px; cursor: pointer; margin-left: 10px; background: #6b7280; color: white; border: none; border-radius: 4px;"' + R + 'Schließen' + L + '/button' + R;
                    h += L + '/div' + R;

                    h += L + 'div class="plankopf"' + R;
                    h += L + 'div class="plankopf-left"' + R;
                    h += L + 'h1 class="plankopf-title"' + R + 'Gleisgeometrischer Lageplan' + L + '/h1' + R;
                    h += L + 'p class="plankopf-subtitle"' + R + lineName + (lineCode ? ' (' + lineCode + ')' : '') + L + '/p' + R;
                    h += L + '/div' + R;
                    h += L + 'div class="plankopf-right"' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Kilometerbereich' + L + '/label' + R + this.viewKmMin.toFixed(3) + ' - ' + this.viewKmMax.toFixed(3) + ' km' + L + '/div' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Erstellt am' + L + '/label' + R + dateStr + ' ' + timeStr + L + '/div' + R;
                    h += L + 'div class="plankopf-cell"' + R + L + 'label' + R + 'Seite' + L + '/label' + R + this.currentPage + ' / ' + this.totalPages + L + '/div' + R;
                    h += L + '/div' + R + L + '/div' + R;

                    h += L + 'div class="content"' + R + svgClone.outerHTML + L + '/div' + R;

                    h += L + 'div class="legend"' + R;
                    h += L + 'div class="legend-item"' + R + L + 'span class="legend-color" style="background: #22c55e;"' + R + L + '/span' + R + L + 'span' + R + 'Neigungslinie' + L + '/span' + R + L + '/div' + R;
                    h += L + 'div class="legend-item"' + R + L + 'span class="legend-color" style="background: #eab308;"' + R + L + '/span' + R + L + 'span' + R + 'Krümmungslinie' + L + '/span' + R + L + '/div' + R;
                    h += L + 'div class="legend-item"' + R + L + 'span class="legend-color" style="background: #3b82f6;"' + R + L + '/span' + R + L + 'span' + R + 'Überhöhungslinie' + L + '/span' + R + L + '/div' + R;
                    h += L + '/div' + R;

                    h += L + 'div class="footer"' + R + 'Erstellt mit RailSky Infrastructure Management | ' + dateStr + ' ' + timeStr + L + '/div' + R;
                    h += L + '/body' + R + L + '/html' + R;

                    printWindow.document.write(h);
                    printWindow.document.close();
                }
            }));

            // Leaflet Map Component
            Alpine.data('leafletMap', () => ({
                map: null,
                markersLayer: null,
                defectsLayer: null,
                currentBounds: null,
                initialBoundsSet: false,
                lastElementIds: null,
                isFullscreen: false,

                toggleFullscreen() {
                    const mapContainer = document.getElementById('leaflet-map')?.parentElement;
                    if (!mapContainer) return;

                    if (!this.isFullscreen) {
                        if (mapContainer.requestFullscreen) {
                            mapContainer.requestFullscreen();
                        } else if (mapContainer.webkitRequestFullscreen) {
                            mapContainer.webkitRequestFullscreen();
                        } else if (mapContainer.msRequestFullscreen) {
                            mapContainer.msRequestFullscreen();
                        }
                    } else {
                        if (document.exitFullscreen) {
                            document.exitFullscreen();
                        } else if (document.webkitExitFullscreen) {
                            document.webkitExitFullscreen();
                        } else if (document.msExitFullscreen) {
                            document.msExitFullscreen();
                        }
                    }
                },

                initMap(initialData) {
                    // Listen for fullscreen changes
                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = !!document.fullscreenElement;
                        // Invalidate map size after fullscreen change
                        setTimeout(() => {
                            if (this.map) {
                                this.map.invalidateSize();
                            }
                        }, 100);
                    });
                    // Wait for DOM
                    this.$nextTick(() => {
                        if (this.map) return;

                        const mapContainer = document.getElementById('leaflet-map');
                        if (!mapContainer) return;

                        // Initialize map
                        this.map = L.map('leaflet-map', {
                            zoomControl: true,
                            attributionControl: true
                        });

                        // Define base layers
                        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                        });

                        const openRailwayMap = L.tileLayer('https://{s}.tiles.openrailwaymap.org/standard/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; <a href="https://www.openrailwaymap.org/">OpenRailwayMap</a>'
                        });

                        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                            maxZoom: 19,
                            attribution: '&copy; Esri'
                        });

                        const topoLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                            maxZoom: 17,
                            attribution: '&copy; <a href="https://opentopomap.org">OpenTopoMap</a>'
                        });

                        // Add default layer
                        osmLayer.addTo(this.map);

                        // Layer control
                        const baseLayers = {
                            "OpenStreetMap": osmLayer,
                            "Satellit (Esri)": satelliteLayer,
                            "Topografisch": topoLayer
                        };

                        const overlayLayers = {
                            "Eisenbahn (OpenRailwayMap)": openRailwayMap
                        };

                        L.control.layers(baseLayers, overlayLayers, {
                            position: 'topright',
                            collapsed: true
                        }).addTo(this.map);

                        // Add OpenRailwayMap as overlay by default
                        openRailwayMap.addTo(this.map);

                        // Initialize markers layers
                        this.markersLayer = L.layerGroup().addTo(this.map);
                        this.defectsLayer = L.layerGroup().addTo(this.map);

                        // Set initial view (Germany center as fallback)
                        this.map.setView([51.1657, 10.4515], 6);

                        // Load initial markers and fit bounds
                        if (initialData) {
                            this.updateMarkers(initialData);
                        }
                    });
                },

                updateMarkers(mapData) {
                    if (!this.map || !this.markersLayer) return;

                    // Check if elements actually changed (by comparing IDs)
                    const currentElementIds = mapData?.elements?.map(e => e.id).sort().join(',') || '';
                    const elementsChanged = this.lastElementIds !== currentElementIds;
                    this.lastElementIds = currentElementIds;

                    // Clear existing markers
                    this.markersLayer.clearLayers();

                    if (!mapData || !mapData.elements || mapData.elements.length === 0) {
                        return;
                    }

                    const bounds = [];

                    mapData.elements.forEach(element => {
                        if (!element.lat || !element.lng) return;

                        const latLng = [element.lat, element.lng];
                        bounds.push(latLng);

                        // Create custom icon
                        const markerHtml = `
                            <div class="element-marker" style="
                                width: 24px;
                                height: 24px;
                                background-color: ${element.color};
                            ">
                                ${element.code ? element.code.charAt(0).toUpperCase() : '?'}
                            </div>
                        `;

                        const icon = L.divIcon({
                            html: markerHtml,
                            className: 'custom-marker',
                            iconSize: [24, 24],
                            iconAnchor: [12, 12],
                            popupAnchor: [0, -12]
                        });

                        // Build popup content
                        let popupContent = `
                            <div class="element-popup" style="min-width: 180px;">
                                <div class="popup-header">${element.name || element.code}</div>
                                <div class="popup-type" style="color: ${element.color};">${element.type_name}</div>
                                <div class="popup-attr">
                                    <span class="popup-attr-label">km:</span> ${element.km_from.toFixed(3)}
                                    ${element.km_to ? ' - ' + element.km_to.toFixed(3) : ''}
                                </div>
                        `;

                        // Add attributes
                        if (element.attributes && Object.keys(element.attributes).length > 0) {
                            for (const [key, value] of Object.entries(element.attributes)) {
                                popupContent += `
                                    <div class="popup-attr">
                                        <span class="popup-attr-label">${key}:</span> ${value}
                                    </div>
                                `;
                            }
                        }

                        popupContent += `
                                <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #e5e7eb;">
                                    <a href="/admin/inf-elements/${element.id}/edit"
                                       style="color: #2563eb; font-size: 12px;">
                                        Bearbeiten →
                                    </a>
                                </div>
                            </div>
                        `;

                        const marker = L.marker(latLng, { icon })
                            .bindPopup(popupContent)
                            .on('click', () => {
                                window.dispatchEvent(new CustomEvent('select-map-element', {
                                    detail: { id: element.id }
                                }));
                            });

                        this.markersLayer.addLayer(marker);
                    });

                    // Only fit bounds on initial load or when elements actually changed
                    if (bounds.length > 0 && (!this.initialBoundsSet || elementsChanged)) {
                        this.initialBoundsSet = true;
                        if (bounds.length === 1) {
                            this.map.setView(bounds[0], 15);
                        } else {
                            this.map.fitBounds(bounds, {
                                padding: [50, 50],
                                maxZoom: 16
                            });
                        }
                    }

                    // Update defect markers alongside element markers
                    this.updateDefects(mapData);
                },

                updateDefects(mapData) {
                    if (!this.map || !this.defectsLayer) return;

                    this.defectsLayer.clearLayers();

                    const defects = mapData?.defects;
                    if (!defects || defects.length === 0) return;

                    // Group defects by coordinates to detect overlaps
                    const coordGroups = {};
                    defects.forEach(defect => {
                        if (!defect.lat || !defect.lng) return;
                        const key = `${defect.lat.toFixed(6)},${defect.lng.toFixed(6)}`;
                        if (!coordGroups[key]) coordGroups[key] = [];
                        coordGroups[key].push(defect);
                    });

                    // Jitter offsets for up to 8 overlapping markers (spiral pattern)
                    const jitterOffsets = [
                        [0, 0],
                        [0.00010, 0],
                        [-0.00010, 0],
                        [0, 0.00015],
                        [0, -0.00015],
                        [0.00008, 0.00012],
                        [-0.00008, 0.00012],
                        [0.00008, -0.00012],
                    ];

                    defects.forEach((defect, globalIndex) => {
                        if (!defect.lat || !defect.lng) return;

                        // Calculate jitter based on position within coordinate group
                        const key = `${defect.lat.toFixed(6)},${defect.lng.toFixed(6)}`;
                        const group = coordGroups[key];
                        const posInGroup = group.indexOf(defect);
                        const offset = jitterOffsets[Math.min(posInGroup, jitterOffsets.length - 1)];

                        const latLng = [defect.lat + offset[0], defect.lng + offset[1]];
                        const isHistorical = defect.is_historical;

                        const markerHtml = `
                            <div class="defect-marker${isHistorical ? ' historical' : ''}"
                                 style="background-color: ${defect.severity_color}; border-color: white;">
                                <span class="defect-marker-inner">${isHistorical ? '✓' : '!'}</span>
                            </div>
                        `;

                        const icon = L.divIcon({
                            html: markerHtml,
                            className: 'custom-marker',
                            iconSize: [26, 26],
                            iconAnchor: [13, 13],
                            popupAnchor: [0, -13]
                        });

                        const marker = L.marker(latLng, { icon })
                            .on('click', () => {
                                window.dispatchEvent(new CustomEvent('select-map-defect', {
                                    detail: { id: defect.id }
                                }));
                            });

                        this.defectsLayer.addLayer(marker);
                    });
                }
            }));
        });
    </script>
    @endpush
</x-filament-panels::page>
