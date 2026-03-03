<x-filament-panels::page>
    <div
        x-data="{
            svgContent: @js($svgContent ?? ''),
            canvas: null,
            currentColor: '#000000',
            currentFill: '#ffffff',
            strokeWidth: 2,
            strokeType: 'solid',
            isDrawing: false,
            anchorPoint: 'center',

            init() {
                this.$nextTick(() => {
                    this.initCanvas();
                });
            },

            getStrokeDashArray() {
                const patterns = { dashed: [8,4], dotted: [2,3], dashdot: [8,3,2,3] };
                return patterns[this.strokeType] || null;
            },

            initCanvas() {
                const el = this.$refs.editorCanvas;
                if (!el) return;

                this.canvas = new fabric.Canvas(el, {
                    width: {{ $canvasWidth }},
                    height: {{ $canvasHeight }},
                    backgroundColor: '#ffffff',
                    selection: true
                });

                this.drawAnchorIndicator();

                if (this.svgContent) {
                    fabric.loadSVGFromString(this.svgContent, (objects, options) => {
                        if (objects && objects.length) {
                            const obj = fabric.util.groupSVGElements(objects, options);
                            obj.scaleToWidth(Math.min({{ $canvasWidth - 40 }}, obj.width || 100));
                            this.canvas.add(obj);
                            this.canvas.centerObject(obj);
                            this.canvas.renderAll();
                        }
                    });
                }
            },

            drawAnchorIndicator() {
                if (!this.canvas) return;
                const old = this.canvas.getObjects().find(o => o.isAnchor);
                if (old) this.canvas.remove(old);

                const w = {{ $canvasWidth }};
                const h = {{ $canvasHeight }};
                const positions = {
                    'top-left': [15, 15], 'top-center': [w/2, 15], 'top-right': [w-15, 15],
                    'center-left': [15, h/2], 'center': [w/2, h/2], 'center-right': [w-15, h/2],
                    'bottom-left': [15, h-15], 'bottom-center': [w/2, h-15], 'bottom-right': [w-15, h-15]
                };
                const pos = positions[this.anchorPoint] || positions['center'];

                const indicator = new fabric.Circle({
                    left: pos[0] - 8, top: pos[1] - 8, radius: 8,
                    fill: 'rgba(59, 130, 246, 0.3)', stroke: '#3b82f6', strokeWidth: 2,
                    selectable: false, evented: false, isAnchor: true
                });
                this.canvas.add(indicator);
                this.canvas.sendToBack(indicator);
            },

            setAnchorPoint(point) {
                this.anchorPoint = point;
                this.drawAnchorIndicator();
            },

            addShape(type) {
                if (!this.canvas) return;
                const cx = {{ $canvasWidth }}/2;
                const cy = {{ $canvasHeight }}/2;
                const dash = this.getStrokeDashArray();
                const props = { fill: this.currentFill, stroke: this.currentColor, strokeWidth: this.strokeWidth, strokeDashArray: dash };
                let shape;

                if (type === 'rect') shape = new fabric.Rect({ left: cx-30, top: cy-20, ...props, width: 60, height: 40 });
                else if (type === 'circle') shape = new fabric.Circle({ left: cx-25, top: cy-25, ...props, radius: 25 });
                else if (type === 'triangle') shape = new fabric.Triangle({ left: cx-25, top: cy-25, ...props, width: 50, height: 50 });
                else if (type === 'line') shape = new fabric.Line([cx-50, cy, cx+50, cy], { stroke: this.currentColor, strokeWidth: this.strokeWidth, strokeDashArray: dash });
                else if (type === 'text') shape = new fabric.IText('Text', { left: cx-25, top: cy-12, fill: this.currentColor, fontSize: 20, fontFamily: 'Arial' });

                if (shape) {
                    this.canvas.add(shape);
                    this.canvas.setActiveObject(shape);
                    this.canvas.renderAll();
                }
            },

            addPlaceholder(code) {
                if (!this.canvas) return;
                const text = new fabric.IText('{{' + code + '}}', {
                    left: {{ $canvasWidth }}/2 - 40,
                    top: {{ $canvasHeight }}/2 - 10,
                    fill: '#2563eb', fontSize: 16, fontFamily: 'monospace', fontWeight: 'bold'
                });
                this.canvas.add(text);
                this.canvas.setActiveObject(text);
                this.canvas.renderAll();
            },

            addTemplate(tpl) {
                if (!this.canvas) return;
                const cx = {{ $canvasWidth }}/2;
                const cy = {{ $canvasHeight }}/2;
                const templates = {
                    'hp0': () => [
                        new fabric.Rect({left:cx-3,top:cy-35,fill:'#333',width:6,height:70}),
                        new fabric.Circle({left:cx-12,top:cy-32,fill:'#e00',radius:12})
                    ],
                    'hp1': () => [
                        new fabric.Rect({left:cx-3,top:cy-35,fill:'#333',width:6,height:70}),
                        new fabric.Circle({left:cx-12,top:cy+5,fill:'#0a0',radius:12})
                    ],
                    'hp2': () => [
                        new fabric.Rect({left:cx-3,top:cy-40,fill:'#333',width:6,height:80}),
                        new fabric.Circle({left:cx-12,top:cy-38,fill:'#e00',radius:12}),
                        new fabric.Circle({left:cx-12,top:cy-5,fill:'#0a0',radius:12})
                    ],
                    'vr': () => [
                        new fabric.Rect({left:cx-3,top:cy-25,fill:'#333',width:6,height:50}),
                        new fabric.Circle({left:cx-16,top:cy-25,fill:'#fc0',radius:9}),
                        new fabric.Circle({left:cx+7,top:cy-25,fill:'#fc0',radius:9})
                    ],
                    'lf7': () => [
                        new fabric.Rect({left:cx-3,top:cy+5,fill:'#333',width:6,height:40}),
                        new fabric.Triangle({left:cx-20,top:cy-30,fill:'#fff',stroke:'#000',strokeWidth:2,width:40,height:35})
                    ],
                    'weiche': () => [
                        new fabric.Line([cx-35,cy,cx+35,cy],{stroke:'#333',strokeWidth:4}),
                        new fabric.Line([cx,cy,cx+25,cy-20],{stroke:'#333',strokeWidth:4}),
                        new fabric.Circle({left:cx-6,top:cy-6,fill:'#fff',stroke:'#333',strokeWidth:2,radius:6})
                    ],
                    'bue': () => [
                        new fabric.Line([cx-20,cy-20,cx+20,cy+20],{stroke:'#333',strokeWidth:3}),
                        new fabric.Line([cx+20,cy-20,cx-20,cy+20],{stroke:'#333',strokeWidth:3}),
                        new fabric.Circle({left:cx-18,top:cy-18,fill:'#fff',stroke:'#c00',strokeWidth:3,radius:18})
                    ],
                    'bahnsteig': () => [
                        new fabric.Rect({left:cx-50,top:cy-8,fill:'#888',stroke:'#555',strokeWidth:1,width:100,height:16})
                    ],
                    'tunnel': () => [
                        new fabric.Rect({left:cx-25,top:cy-20,fill:'#444',width:50,height:40,rx:25}),
                        new fabric.Rect({left:cx-18,top:cy-12,fill:'#000',width:36,height:32})
                    ],
                    'bruecke': () => [
                        new fabric.Line([cx-40,cy,cx+40,cy],{stroke:'#333',strokeWidth:4}),
                        new fabric.Line([cx-30,cy+18,cx-30,cy],{stroke:'#333',strokeWidth:3}),
                        new fabric.Line([cx+30,cy+18,cx+30,cy],{stroke:'#333',strokeWidth:3})
                    ]
                };
                const items = templates[tpl]?.() || [];
                items.forEach(o => this.canvas.add(o));
                this.canvas.renderAll();
            },

            rotate(deg) {
                const obj = this.canvas?.getActiveObject();
                if (obj) {
                    obj.rotate((obj.angle || 0) + deg);
                    this.canvas.renderAll();
                }
            },

            flip(dir) {
                const obj = this.canvas?.getActiveObject();
                if (obj) {
                    obj.set(dir === 'h' ? 'flipX' : 'flipY', !obj.get(dir === 'h' ? 'flipX' : 'flipY'));
                    this.canvas.renderAll();
                }
            },

            layer(action) {
                const obj = this.canvas?.getActiveObject();
                if (!obj) return;
                if (action === 'up') this.canvas.bringForward(obj);
                else if (action === 'down') this.canvas.sendBackwards(obj);
                else if (action === 'top') this.canvas.bringToFront(obj);
                else if (action === 'bottom') this.canvas.sendToBack(obj);
                this.canvas.renderAll();
            },

            duplicate() {
                const obj = this.canvas?.getActiveObject();
                if (obj) {
                    obj.clone((cloned) => {
                        cloned.set({ left: cloned.left + 20, top: cloned.top + 20 });
                        this.canvas.add(cloned);
                        this.canvas.setActiveObject(cloned);
                    });
                }
            },

            toggleDraw() {
                if (!this.canvas) return;
                this.isDrawing = !this.isDrawing;
                this.canvas.isDrawingMode = this.isDrawing;
                if (this.isDrawing) {
                    this.canvas.freeDrawingBrush.color = this.currentColor;
                    this.canvas.freeDrawingBrush.width = this.strokeWidth;
                }
            },

            deleteSelected() {
                const objs = this.canvas?.getActiveObjects();
                if (objs) {
                    objs.forEach(o => this.canvas.remove(o));
                    this.canvas.discardActiveObject();
                    this.canvas.renderAll();
                }
            },

            clearAll() {
                if (this.canvas) {
                    this.canvas.clear();
                    this.canvas.backgroundColor = '#ffffff';
                    this.drawAnchorIndicator();
                }
            },

            updateSvgAndSave() {
                if (!this.canvas) return;

                // Remove anchor indicator before export
                const anchor = this.canvas.getObjects().find(o => o.isAnchor);
                if (anchor) this.canvas.remove(anchor);

                const svg = this.canvas.toSVG({
                    viewBox: { x: 0, y: 0, width: {{ $canvasWidth }}, height: {{ $canvasHeight }} },
                    width: '100%', height: '100%'
                });
                this.svgContent = svg.replace(/<!--.*?-->/g, '').trim();

                // Update Livewire property and save
                $wire.set('svgContent', this.svgContent);
                $wire.save();
            }
        }"
        class="space-y-6"
    >
        {{-- Toolbar --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4 space-y-4">
            {{-- Shapes --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-20">Formen:</span>
                <button type="button" @click="addShape('rect')" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 text-lg" title="Rechteck">▢</button>
                <button type="button" @click="addShape('circle')" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 text-lg" title="Kreis">○</button>
                <button type="button" @click="addShape('triangle')" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 text-lg" title="Dreieck">△</button>
                <button type="button" @click="addShape('line')" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 text-lg" title="Linie">╱</button>
                <button type="button" @click="addShape('text')" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 text-lg font-bold" title="Text">T</button>
                <div class="w-px h-8 bg-gray-300 dark:bg-gray-600 mx-2"></div>
                <button type="button" @click="toggleDraw()" :class="isDrawing ? 'bg-blue-500 text-white' : 'bg-gray-100 dark:bg-gray-700'" class="px-3 py-2 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 text-lg" title="Freihand zeichnen">✎</button>
            </div>

            {{-- Colors & Stroke --}}
            <div class="flex flex-wrap items-center gap-4">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-20">Farben:</span>
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-500">Linie:</label>
                    <input type="color" x-model="currentColor" class="w-8 h-8 rounded cursor-pointer border-0">
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-500">Füllung:</label>
                    <input type="color" x-model="currentFill" class="w-8 h-8 rounded cursor-pointer border-0">
                </div>
                <div class="w-px h-8 bg-gray-300 dark:bg-gray-600 mx-2"></div>
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-500">Stärke:</label>
                    <input type="range" x-model="strokeWidth" min="1" max="15" class="w-24">
                    <span class="text-xs text-gray-500 w-6" x-text="strokeWidth + 'px'"></span>
                </div>
                <select x-model="strokeType" class="text-sm py-1 px-2 rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <option value="solid">━━ Durchgehend</option>
                    <option value="dashed">┅┅ Gestrichelt</option>
                    <option value="dotted">·· Gepunktet</option>
                    <option value="dashdot">┅· Strich-Punkt</option>
                </select>
            </div>

            {{-- Transform --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-20">Bearbeiten:</span>
                <button type="button" @click="rotate(-45)" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↺ -45°</button>
                <button type="button" @click="rotate(45)" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↻ +45°</button>
                <button type="button" @click="rotate(90)" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↻ +90°</button>
                <div class="w-px h-6 bg-gray-300 dark:bg-gray-600 mx-1"></div>
                <button type="button" @click="flip('h')" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↔ Spiegeln H</button>
                <button type="button" @click="flip('v')" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↕ Spiegeln V</button>
                <div class="w-px h-6 bg-gray-300 dark:bg-gray-600 mx-1"></div>
                <button type="button" @click="layer('up')" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↑ Vor</button>
                <button type="button" @click="layer('down')" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">↓ Zurück</button>
                <div class="w-px h-6 bg-gray-300 dark:bg-gray-600 mx-1"></div>
                <button type="button" @click="duplicate()" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200">⧉ Kopieren</button>
                <button type="button" @click="deleteSelected()" class="px-2 py-1 text-sm bg-red-100 dark:bg-red-900/30 text-red-600 rounded hover:bg-red-200">🗑 Löschen</button>
                <button type="button" @click="clearAll()" class="px-2 py-1 text-sm bg-red-100 dark:bg-red-900/30 text-red-600 rounded hover:bg-red-200">✕ Alles löschen</button>
            </div>

            {{-- Anchor Point --}}
            <div class="flex flex-wrap items-center gap-4">
                <span class="text-sm font-medium text-amber-700 dark:text-amber-300 w-20">Ankerpunkt:</span>
                <div class="grid grid-cols-3 gap-1 bg-amber-50 dark:bg-amber-900/20 rounded-lg p-1 border border-amber-200 dark:border-amber-700">
                    @foreach(['top-left' => '↖', 'top-center' => '↑', 'top-right' => '↗', 'center-left' => '←', 'center' => '●', 'center-right' => '→', 'bottom-left' => '↙', 'bottom-center' => '↓', 'bottom-right' => '↘'] as $pos => $icon)
                    <button type="button" @click="setAnchorPoint('{{ $pos }}')" :class="anchorPoint === '{{ $pos }}' ? 'bg-amber-300 dark:bg-amber-600' : 'bg-white dark:bg-gray-700 hover:bg-amber-100'" class="w-8 h-8 rounded flex items-center justify-center text-sm">{{ $icon }}</button>
                    @endforeach
                </div>
                <span class="text-xs text-amber-600 dark:text-amber-400">Der blaue Kreis zeigt den Ankerpunkt im Canvas</span>
            </div>

            {{-- Placeholders --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-blue-700 dark:text-blue-300 w-20">Platzhalter:</span>
                <button type="button" @click="addPlaceholder('name')" class="px-2 py-1 text-sm bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded hover:bg-blue-200">Name</button>
                <button type="button" @click="addPlaceholder('code')" class="px-2 py-1 text-sm bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded hover:bg-blue-200">Code</button>
                <button type="button" @click="addPlaceholder('km')" class="px-2 py-1 text-sm bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded hover:bg-blue-200">Kilometer</button>
                <button type="button" @click="addPlaceholder('value')" class="px-2 py-1 text-sm bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded hover:bg-blue-200">Wert</button>
            </div>

            {{-- Templates --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-20">Vorlagen:</span>
                @foreach(['hp0' => 'Hp0 (Halt)', 'hp1' => 'Hp1 (Fahrt)', 'hp2' => 'Hp2 (Langsamfahrt)', 'vr' => 'Vorsignal', 'lf7' => 'Lf7', 'weiche' => 'Weiche', 'bue' => 'BÜ', 'bahnsteig' => 'Bahnsteig', 'tunnel' => 'Tunnel', 'bruecke' => 'Brücke'] as $tpl => $name)
                <button type="button" @click="addTemplate('{{ $tpl }}')" class="px-2 py-1 text-sm bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">{{ $name }}</button>
                @endforeach
            </div>
        </div>

        {{-- Canvas --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex justify-center">
                <div class="border-2 border-gray-300 dark:border-gray-600 rounded-lg bg-white shadow-inner">
                    <canvas x-ref="editorCanvas" style="display: block;"></canvas>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex justify-end gap-4">
            <button type="button" wire:click="cancel" class="px-6 py-2 text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600">
                Abbrechen
            </button>
            <button type="button" @click="updateSvgAndSave()" class="px-6 py-2 text-white bg-primary-600 rounded-lg hover:bg-primary-700">
                Speichern & Zurück
            </button>
        </div>
    </div>
</x-filament-panels::page>
