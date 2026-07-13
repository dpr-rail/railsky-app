<div
    x-data="{
        canvas: null,
        currentTool: 'select',
        currentColor: '#000000',
        currentFill: '#ffffff',
        strokeWidth: 2,

        init() {
            this.$nextTick(() => {
                this.canvas = new fabric.Canvas(this.$refs.canvas, {
                    width: 400,
                    height: 300,
                    backgroundColor: '#ffffff'
                });

                this.canvas.on('object:modified', () => this.updateSvg());
                this.canvas.on('object:added', () => this.updateSvg());
                this.canvas.on('object:removed', () => this.updateSvg());

                // Load existing SVG if present
                const existingSvg = this.$wire.get(this.$refs.targetField.dataset.field);
                if (existingSvg) {
                    fabric.loadSVGFromString(existingSvg, (objects, options) => {
                        const obj = fabric.util.groupSVGElements(objects, options);
                        obj.scaleToWidth(Math.min(380, obj.width));
                        this.canvas.add(obj);
                        this.canvas.centerObject(obj);
                        this.canvas.renderAll();
                    });
                }
            });
        },

        addRect() {
            const rect = new fabric.Rect({
                left: 100,
                top: 100,
                fill: this.currentFill,
                stroke: this.currentColor,
                strokeWidth: this.strokeWidth,
                width: 60,
                height: 40,
                rx: 0,
                ry: 0
            });
            this.canvas.add(rect);
            this.canvas.setActiveObject(rect);
        },

        addCircle() {
            const circle = new fabric.Circle({
                left: 100,
                top: 100,
                fill: this.currentFill,
                stroke: this.currentColor,
                strokeWidth: this.strokeWidth,
                radius: 25
            });
            this.canvas.add(circle);
            this.canvas.setActiveObject(circle);
        },

        addTriangle() {
            const triangle = new fabric.Triangle({
                left: 100,
                top: 100,
                fill: this.currentFill,
                stroke: this.currentColor,
                strokeWidth: this.strokeWidth,
                width: 50,
                height: 50
            });
            this.canvas.add(triangle);
            this.canvas.setActiveObject(triangle);
        },

        addLine() {
            const line = new fabric.Line([50, 100, 200, 100], {
                stroke: this.currentColor,
                strokeWidth: this.strokeWidth
            });
            this.canvas.add(line);
            this.canvas.setActiveObject(line);
        },

        addText() {
            const text = new fabric.IText('Text', {
                left: 100,
                top: 100,
                fill: this.currentColor,
                fontSize: 20,
                fontFamily: 'Arial'
            });
            this.canvas.add(text);
            this.canvas.setActiveObject(text);
        },

        addPath() {
            this.canvas.isDrawingMode = true;
            this.canvas.freeDrawingBrush.color = this.currentColor;
            this.canvas.freeDrawingBrush.width = this.strokeWidth;
            this.currentTool = 'draw';
        },

        stopDrawing() {
            this.canvas.isDrawingMode = false;
            this.currentTool = 'select';
        },

        deleteSelected() {
            const active = this.canvas.getActiveObjects();
            if (active.length) {
                active.forEach(obj => this.canvas.remove(obj));
                this.canvas.discardActiveObject();
                this.canvas.renderAll();
            }
        },

        clearCanvas() {
            this.canvas.clear();
            this.canvas.backgroundColor = '#ffffff';
            this.canvas.renderAll();
            this.updateSvg();
        },

        bringForward() {
            const obj = this.canvas.getActiveObject();
            if (obj) this.canvas.bringForward(obj);
        },

        sendBackward() {
            const obj = this.canvas.getActiveObject();
            if (obj) this.canvas.sendBackwards(obj);
        },

        duplicateSelected() {
            const active = this.canvas.getActiveObject();
            if (active) {
                active.clone((cloned) => {
                    cloned.set({ left: cloned.left + 20, top: cloned.top + 20 });
                    this.canvas.add(cloned);
                    this.canvas.setActiveObject(cloned);
                });
            }
        },

        updateSelectedColor() {
            const active = this.canvas.getActiveObject();
            if (active) {
                active.set('stroke', this.currentColor);
                if (active.type !== 'line') {
                    active.set('fill', this.currentFill);
                }
                this.canvas.renderAll();
                this.updateSvg();
            }
        },

        updateSvg() {
            const svg = this.canvas.toSVG({
                viewBox: { x: 0, y: 0, width: 400, height: 300 },
                width: '100%',
                height: '100%'
            });
            // Clean up the SVG
            const cleanSvg = svg.replace(/<!--.*?-->/g, '').trim();
            this.$wire.set(this.$refs.targetField.dataset.field, cleanSvg);
        },

        saveSvg() {
            this.updateSvg();
            this.$dispatch('close-modal', { id: 'svg-editor-modal' });
        }
    }"
    class="p-4"
