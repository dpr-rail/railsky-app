<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Left Sidebar: Tools & Shapes -->
        <div class="lg:col-span-1 space-y-4">
            <!-- Symbol Metadata -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.metadata') }}</h3>

                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('railsky.labels.code') }} *
                        </label>
                        <input type="text" wire:model="symbolCode"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm"
                               placeholder="signal_hp0">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('railsky.labels.name_de') }} *
                        </label>
                        <input type="text" wire:model="symbolNameDe"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm"
                               placeholder="Hp 0 (Halt)">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('railsky.labels.name_en') }}
                        </label>
                        <input type="text" wire:model="symbolNameEn"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm"
                               placeholder="Hp 0 (Stop)">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('railsky.infrastructure.labels.category') }} *
                        </label>
                        <select wire:model="symbolCategory"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                            @foreach($this->getCategories() as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('railsky.infrastructure.labels.subcategory') }}
                        </label>
                        <input type="text" wire:model="symbolSubcategory"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm"
                               placeholder="main_signal">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('railsky.infrastructure.symbol.linear_part') }}
                        </label>
                        <select wire:model="linearPart"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                            <option value="">{{ __('railsky.infrastructure.symbol.not_linear') }}</option>
                            @foreach($this->getLinearParts() as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Basic Shapes -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.shapes') }}</h3>

                <div class="grid grid-cols-4 gap-2">
                    <button onclick="addShape('rect')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Rechteck">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                        </svg>
                    </button>
                    <button onclick="addShape('circle')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Kreis">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"/>
                        </svg>
                    </button>
                    <button onclick="addShape('triangle')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Dreieck">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3L21 21H3L12 3Z"/>
                        </svg>
                    </button>
                    <button onclick="addShape('line')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Linie">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="4" y1="20" x2="20" y2="4"/>
                        </svg>
                    </button>
                    <button onclick="addShape('ellipse')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Ellipse">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <ellipse cx="12" cy="12" rx="10" ry="6"/>
                        </svg>
                    </button>
                    <button onclick="addShape('polygon')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Polygon">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2L22 8.5V15.5L12 22L2 15.5V8.5L12 2Z"/>
                        </svg>
                    </button>
                    <button onclick="addShape('arrow')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Pfeil">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12H19M19 12L12 5M19 12L12 19"/>
                        </svg>
                    </button>
                    <button onclick="addShape('text')" class="p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Text">
                        <svg class="w-8 h-8 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 7V4H20V7M9 20H15M12 4V20"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Color Palette -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.colors') }}</h3>

                <!-- Fill Color -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ __('railsky.infrastructure.symbol.fill_color') }}
                    </label>
                    <div class="grid grid-cols-8 gap-1">
                        @php
                            $colors = [
                                // Basic colors
                                '#000000', '#333333', '#666666', '#999999', '#CCCCCC', '#FFFFFF', '#FF0000', '#00FF00',
                                '#0000FF', '#FFFF00', '#FF00FF', '#00FFFF', '#FFA500', '#800080', '#008000', '#000080',
                                // Railway-related colors
                                '#DC2626', '#16A34A', '#2563EB', '#D97706', '#7C3AED', '#0D9488', '#DB2777', '#4B5563',
                                // Pastel colors
                                '#FCA5A5', '#86EFAC', '#93C5FD', '#FDE047', '#C4B5FD', '#5EEAD4', '#F9A8D4', '#D1D5DB',
                            ];
                        @endphp
                        @foreach($colors as $color)
                            <button onclick="setFillColor('{{ $color }}')"
                                    class="w-6 h-6 rounded border border-gray-300 dark:border-gray-600 hover:scale-110 transition-transform"
                                    style="background-color: {{ $color }}"
                                    title="{{ $color }}"></button>
                        @endforeach
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="color" id="customFillColor" value="#000000"
                               onchange="setFillColor(this.value)"
                               class="w-8 h-8 rounded cursor-pointer">
                        <button onclick="setFillColor('transparent')"
                                class="px-2 py-1 text-xs border rounded hover:bg-gray-100 dark:hover:bg-gray-700">
                            {{ __('railsky.infrastructure.symbol.transparent') }}
                        </button>
                    </div>
                </div>

                <!-- Stroke Color -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ __('railsky.infrastructure.symbol.stroke_color') }}
                    </label>
                    <div class="grid grid-cols-8 gap-1">
                        @foreach(array_slice($colors, 0, 16) as $color)
                            <button onclick="setStrokeColor('{{ $color }}')"
                                    class="w-6 h-6 rounded border border-gray-300 dark:border-gray-600 hover:scale-110 transition-transform"
                                    style="background-color: {{ $color }}"
                                    title="{{ $color }}"></button>
                        @endforeach
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="color" id="customStrokeColor" value="#000000"
                               onchange="setStrokeColor(this.value)"
                               class="w-8 h-8 rounded cursor-pointer">
                        <input type="number" id="strokeWidth" value="2" min="0" max="20" step="0.5"
                               onchange="setStrokeWidth(this.value)"
                               class="w-16 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm"
                               title="{{ __('railsky.infrastructure.symbol.stroke_width') }}">
                        <span class="text-sm text-gray-500">px</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Center: Canvas -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <!-- Toolbar -->
                <div class="flex flex-wrap gap-2 mb-4 pb-4 border-b dark:border-gray-700">
                    <button onclick="canvas.undo()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Rückgängig">
                        <x-heroicon-o-arrow-uturn-left class="w-4 h-4 inline"/> {{ __('railsky.actions.undo') }}
                    </button>
                    <button onclick="canvas.redo()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Wiederholen">
                        <x-heroicon-o-arrow-uturn-right class="w-4 h-4 inline"/> {{ __('railsky.actions.redo') }}
                    </button>
                    <div class="border-l dark:border-gray-600 mx-2"></div>
                    <button onclick="duplicateSelected()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Duplizieren">
                        <x-heroicon-o-document-duplicate class="w-4 h-4 inline"/>
                    </button>
                    <button onclick="deleteSelected()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Löschen">
                        <x-heroicon-o-trash class="w-4 h-4 inline"/>
                    </button>
                    <button onclick="bringToFront()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Nach vorne">
                        <x-heroicon-o-arrow-up class="w-4 h-4 inline"/>
                    </button>
                    <button onclick="sendToBack()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Nach hinten">
                        <x-heroicon-o-arrow-down class="w-4 h-4 inline"/>
                    </button>
                    <div class="border-l dark:border-gray-600 mx-2"></div>
                    <button onclick="groupSelected()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Gruppieren">
                        <x-heroicon-o-rectangle-group class="w-4 h-4 inline"/>
                    </button>
                    <button onclick="ungroupSelected()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Gruppierung aufheben">
                        <x-heroicon-o-squares-2x2 class="w-4 h-4 inline"/>
                    </button>
                    <div class="border-l dark:border-gray-600 mx-2"></div>
                    <button onclick="toggleGrid()" class="px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600" title="Raster ein/aus">
                        <x-heroicon-o-squares-plus class="w-4 h-4 inline"/>
                    </button>
                    <button onclick="toggleSnap()" id="snapButton" class="px-3 py-1.5 text-sm bg-primary-100 dark:bg-primary-700 rounded hover:bg-primary-200 dark:hover:bg-primary-600" title="Einrasten ein/aus">
                        <x-heroicon-o-viewfinder-circle class="w-4 h-4 inline"/>
                    </button>
                </div>

                <!-- Canvas Container -->
                <div class="relative bg-gray-50 dark:bg-gray-900 rounded-lg overflow-hidden" style="height: 500px;">
                    <canvas id="symbol-canvas"></canvas>

                    <!-- Anchor Point Indicator -->
                    <div id="anchor-indicator" class="absolute pointer-events-none" style="display: none;">
                        <div class="w-4 h-4 bg-red-500 rounded-full border-2 border-white shadow-lg transform -translate-x-1/2 -translate-y-1/2"></div>
                    </div>
                </div>

                <!-- Canvas Info -->
                <div class="flex justify-between items-center mt-4 text-sm text-gray-500">
                    <div>
                        <span id="canvas-size">100 x 100</span> |
                        <span id="zoom-level">100%</span>
                    </div>
                    <div>
                        <span id="selected-info">{{ __('railsky.infrastructure.symbol.no_selection') }}</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-4 flex justify-between">
                <div class="flex gap-2">
                    <button onclick="clearCanvas()" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600">
                        <x-heroicon-o-trash class="w-4 h-4 inline mr-1"/>
                        {{ __('railsky.infrastructure.symbol.clear_canvas') }}
                    </button>
                    <label class="px-4 py-2 bg-gray-200 dark:bg-gray-700 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 cursor-pointer">
                        <x-heroicon-o-arrow-up-tray class="w-4 h-4 inline mr-1"/>
                        {{ __('railsky.infrastructure.symbol.import_svg') }}
                        <input type="file" accept=".svg" onchange="importSVG(this)" class="hidden">
                    </label>
                    <button onclick="exportSVGToClipboard()" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600">
                        <x-heroicon-o-clipboard class="w-4 h-4 inline mr-1"/>
                        {{ __('railsky.infrastructure.symbol.copy_svg') }}
                    </button>
                </div>
                <button onclick="saveSymbol()" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                    <x-heroicon-o-check class="w-4 h-4 inline mr-1"/>
                    {{ __('railsky.actions.save') }}
                </button>
            </div>
        </div>

        <!-- Right Sidebar: Properties & Anchor -->
        <div class="lg:col-span-1 space-y-4">
            <!-- Object Properties -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.properties') }}</h3>

                <div class="space-y-3" id="object-properties">
                    <p class="text-sm text-gray-500">{{ __('railsky.infrastructure.symbol.select_object') }}</p>
                </div>
            </div>

            <!-- Anchor Point Settings -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.anchor_point') }}</h3>

                <p class="text-sm text-gray-500 mb-4">{{ __('railsky.infrastructure.symbol.anchor_description') }}</p>

                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            X (%)
                        </label>
                        <input type="number" wire:model.live="anchorXPercent" min="0" max="100" step="1"
                               onchange="updateAnchorIndicator()"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Y (%)
                        </label>
                        <input type="number" wire:model.live="anchorYPercent" min="0" max="100" step="1"
                               onchange="updateAnchorIndicator()"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                    </div>
                    <div class="grid grid-cols-3 gap-1">
                        <button onclick="setAnchorPreset(0, 0)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">TL</button>
                        <button onclick="setAnchorPreset(50, 0)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">TC</button>
                        <button onclick="setAnchorPreset(100, 0)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">TR</button>
                        <button onclick="setAnchorPreset(0, 50)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">ML</button>
                        <button onclick="setAnchorPreset(50, 50)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">C</button>
                        <button onclick="setAnchorPreset(100, 50)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">MR</button>
                        <button onclick="setAnchorPreset(0, 100)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">BL</button>
                        <button onclick="setAnchorPreset(50, 100)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">BC</button>
                        <button onclick="setAnchorPreset(100, 100)" class="p-2 border rounded text-xs hover:bg-gray-100 dark:hover:bg-gray-700">BR</button>
                    </div>
                </div>
            </div>

            <!-- Value Display Position -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.value_position') }}</h3>

                <p class="text-sm text-gray-500 mb-4">{{ __('railsky.infrastructure.symbol.value_description') }}</p>

                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="hasValuePosition" onchange="toggleValuePosition(this.checked)"
                               class="rounded border-gray-300 dark:border-gray-600">
                        <label for="hasValuePosition" class="text-sm">{{ __('railsky.infrastructure.symbol.show_value') }}</label>
                    </div>
                    <div id="valuePositionFields" class="hidden space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                X (%)
                            </label>
                            <input type="number" wire:model.live="valueXPercent" min="0" max="100" step="1"
                                   class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Y (%)
                            </label>
                            <input type="number" wire:model.live="valueYPercent" min="0" max="100" step="1"
                                   class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Preview -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">{{ __('railsky.infrastructure.symbol.preview') }}</h3>

                <div class="flex justify-center items-center bg-gray-50 dark:bg-gray-900 rounded-lg p-4" style="height: 120px;">
                    <div id="symbol-preview" class="border border-dashed border-gray-300 dark:border-gray-600 p-2">
                        <!-- SVG preview will be inserted here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fabric@5.3.1/dist/fabric.min.js"></script>
    <script>
        let canvas;
        let gridVisible = true;
        let snapEnabled = true;
        let gridSize = 10;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Fabric.js canvas
            canvas = new fabric.Canvas('symbol-canvas', {
                width: 500,
                height: 500,
                backgroundColor: '#ffffff',
                selection: true,
                preserveObjectStacking: true,
            });

            // Draw grid
            drawGrid();

            // Enable snapping
            canvas.on('object:moving', function(e) {
                if (snapEnabled) {
                    const obj = e.target;
                    obj.set({
                        left: Math.round(obj.left / gridSize) * gridSize,
                        top: Math.round(obj.top / gridSize) * gridSize
                    });
                }
            });

            // Update selection info
            canvas.on('selection:created', updateSelectionInfo);
            canvas.on('selection:updated', updateSelectionInfo);
            canvas.on('selection:cleared', function() {
                document.getElementById('selected-info').textContent = '{{ __('railsky.infrastructure.symbol.no_selection') }}';
                document.getElementById('object-properties').innerHTML = '<p class="text-sm text-gray-500">{{ __('railsky.infrastructure.symbol.select_object') }}</p>';
            });

            // Update preview on changes
            canvas.on('object:modified', updatePreview);
            canvas.on('object:added', updatePreview);
            canvas.on('object:removed', updatePreview);

            // Load existing SVG if editing
            @if($this->svgContent)
            fabric.loadSVGFromString(@json($this->svgContent), function(objects, options) {
                const group = fabric.util.groupSVGElements(objects, options);
                canvas.add(group);
                canvas.centerObject(group);
                canvas.renderAll();
                updatePreview();
            });
            @endif

            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Delete' || e.key === 'Backspace') {
                    deleteSelected();
                }
                if (e.ctrlKey && e.key === 'd') {
                    e.preventDefault();
                    duplicateSelected();
                }
                if (e.ctrlKey && e.key === 'g') {
                    e.preventDefault();
                    groupSelected();
                }
            });

            updateAnchorIndicator();
        });

        function drawGrid() {
            // Remove existing grid
            canvas.getObjects('line').forEach(function(obj) {
                if (obj.isGrid) canvas.remove(obj);
            });

            if (!gridVisible) return;

            const gridColor = '#e5e7eb';
            for (let i = 0; i <= canvas.width; i += gridSize) {
                const line = new fabric.Line([i, 0, i, canvas.height], {
                    stroke: gridColor,
                    strokeWidth: i % 50 === 0 ? 1 : 0.5,
                    selectable: false,
                    evented: false,
                    isGrid: true
                });
                canvas.add(line);
                canvas.sendToBack(line);
            }
            for (let i = 0; i <= canvas.height; i += gridSize) {
                const line = new fabric.Line([0, i, canvas.width, i], {
                    stroke: gridColor,
                    strokeWidth: i % 50 === 0 ? 1 : 0.5,
                    selectable: false,
                    evented: false,
                    isGrid: true
                });
                canvas.add(line);
                canvas.sendToBack(line);
            }
        }

        function toggleGrid() {
            gridVisible = !gridVisible;
            drawGrid();
            canvas.renderAll();
        }

        function toggleSnap() {
            snapEnabled = !snapEnabled;
            const btn = document.getElementById('snapButton');
            if (snapEnabled) {
                btn.classList.add('bg-primary-100', 'dark:bg-primary-700');
                btn.classList.remove('bg-gray-100', 'dark:bg-gray-700');
            } else {
                btn.classList.remove('bg-primary-100', 'dark:bg-primary-700');
                btn.classList.add('bg-gray-100', 'dark:bg-gray-700');
            }
        }

        function addShape(type) {
            let shape;
            const center = canvas.getCenter();
            const defaultProps = {
                left: center.left,
                top: center.top,
                originX: 'center',
                originY: 'center',
                fill: '#3B82F6',
                stroke: '#1E40AF',
                strokeWidth: 2,
            };

            switch(type) {
                case 'rect':
                    shape = new fabric.Rect({
                        ...defaultProps,
                        width: 80,
                        height: 60,
                        rx: 5,
                        ry: 5,
                    });
                    break;
                case 'circle':
                    shape = new fabric.Circle({
                        ...defaultProps,
                        radius: 40,
                    });
                    break;
                case 'triangle':
                    shape = new fabric.Triangle({
                        ...defaultProps,
                        width: 70,
                        height: 60,
                    });
                    break;
                case 'ellipse':
                    shape = new fabric.Ellipse({
                        ...defaultProps,
                        rx: 50,
                        ry: 30,
                    });
                    break;
                case 'line':
                    shape = new fabric.Line([0, 0, 100, 0], {
                        left: center.left - 50,
                        top: center.top,
                        stroke: '#1E40AF',
                        strokeWidth: 3,
                    });
                    break;
                case 'polygon':
                    const points = [
                        { x: 0, y: -40 },
                        { x: 35, y: -15 },
                        { x: 35, y: 25 },
                        { x: -35, y: 25 },
                        { x: -35, y: -15 },
                    ];
                    shape = new fabric.Polygon(points, {
                        ...defaultProps,
                    });
                    break;
                case 'arrow':
                    const path = 'M 0 25 L 75 25 L 75 15 L 100 35 L 75 55 L 75 45 L 0 45 Z';
                    shape = new fabric.Path(path, {
                        ...defaultProps,
                        left: center.left - 50,
                        top: center.top - 20,
                    });
                    break;
                case 'text':
                    shape = new fabric.IText('Text', {
                        left: center.left,
                        top: center.top,
                        originX: 'center',
                        originY: 'center',
                        fontFamily: 'Arial',
                        fontSize: 24,
                        fill: '#000000',
                    });
                    break;
            }

            if (shape) {
                canvas.add(shape);
                canvas.setActiveObject(shape);
                canvas.renderAll();
            }
        }

        function setFillColor(color) {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                if (color === 'transparent') {
                    activeObject.set('fill', null);
                } else {
                    activeObject.set('fill', color);
                }
                canvas.renderAll();
                updatePreview();
            }
        }

        function setStrokeColor(color) {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                activeObject.set('stroke', color);
                canvas.renderAll();
                updatePreview();
            }
        }

        function setStrokeWidth(width) {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                activeObject.set('strokeWidth', parseFloat(width));
                canvas.renderAll();
                updatePreview();
            }
        }

        function deleteSelected() {
            const activeObjects = canvas.getActiveObjects();
            activeObjects.forEach(obj => {
                if (!obj.isGrid) canvas.remove(obj);
            });
            canvas.discardActiveObject();
            canvas.renderAll();
        }

        function duplicateSelected() {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                activeObject.clone(function(cloned) {
                    cloned.set({
                        left: activeObject.left + 20,
                        top: activeObject.top + 20,
                    });
                    canvas.add(cloned);
                    canvas.setActiveObject(cloned);
                    canvas.renderAll();
                });
            }
        }

        function bringToFront() {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                activeObject.bringToFront();
                canvas.renderAll();
            }
        }

        function sendToBack() {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                activeObject.sendToBack();
                // Keep grid at back
                drawGrid();
                canvas.renderAll();
            }
        }

        function groupSelected() {
            const activeObjects = canvas.getActiveObjects();
            if (activeObjects.length > 1) {
                const group = new fabric.Group(activeObjects, {
                    originX: 'center',
                    originY: 'center',
                });
                activeObjects.forEach(obj => canvas.remove(obj));
                canvas.add(group);
                canvas.setActiveObject(group);
                canvas.renderAll();
            }
        }

        function ungroupSelected() {
            const activeObject = canvas.getActiveObject();
            if (activeObject && activeObject.type === 'group') {
                const items = activeObject._objects;
                activeObject._restoreObjectsState();
                canvas.remove(activeObject);
                items.forEach(item => canvas.add(item));
                canvas.renderAll();
            }
        }

        function clearCanvas() {
            if (confirm('{{ __('railsky.infrastructure.symbol.confirm_clear') }}')) {
                canvas.getObjects().forEach(obj => {
                    if (!obj.isGrid) canvas.remove(obj);
                });
                canvas.renderAll();
                updatePreview();
            }
        }

        function importSVG(input) {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    fabric.loadSVGFromString(e.target.result, function(objects, options) {
                        const group = fabric.util.groupSVGElements(objects, options);
                        canvas.add(group);
                        canvas.centerObject(group);
                        canvas.setActiveObject(group);
                        canvas.renderAll();
                        updatePreview();
                    });
                };
                reader.readAsText(file);
            }
            input.value = '';
        }

        function exportSVG() {
            // Get only non-grid objects
            const objects = canvas.getObjects().filter(obj => !obj.isGrid);

            if (objects.length === 0) {
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"></svg>';
            }

            // Calculate bounding box
            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            objects.forEach(obj => {
                const bound = obj.getBoundingRect();
                minX = Math.min(minX, bound.left);
                minY = Math.min(minY, bound.top);
                maxX = Math.max(maxX, bound.left + bound.width);
                maxY = Math.max(maxY, bound.top + bound.height);
            });

            const width = maxX - minX;
            const height = maxY - minY;

            // Create a temporary canvas with just the objects
            const tempCanvas = new fabric.StaticCanvas(null, {
                width: width,
                height: height,
            });

            objects.forEach(obj => {
                obj.clone(function(cloned) {
                    cloned.set({
                        left: obj.left - minX,
                        top: obj.top - minY,
                    });
                    tempCanvas.add(cloned);
                });
            });

            tempCanvas.renderAll();

            // Export as SVG with normalized viewBox
            const svg = tempCanvas.toSVG({
                viewBox: {
                    x: 0,
                    y: 0,
                    width: 100,
                    height: 100 * (height / width)
                },
                width: 100,
                height: 100 * (height / width),
            });

            return svg;
        }

        function exportSVGToClipboard() {
            const svg = exportSVG();
            navigator.clipboard.writeText(svg).then(function() {
                // Show notification
                @this.dispatch('notify', { message: '{{ __('railsky.infrastructure.symbol.copied_to_clipboard') }}' });
            });
        }

        function updatePreview() {
            const svg = exportSVG();
            document.getElementById('symbol-preview').innerHTML = svg;
        }

        function updateSelectionInfo() {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                const type = activeObject.type.charAt(0).toUpperCase() + activeObject.type.slice(1);
                document.getElementById('selected-info').textContent = `${type} ausgewählt`;

                // Update properties panel
                const propsHtml = `
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Position X</label>
                        <input type="number" value="${Math.round(activeObject.left)}"
                               onchange="updateObjectProp('left', this.value)"
                               class="w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Position Y</label>
                        <input type="number" value="${Math.round(activeObject.top)}"
                               onchange="updateObjectProp('top', this.value)"
                               class="w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Rotation (°)</label>
                        <input type="number" value="${Math.round(activeObject.angle)}" min="0" max="360"
                               onchange="updateObjectProp('angle', this.value)"
                               class="w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Skalierung</label>
                        <input type="number" value="${activeObject.scaleX.toFixed(2)}" step="0.1" min="0.1"
                               onchange="updateObjectProp('scaleX', this.value); updateObjectProp('scaleY', this.value)"
                               class="w-full rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Deckkraft</label>
                        <input type="range" value="${activeObject.opacity * 100}" min="0" max="100"
                               onchange="updateObjectProp('opacity', this.value / 100)"
                               class="w-full">
                    </div>
                `;
                document.getElementById('object-properties').innerHTML = propsHtml;
            }
        }

        function updateObjectProp(prop, value) {
            const activeObject = canvas.getActiveObject();
            if (activeObject) {
                activeObject.set(prop, parseFloat(value));
                canvas.renderAll();
                updatePreview();
            }
        }

        function updateAnchorIndicator() {
            const indicator = document.getElementById('anchor-indicator');
            const container = document.querySelector('.relative.bg-gray-50');

            const x = (@this.anchorXPercent / 100) * 500;
            const y = (@this.anchorYPercent / 100) * 500;

            indicator.style.left = x + 'px';
            indicator.style.top = y + 'px';
            indicator.style.display = 'block';
        }

        function setAnchorPreset(x, y) {
            @this.set('anchorXPercent', x);
            @this.set('anchorYPercent', y);
            updateAnchorIndicator();
        }

        function toggleValuePosition(enabled) {
            const fields = document.getElementById('valuePositionFields');
            if (enabled) {
                fields.classList.remove('hidden');
                @this.set('valueXPercent', 50);
                @this.set('valueYPercent', 50);
            } else {
                fields.classList.add('hidden');
                @this.set('valueXPercent', null);
                @this.set('valueYPercent', null);
            }
        }

        function saveSymbol() {
            const svg = exportSVG();
            const objects = canvas.getObjects().filter(obj => !obj.isGrid);

            if (objects.length === 0) {
                alert('{{ __('railsky.infrastructure.symbol.canvas_empty') }}');
                return;
            }

            // Calculate dimensions for metadata
            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            objects.forEach(obj => {
                const bound = obj.getBoundingRect();
                minX = Math.min(minX, bound.left);
                minY = Math.min(minY, bound.top);
                maxX = Math.max(maxX, bound.left + bound.width);
                maxY = Math.max(maxY, bound.top + bound.height);
            });

            const width = maxX - minX;
            const height = maxY - minY;

            @this.dispatch('save-symbol', {
                svgContent: svg,
                metadata: {
                    viewboxWidth: 100,
                    viewboxHeight: Math.round(100 * (height / width))
                }
            });
        }
    </script>
    @endpush

    <style>
        #symbol-canvas {
            border: 1px solid #e5e7eb;
        }

        .dark #symbol-canvas {
            border-color: #374151;
        }

        #symbol-preview svg {
            max-width: 80px;
            max-height: 80px;
        }
    </style>
</x-filament-panels::page>
