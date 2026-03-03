<x-filament-panels::page>
    <div class="space-y-4">
        <!-- Controls -->
        <div class="flex gap-4 items-center justify-between bg-white dark:bg-gray-800 p-4 rounded-lg shadow">
            <div class="flex gap-2">
                <button id="zoom-in" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                    {{ __('railsky.hierarchy.zoom_in') }}
                </button>
                <button id="zoom-out" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                    {{ __('railsky.hierarchy.zoom_out') }}
                </button>
                <button id="reset-zoom" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                    {{ __('railsky.hierarchy.reset') }}
                </button>
                <button id="toggle-orientation" class="px-4 py-2 bg-secondary-600 text-white rounded-lg hover:bg-secondary-700">
                    {{ __('railsky.hierarchy.toggle_orientation') }}
                </button>
                <button id="expand-all" class="px-4 py-2 bg-success-600 text-white rounded-lg hover:bg-success-700">
                    {{ __('railsky.infrastructure.element_types.expand_all') }}
                </button>
                <button id="collapse-all" class="px-4 py-2 bg-warning-600 text-white rounded-lg hover:bg-warning-700">
                    {{ __('railsky.infrastructure.element_types.collapse_all') }}
                </button>
            </div>
            <div>
                <a href="{{ route('filament.admin.resources.inf-element-types.index') }}"
                   class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    {{ __('railsky.infrastructure.element_types.back_to_list') }}
                </a>
            </div>
        </div>

        <!-- Chart Container -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <div id="element-type-tree" class="tree-container"></div>
        </div>
    </div>

    <style>
        .tree-container {
            min-height: 600px;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            overflow: auto;
            background: #f9fafb;
            position: relative;
            padding: 20px;
        }

        /* Treant.js Node Styling */
        .Treant .node {
            background-color: white;
            border: 2px solid #6366f1;
            border-radius: 0.5rem;
            padding: 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            min-width: 200px;
            max-width: 300px;
        }

        .Treant .node:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .Treant .node.inactive {
            opacity: 0.5;
            border-style: dashed;
        }

        .Treant .node .node-header {
            padding: 0.5rem 0.75rem;
            border-radius: 0.375rem 0.375rem 0 0;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .Treant .node .color-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .Treant .node .node-name {
            flex-grow: 1;
            word-wrap: break-word;
        }

        .Treant .node .node-code {
            font-family: monospace;
            font-size: 0.75rem;
            color: #6b7280;
            background: #f3f4f6;
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
        }

        .Treant .node .node-content {
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
            border-top: 1px solid #e5e7eb;
        }

        .Treant .node .badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            margin-bottom: 0.5rem;
        }

        .Treant .node .badge {
            padding: 0.125rem 0.5rem;
            font-size: 0.7rem;
            border-radius: 0.25rem;
            font-weight: 500;
        }

        .Treant .node .badge-system {
            background-color: #dbeafe;
            color: #1d4ed8;
        }

        .Treant .node .badge-point {
            background-color: #dcfce7;
            color: #166534;
        }

        .Treant .node .badge-inactive {
            background-color: #fecaca;
            color: #991b1b;
        }

        .Treant .node .attributes-section {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px dashed #e5e7eb;
        }

        .Treant .node .attributes-title {
            font-size: 0.7rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
            font-weight: 600;
        }

        .Treant .node .attributes-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
        }

        .Treant .node .attribute-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.125rem 0.375rem;
            font-size: 0.65rem;
            border-radius: 0.75rem;
            background-color: #f3f4f6;
            color: #4b5563;
        }

        .Treant .node .attribute-tag.required {
            background-color: #fef3c7;
            color: #92400e;
        }

        .Treant .node .attribute-type {
            opacity: 0.7;
        }

        .Treant .node .edit-link {
            display: inline-flex;
            padding: 0.25rem;
            color: #6366f1;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .Treant .node .edit-link:hover {
            opacity: 1;
        }

        /* Connection lines */
        .Treant path {
            stroke: #6366f1;
            stroke-width: 2px;
            fill: none;
        }

        /* Dark mode */
        .dark .tree-container {
            background: #1f2937;
            border-color: #374151;
        }

        .dark .Treant .node {
            background-color: #374151;
            border-color: #818cf8;
        }

        .dark .Treant .node:hover {
            background-color: #4b5563;
        }

        .dark .Treant .node .node-code {
            background: #1f2937;
            color: #9ca3af;
        }

        .dark .Treant .node .node-content {
            border-color: #4b5563;
        }

        .dark .Treant .node .attribute-tag {
            background-color: #4b5563;
            color: #d1d5db;
        }

        .dark .Treant .node .attribute-tag.required {
            background-color: #78350f;
            color: #fef3c7;
        }

        .dark .Treant path {
            stroke: #818cf8;
        }
    </style>

    @push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/treant-js@1.0/Treant.css">
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/raphael@2.3.0/raphael.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/treant-js@1.0/Treant.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let treant;
            let currentScale = 1;
            let currentOrientation = 'NORTH';

            // Get Livewire component reference (make it global for onclick handlers)
            const wireEl = document.querySelector('[wire\\:id]');
            window.treeWireId = wireEl ? wireEl.getAttribute('wire:id') : null;

            // Tree data from PHP
            const treeData = @json(\App\Filament\Admin\Pages\ElementTypeTree::getElementTypeTreeData());

            // Translations
            const translations = {
                attributes: "{{ __('railsky.infrastructure.element_types.attributes') }}",
                required: "{{ __('railsky.infrastructure.element_types.required') }}",
                system: "{{ __('railsky.infrastructure.element_types.system_type') }}",
                point: "{{ __('railsky.infrastructure.element_types.point_element') }}",
                inactive: "{{ __('railsky.infrastructure.element_types.inactive') }}"
            };

            initTreant(treeData);

            function initTreant(data) {
                document.getElementById('element-type-tree').innerHTML = '';

                // Create root node that contains all top-level types
                const rootNode = {
                    text: { name: '{{ __("railsky.infrastructure.element_types.all_types") }}' },
                    innerHTML: `<div class="node-header" style="background: #6366f1; color: white;">
                        <span class="node-name">{{ __("railsky.infrastructure.element_types.all_types") }}</span>
                    </div>`,
                    children: data.map(type => transformDataForTreant(type))
                };

                const config = {
                    chart: {
                        container: "#element-type-tree",
                        connectors: {
                            type: 'step',
                            style: {
                                stroke: '#6366f1',
                                'stroke-width': 2
                            }
                        },
                        node: {
                            collapsable: true
                        },
                        animation: {
                            nodeAnimation: "easeOutBounce",
                            nodeSpeed: 500,
                            connectorsAnimation: "bounce",
                            connectorsSpeed: 500
                        },
                        rootOrientation: currentOrientation,
                        levelSeparation: 50,
                        siblingSeparation: 30,
                        subTeeSeparation: 50
                    },
                    nodeStructure: rootNode
                };

                treant = new Treant(config);
                setupControls();
            }

            function transformDataForTreant(node) {
                const result = {
                    text: { name: node.name },
                    innerHTML: buildNodeHTML(node),
                    HTMLclass: node.is_active ? '' : 'inactive'
                };

                if (node.children && node.children.length > 0) {
                    result.children = node.children.map(child => transformDataForTreant(child));
                }

                return result;
            }

            function buildNodeHTML(node) {
                // Badges
                let badges = '';
                if (node.is_system_type) {
                    badges += `<span class="badge badge-system">${translations.system}</span>`;
                }
                if (node.is_point_element) {
                    badges += `<span class="badge badge-point">${translations.point}</span>`;
                }
                if (!node.is_active) {
                    badges += `<span class="badge badge-inactive">${translations.inactive}</span>`;
                }

                // Attributes
                let attributesHtml = '';
                if (node.attributes && node.attributes.length > 0) {
                    const attrTags = node.attributes.map(attr => {
                        const requiredClass = attr.is_required ? 'required' : '';
                        const requiredMarker = attr.is_required ? '*' : '';
                        return `<span class="attribute-tag ${requiredClass}">
                            ${attr.label}${requiredMarker}
                            <span class="attribute-type">(${attr.data_type})</span>
                        </span>`;
                    }).join('');

                    attributesHtml = `
                        <div class="attributes-section">
                            <div class="attributes-title">${translations.attributes} (${node.attributes.length})</div>
                            <div class="attributes-list">${attrTags}</div>
                        </div>
                    `;
                }

                // Edit button (calls Livewire method)
                const editLink = `<button type="button" onclick="if(wireId) window.Livewire.find(wireId)?.call('editType', ${node.id})" class="edit-link" title="Edit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </button>`;

                return `
                    <div class="node-header" style="background-color: ${node.color}; color: white;">
                        <span class="color-dot" style="background-color: white; opacity: 0.5;"></span>
                        <span class="node-name">${node.name}</span>
                        ${editLink}
                    </div>
                    <div class="node-content">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                            <span class="node-code">${node.code}</span>
                        </div>
                        ${badges ? `<div class="badges">${badges}</div>` : ''}
                        ${attributesHtml}
                    </div>
                `;
            }

            function setupControls() {
                document.getElementById('zoom-in').addEventListener('click', function() {
                    currentScale *= 1.2;
                    applyZoom();
                });

                document.getElementById('zoom-out').addEventListener('click', function() {
                    currentScale *= 0.8;
                    applyZoom();
                });

                document.getElementById('reset-zoom').addEventListener('click', function() {
                    currentScale = 1;
                    applyZoom();
                });

                document.getElementById('toggle-orientation').addEventListener('click', function() {
                    currentOrientation = currentOrientation === 'NORTH' ? 'WEST' : 'NORTH';
                    initTreant(treeData);
                });

                document.getElementById('expand-all').addEventListener('click', function() {
                    document.querySelectorAll('.Treant .collapse-switch').forEach(el => {
                        if (el.classList.contains('collapsed')) {
                            el.click();
                        }
                    });
                });

                document.getElementById('collapse-all').addEventListener('click', function() {
                    document.querySelectorAll('.Treant .collapse-switch').forEach(el => {
                        if (!el.classList.contains('collapsed')) {
                            el.click();
                        }
                    });
                });
            }

            function applyZoom() {
                const container = document.querySelector('#element-type-tree');
                if (container) {
                    container.style.transform = `scale(${currentScale})`;
                    container.style.transformOrigin = 'top left';
                }
            }
        });
    </script>
    @endpush
</x-filament-panels::page>