>
    <!-- Hidden field reference -->
    <div x-ref="targetField" data-field="{{ $field }}" class="hidden"></div>

    <!-- Toolbar -->
    <div class="flex flex-wrap gap-2 mb-4 p-2 bg-gray-100 dark:bg-gray-800 rounded-lg">
        <!-- Shape Tools -->
        <div class="flex gap-1 border-r border-gray-300 dark:border-gray-600 pr-2">
            <button type="button" @click="addRect()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.tool_rectangle') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="addCircle()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.tool_circle') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="addTriangle()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.tool_triangle') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M12 3L22 21H2L12 3Z" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="addLine()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.tool_line') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <line x1="3" y1="21" x2="21" y2="3" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="addText()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.tool_text') }}">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M5 5h14v2H5V5zm3 4h8v2H8V9zm-3 4h14v2H5v-2zm3 4h8v2H8v-2z"/>
                </svg>
            </button>
        </div>

        <!-- Drawing Tool -->
        <div class="flex gap-1 border-r border-gray-300 dark:border-gray-600 pr-2">
            <button type="button" @click="addPath()" :class="currentTool === 'draw' ? 'bg-primary-500 text-white' : ''" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.tool_freehand') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="stopDrawing()" x-show="currentTool === 'draw'" class="p-2 bg-green-500 text-white rounded" title="{{ __('railsky.components.svg_editor.tool_stop_drawing') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M5 13l4 4L19 7" stroke-width="2"/>
                </svg>
            </button>
        </div>

        <!-- Colors -->
        <div class="flex gap-2 items-center border-r border-gray-300 dark:border-gray-600 pr-2">
            <label class="text-xs text-gray-600 dark:text-gray-400">{{ __('railsky.components.svg_editor.line_color_label') }}</label>
            <input type="color" x-model="currentColor" @change="updateSelectedColor()" class="w-8 h-8 rounded cursor-pointer">
            <label class="text-xs text-gray-600 dark:text-gray-400">{{ __('railsky.components.svg_editor.fill_color_label') }}</label>
            <input type="color" x-model="currentFill" @change="updateSelectedColor()" class="w-8 h-8 rounded cursor-pointer">
        </div>

        <!-- Stroke Width -->
        <div class="flex gap-2 items-center border-r border-gray-300 dark:border-gray-600 pr-2">
            <label class="text-xs text-gray-600 dark:text-gray-400">{{ __('railsky.components.svg_editor.stroke_width_label') }}</label>
            <input type="range" x-model="strokeWidth" min="1" max="10" class="w-16">
            <span class="text-xs" x-text="strokeWidth + 'px'"></span>
        </div>

        <!-- Actions -->
        <div class="flex gap-1">
            <button type="button" @click="duplicateSelected()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.duplicate') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="bringForward()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.bring_forward') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M5 15l7-7 7 7" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="sendBackward()" class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded" title="{{ __('railsky.components.svg_editor.send_backward') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M19 9l-7 7-7-7" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="deleteSelected()" class="p-2 hover:bg-red-100 dark:hover:bg-red-900 text-red-600 rounded" title="{{ __('railsky.actions.delete') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2"/>
                </svg>
            </button>
            <button type="button" @click="clearCanvas()" class="p-2 hover:bg-red-100 dark:hover:bg-red-900 text-red-600 rounded" title="{{ __('railsky.components.svg_editor.clear_canvas') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M6 18L18 6M6 6l12 12" stroke-width="2"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Canvas Container -->
    <div class="border-2 border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden bg-white">
        <canvas x-ref="canvas"></canvas>
    </div>

    <!-- Railway Symbol Templates -->
    <div class="mt-4">
        <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('railsky.components.svg_editor.railway_templates_heading') }}</div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="
                addCircle();
                canvas.getActiveObject().set({ fill: '#ff0000', radius: 15 });
                canvas.renderAll();
            " class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                {{ __('railsky.components.svg_editor.signal_red') }}
            </button>
            <button type="button" @click="
                addCircle();
                canvas.getActiveObject().set({ fill: '#00ff00', radius: 15 });
                canvas.renderAll();
            " class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                {{ __('railsky.components.svg_editor.signal_green') }}
            </button>
            <button type="button" @click="
                addCircle();
                canvas.getActiveObject().set({ fill: '#ffff00', radius: 15 });
                canvas.renderAll();
            " class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                {{ __('railsky.components.svg_editor.signal_yellow') }}
            </button>
            <button type="button" @click="
                addTriangle();
                canvas.getActiveObject().set({ fill: '#ffffff', stroke: '#000000', strokeWidth: 2, width: 40, height: 35 });
                canvas.renderAll();
            " class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                {{ __('railsky.components.svg_editor.speed_board') }}
            </button>
            <button type="button" @click="
                addRect();
                canvas.getActiveObject().set({ fill: '#333333', width: 8, height: 80 });
                canvas.renderAll();
            " class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                {{ __('railsky.components.svg_editor.signal_mast') }}
            </button>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-2 mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
        <button type="button" @click="$dispatch('close-modal', { id: 'svg-editor-modal' })" class="px-4 py-2 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded">
            {{ __('railsky.actions.cancel') }}
        </button>
        <button type="button" @click="saveSvg()" class="px-4 py-2 bg-primary-600 text-white rounded hover:bg-primary-700">
            {{ __('railsky.components.svg_editor.apply_svg') }}
        </button>
    </div>
</div>
