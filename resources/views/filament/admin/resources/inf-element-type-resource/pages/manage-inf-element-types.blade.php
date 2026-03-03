<x-filament-panels::page>
    <div
        x-data="elementTypeManager(@js([
            'selectedTypeId' => $this->selectedTypeId,
            'isCreating' => $this->isCreating,
            'treeData' => $this->treeData
        ]))"
        x-init="init()"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6"
    >
        {{-- Tree Panel (Left) --}}
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                {{-- Tree Header --}}
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('railsky.infrastructure.element_types.hierarchy') }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="expandAll()"
                                class="p-1.5 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                                title="{{ __('railsky.infrastructure.element_types.expand_all') }}"
                            >
                                <x-heroicon-o-arrows-pointing-out class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="collapseAll()"
                                class="p-1.5 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                                title="{{ __('railsky.infrastructure.element_types.collapse_all') }}"
                            >
                                <x-heroicon-o-arrows-pointing-in class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                wire:click="startCreate"
                                class="p-1.5 text-primary-600 hover:text-primary-700 dark:text-primary-400"
                                title="{{ __('railsky.infrastructure.element_types.create_root_type') }}"
                            >
                                <x-heroicon-o-plus-circle class="w-5 h-5" />
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Tree Content --}}
                <div class="p-2 max-h-[calc(100vh-250px)] overflow-y-auto">
                    @if(empty($this->treeData))
                        <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                            <x-heroicon-o-folder-open class="w-12 h-12 mx-auto mb-2 opacity-50" />
                            <p>{{ __('railsky.infrastructure.element_types.no_types') }}</p>
                            <button
                                type="button"
                                wire:click="startCreate"
                                class="mt-2 text-primary-600 hover:underline"
                            >
                                {{ __('railsky.infrastructure.element_types.create_first_type') }}
                            </button>
                        </div>
                    @else
                        <div class="space-y-0.5" id="tree-root"></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Form Panel (Right) --}}
        <div class="lg:col-span-2">
            @if(!$this->selectedTypeId && !$this->isCreating)
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-8">
                    <div class="text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-cursor-arrow-rays class="w-16 h-16 mx-auto mb-4 opacity-30" />
                        <h3 class="text-lg font-medium mb-2">{{ __('railsky.infrastructure.element_types.select_type') }}</h3>
                        <p class="text-sm">{{ __('railsky.infrastructure.element_types.select_type_description') }}</p>
                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                    {{-- Form Header --}}
                    <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                                @if($this->isCreating)
                                    {{ __('railsky.infrastructure.element_types.create_new') }}
                                @else
                                    {{ __('railsky.infrastructure.element_types.edit_type') }}
                                @endif
                            </h3>
                            <div class="flex items-center gap-2">
                                @if($this->selectedTypeId)
                                    <a
                                        href="{{ route('filament.admin.resources.inf-element-types.view', $this->selectedTypeId) }}"
                                        class="text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 flex items-center gap-1"
                                    >
                                        <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4" />
                                        {{ __('railsky.actions.view') }}
                                    </a>
                                @endif
                                <button
                                    type="button"
                                    wire:click="cancelEdit"
                                    class="p-1.5 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                                >
                                    <x-heroicon-o-x-mark class="w-5 h-5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Form Content --}}
                    <div class="p-4 max-h-[calc(100vh-300px)] overflow-y-auto">
                        <form wire:submit="save">
                            {{ $this->form }}

                            {{-- Form Actions --}}
                            <div class="mt-6 flex items-center justify-between border-t border-gray-200 dark:border-gray-700 pt-4">
                                <div>
                                    @if($this->selectedTypeId)
                                        <button
                                            type="button"
                                            wire:click="deleteType"
                                            wire:confirm="{{ __('railsky.infrastructure.element_types.confirm_delete') }}"
                                            class="px-4 py-2 text-sm font-medium text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 flex items-center gap-2"
                                        >
                                            <x-heroicon-o-trash class="w-4 h-4" />
                                            {{ __('railsky.actions.delete') }}
                                        </button>
                                    @endif
                                </div>
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        wire:click="cancelEdit"
                                        class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg"
                                    >
                                        {{ __('railsky.actions.cancel') }}
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg"
                                    >
                                        @if($this->isCreating)
                                            {{ __('railsky.actions.create') }}
                                        @else
                                            {{ __('railsky.actions.save') }}
                                        @endif
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                window.elementTypeManager = function(config) {
                    return {
                        selectedTypeId: config.selectedTypeId,
                        isCreating: config.isCreating,
                        treeData: config.treeData,
                        expandedNodes: {},

                        init() {
                            this.treeData.forEach(node => {
                                this.expandedNodes[node.id] = true;
                            });
                            this.renderTreeToDOM();

                            this.$watch('selectedTypeId', () => this.renderTreeToDOM());
                        },

                        toggleNode(id) {
                            this.expandedNodes[id] = !this.expandedNodes[id];
                            this.renderTreeToDOM();
                        },

                        selectType(id) {
                            this.$wire.selectType(id);
                        },

                        startCreateChild(parentId) {
                            this.$wire.startCreate(parentId);
                        },

                        expandAll() {
                            const expandRecursive = (nodes) => {
                                nodes.forEach(node => {
                                    this.expandedNodes[node.id] = true;
                                    if (node.children && node.children.length > 0) {
                                        expandRecursive(node.children);
                                    }
                                });
                            };
                            expandRecursive(this.treeData);
                            this.renderTreeToDOM();
                        },

                        collapseAll() {
                            this.expandedNodes = {};
                            this.renderTreeToDOM();
                        },

                        escapeHtml(text) {
                            const div = document.createElement('div');
                            div.textContent = text;
                            return div.innerHTML;
                        },

                        renderTreeToDOM() {
                            const container = document.getElementById('tree-root');
                            if (container) {
                                container.innerHTML = this.renderTree(this.treeData);
                                this.attachEventListeners(container);
                            }
                        },

                        attachEventListeners(container) {
                            const self = this;

                            container.querySelectorAll('[data-select-type]').forEach(el => {
                                el.addEventListener('click', function(e) {
                                    if (!e.target.closest('[data-toggle-node]') && !e.target.closest('[data-add-child]')) {
                                        self.selectType(parseInt(this.dataset.selectType));
                                    }
                                });
                            });

                            container.querySelectorAll('[data-toggle-node]').forEach(el => {
                                el.addEventListener('click', function(e) {
                                    e.stopPropagation();
                                    self.toggleNode(parseInt(this.dataset.toggleNode));
                                });
                            });

                            container.querySelectorAll('[data-add-child]').forEach(el => {
                                el.addEventListener('click', function(e) {
                                    e.stopPropagation();
                                    self.startCreateChild(parseInt(this.dataset.addChild));
                                });
                            });
                        },

                        renderTree(nodes) {
                            if (!nodes || nodes.length === 0) return '';

                            let html = '';
                            nodes.forEach(node => {
                                const isSelected = this.selectedTypeId === node.id;
                                const isExpanded = this.expandedNodes[node.id] ?? false;
                                const hasChildren = node.children && node.children.length > 0;

                                html += '<div class="tree-node">';

                                const selectedClass = isSelected
                                    ? 'bg-primary-50 dark:bg-primary-900/20 border-primary-500'
                                    : 'hover:bg-gray-50 dark:hover:bg-gray-700/50 border-transparent';
                                const inactiveClass = !node.is_active ? 'opacity-50' : '';

                                html += '<div data-select-type="' + node.id + '" class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-pointer border transition-colors group ' + selectedClass + ' ' + inactiveClass + '">';

                                if (hasChildren) {
                                    html += '<button type="button" data-toggle-node="' + node.id + '" class="p-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-transform ' + (isExpanded ? 'rotate-90' : '') + '">';
                                    html += '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path></svg>';
                                    html += '</button>';
                                } else {
                                    html += '<span class="w-5"></span>';
                                }

                                html += '<span class="w-3 h-3 rounded-full flex-shrink-0 border border-white dark:border-gray-700 shadow-sm" style="background-color: ' + (node.color || '#6b7280') + '"></span>';
                                html += '<span class="flex-1 text-sm text-gray-900 dark:text-white truncate">' + this.escapeHtml(node.name) + '</span>';

                                html += '<div class="flex items-center gap-1">';
                                if (node.is_system_type) {
                                    html += '<span class="px-1.5 py-0.5 text-[10px] font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 rounded">';
                                    html += '<svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"></path></svg>';
                                    html += '</span>';
                                }
                                if (node.attributes_count > 0) {
                                    html += '<span class="px-1.5 py-0.5 text-[10px] font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400 rounded">' + node.attributes_count + '</span>';
                                }
                                html += '</div>';

                                html += '<button type="button" data-add-child="' + node.id + '" class="p-1 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 opacity-0 group-hover:opacity-100 transition-opacity" title="Add child">';
                                html += '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>';
                                html += '</button>';

                                html += '</div>';

                                if (hasChildren && isExpanded) {
                                    html += '<div class="ml-5 mt-0.5 border-l border-gray-200 dark:border-gray-700 pl-2 space-y-0.5">';
                                    html += this.renderTree(node.children);
                                    html += '</div>';
                                }

                                html += '</div>';
                            });

                            return html;
                        }
                    };
                };
            });
        </script>
    </div>
</x-filament-panels::page>
