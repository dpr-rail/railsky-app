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
            </div>
        </div>

        <!-- Chart Container -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
            <div id="orgchart" class="orgchart-container" style="padding-top: 40px;"></div>
        </div>
    </div>

    <style>
        .orgchart-container {
            min-height: 800px;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            overflow: hidden;
            background: #f9fafb;
            position: relative;
            cursor: grab;
        }

        .orgchart-container.is-panning {
            cursor: grabbing;
        }

        /* Treant renders the actual chart into this wrapper — pan/zoom is applied
           here, while .orgchart-container itself stays a fixed-size viewport. */
        .orgchart-container .Treant {
            position: relative;
            transform-origin: top left;
        }

        /* Treant.js Node Styling */
        .Treant .node {
            background-color: white;
            border: 1px solid #3b82f6;
            border-radius: 0.375rem;
            padding: 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            min-width: 130px;
            max-width: 165px;
        }

        .Treant .node:hover {
            background-color: #eff6ff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .Treant .node .node-title {
            background-color: #3b82f6;
            color: white;
            padding: 0.3rem 0.4rem;
            border-radius: 0.3rem 0.3rem 0 0;
            font-weight: 600;
            font-size: 0.7rem;
            word-wrap: break-word;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.25rem;
        }

        .Treant .node .node-title .node-title-text {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            min-width: 0;
        }

        .Treant .node .node-type-icon {
            flex-shrink: 0;
            line-height: 1;
            font-size: 0.8rem;
        }

        /* Node type accents — tint the title bar per type (Unternehmen/Betriebsteil/
           Einsatzstelle/Person/Gruppe) so the icon isn't the only cue. */
        .Treant .node .node-title[data-node-type="company"] { background-color: #1d4ed8; }
        .Treant .node .node-title[data-node-type="division"] { background-color: #059669; }
        .Treant .node .node-title[data-node-type="location"] { background-color: #7c3aed; }
        .Treant .node .node-title[data-node-type="group"] { background-color: #6b7280; }

        .dark .Treant .node .node-title[data-node-type="company"] { background-color: #2563eb; }
        .dark .Treant .node .node-title[data-node-type="division"] { background-color: #10b981; }
        .dark .Treant .node .node-title[data-node-type="location"] { background-color: #8b5cf6; }
        .dark .Treant .node .node-title[data-node-type="group"] { background-color: #4b5563; }

        .Treant .node .view-employee-link {
            color: white;
            opacity: 0.8;
            transition: opacity 0.2s;
            display: inline-flex;
            padding: 0.1rem;
        }

        .Treant .node .view-employee-link:hover {
            opacity: 1;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 0.25rem;
        }

        .Treant .node .employee-photo-container {
            display: flex;
            justify-content: center;
            padding: 0.35rem;
            background: #f9fafb;
        }

        .Treant .node .employee-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #3b82f6;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }

        .Treant .node .node-content {
            padding: 0.4rem;
            font-size: 0.65rem;
            color: #374151;
        }

        .Treant .node .employee-number {
            font-size: 0.6rem;
            color: #6b7280;
            margin-bottom: 0.2rem;
            font-weight: 500;
        }

        .Treant .node .position {
            font-weight: 500;
            margin-bottom: 0.15rem;
            color: #1f2937;
        }

        .Treant .node .department {
            color: #6b7280;
            font-size: 0.6rem;
            margin-bottom: 0.15rem;
        }

        .Treant .node .operational-division {
            color: #059669;
            font-size: 0.6rem;
            margin-bottom: 0.15rem;
            font-weight: 500;
        }

        .Treant .node .deployment-location {
            color: #7c3aed;
            font-size: 0.6rem;
            margin-bottom: 0.2rem;
            font-weight: 500;
        }

        .Treant .node .supervisor {
            color: #b45309;
            font-size: 0.6rem;
            margin-bottom: 0.2rem;
            font-weight: 500;
        }

        .Treant .node .subordinates {
            margin-top: 0.25rem;
            padding-top: 0.25rem;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 0.6rem;
        }

        /* Connection lines */
        .Treant > .node,
        .Treant > .pseudo {
            position: absolute;
        }

        .Treant path {
            stroke: #3b82f6;
            stroke-width: 2px;
            fill: none;
        }

        /* Dark mode */
        .dark .orgchart-container {
            background: #1f2937;
            border-color: #374151;
        }

        .dark .Treant .node {
            background-color: #374151;
            border-color: #60a5fa;
        }

        .dark .Treant .node:hover {
            background-color: #4b5563;
        }

        .dark .Treant .node .node-title {
            background-color: #60a5fa;
        }

        .dark .Treant .node .employee-photo-container {
            background: #1f2937;
        }

        .dark .Treant .node .employee-photo {
            border-color: #60a5fa;
        }

        .dark .Treant .node .node-content {
            color: #e5e7eb;
        }

        .dark .Treant .node .position {
            color: #f3f4f6;
        }

        .dark .Treant .node .operational-division {
            color: #34d399;
        }

        .dark .Treant .node .deployment-location {
            color: #a78bfa;
        }

        .dark .Treant .node .supervisor {
            color: #fbbf24;
        }

        .dark .Treant path {
            stroke: #60a5fa;
        }
    </style>

    @push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/treant-js@1.0/Treant.css">
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/raphael@2.3.0/raphael.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/treant-js@1.0/Treant.js"></script>

    <script>
        // Translations
        const translations = {
            subordinate: "{{ __('railsky.hierarchy.subordinate') }}",
            subordinates: "{{ __('railsky.hierarchy.subordinates') }}",
            noPosition: "{{ __('railsky.hierarchy.no_position') }}",
            organization: "{{ __('railsky.hierarchy.organization') }}",
            root: "{{ __('railsky.hierarchy.root') }}",
            noHierarchyData: "{{ __('railsky.hierarchy.no_hierarchy_data') }}",
            errorLoading: "{{ __('railsky.hierarchy.error_loading') }}",
            noEmployees: "{{ __('railsky.hierarchy.no_employees') }}",
            supervisor: "{{ __('railsky.hierarchy.supervisor') }}",
            nodeTypeCompany: "{{ __('railsky.hierarchy.node_type_company') }}",
            nodeTypeDivision: "{{ __('railsky.hierarchy.node_type_division') }}",
            nodeTypeLocation: "{{ __('railsky.hierarchy.deployment_location') }}",
            nodeTypeEmployee: "{{ __('railsky.hierarchy.node_type_employee') }}",
            nodeTypeGroup: "{{ __('railsky.hierarchy.node_type_group') }}"
        };

        document.addEventListener('DOMContentLoaded', function() {
            let treant;
            let currentScale = 1;
            let panX = 0;
            let panY = 0;
            let currentOrientation = 'NORTH'; // NORTH (vertical) or WEST (horizontal)

            const chartContainer = document.getElementById('orgchart');

            // Zoom/reset/orientation buttons and drag-to-pan only ever need to be wired
            // up once — they don't depend on the chart data itself.
            setupControls();
            setupPanning();

            // Fetch hierarchy data
            fetch('/admin/api/employee-hierarchy')
                .then(response => response.json())
                .then(data => {
                    initTreant(data);
                })
                .catch(error => {
                    console.error('Error loading hierarchy data:', error);
                    chartContainer.innerHTML =
                        `<div class="p-8 text-center text-gray-500">${translations.errorLoading}</div>`;
                });

            function initTreant(data) {
                // Clear container
                chartContainer.innerHTML = '';

                // Transform data for Treant.js format
                const treantData = transformDataForTreant(data);

                const config = {
                    chart: {
                        container: "#orgchart",
                        connectors: {
                            type: 'step',
                            style: {
                                stroke: '#3b82f6',
                                'stroke-width': 2
                            }
                        },
                        node: {
                            collapsable: true
                        },
                        animation: {
                            nodeAnimation: "easeOutBounce",
                            nodeSpeed: 700,
                            connectorsAnimation: "bounce",
                            connectorsSpeed: 700
                        },
                        rootOrientation: currentOrientation,
                        levelSeparation: 40,
                        siblingSeparation: 20,
                        subTeeSeparation: 30
                    },
                    nodeStructure: treantData
                };

                treant = new Treant(config);
                // Re-apply the current pan/zoom to the freshly rendered chart — a new
                // .Treant element is created from scratch on every (re)load.
                applyTransform();
            }

            function transformDataForTreant(node) {
                const result = {
                    text: {
                        name: node.name || 'Unknown'
                    },
                    innerHTML: buildNodeHTML(node)
                };

                if (node.children && node.children.length > 0) {
                    result.children = node.children.map(child => transformDataForTreant(child));
                }

                return result;
            }

            // Icon, accent color and label per node type — lets the box shape (Unternehmen /
            // Betriebsteil / Einsatzstelle / Person) be told apart at a glance.
            const nodeTypeMeta = {
                company: { icon: '🏢', label: translations.nodeTypeCompany },
                division: { icon: '🏭', label: translations.nodeTypeDivision },
                location: { icon: '📍', label: translations.nodeTypeLocation },
                employee: { icon: '👤', label: translations.nodeTypeEmployee },
                group: { icon: '👥', label: translations.nodeTypeGroup }
            };

            function buildNodeHTML(node) {
                const typeMeta = nodeTypeMeta[node.node_type] || nodeTypeMeta.employee;
                const photo = node.passport_photo ?
                    `<div class="employee-photo-container"><img src="${node.passport_photo}" alt="${node.name}" class="employee-photo" onerror="this.parentElement.style.display='none'"></div>` : '';
                const employeeNumber = node.employee_number ?
                    `<div class="employee-number">${node.employee_number}</div>` : '';
                const position = node.position ?
                    `<div class="position">${node.position}</div>` :
                    `<div class="position">${translations.noPosition}</div>`;
                const department = node.department ?
                    `<div class="department">📋 ${node.department}</div>` : '';
                const operationalDivision = node.operational_division ?
                    `<div class="operational-division">🏢 ${node.operational_division}</div>` : '';
                const deploymentLocation = node.deployment_location ?
                    `<div class="deployment-location">📍 ${node.deployment_location}</div>` : '';
                const supervisor = node.supervisor_name ?
                    `<div class="supervisor">👔 ${translations.supervisor}: ${node.supervisor_name}</div>` : '';
                const subordinates = node.subordinates_count > 0 ?
                    `<div class="subordinates">👥 ${node.subordinates_count} ${node.subordinates_count === 1 ? translations.subordinate : translations.subordinates}</div>` : '';
                const emptyDivisionNotice = node.is_empty ?
                    `<div class="subordinates">${translations.noEmployees}</div>` : '';

                // Add view icon if node has an id (actual employee)
                const viewIcon = node.id ?
                    `<a href="/employees/${node.id}" class="view-employee-link" title="View Employee Details">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </a>` : '';

                return `
                    <div class="node-title" data-node-type="${node.node_type || 'employee'}">
                        <span class="node-title-text">
                            <span class="node-type-icon" title="${typeMeta.label}">${typeMeta.icon}</span>
                            <span>${node.name || translations.organization}</span>
                        </span>
                        ${viewIcon}
                    </div>
                    ${photo}
                    <div class="node-content">
                        ${employeeNumber}
                        ${position}
                        ${department}
                        ${operationalDivision}
                        ${deploymentLocation}
                        ${supervisor}
                        ${subordinates}
                        ${emptyDivisionNotice}
                    </div>
                `;
            }

            function setupControls() {
                // Zoom controls
                document.getElementById('zoom-in').addEventListener('click', function() {
                    currentScale *= 1.2;
                    applyTransform();
                });

                document.getElementById('zoom-out').addEventListener('click', function() {
                    currentScale *= 0.8;
                    applyTransform();
                });

                document.getElementById('reset-zoom').addEventListener('click', function() {
                    currentScale = 1;
                    panX = 0;
                    panY = 0;
                    applyTransform();
                });

                document.getElementById('toggle-orientation').addEventListener('click', function() {
                    currentOrientation = currentOrientation === 'NORTH' ? 'WEST' : 'NORTH';
                    // Reload chart with new orientation
                    fetch('/admin/api/employee-hierarchy')
                        .then(response => response.json())
                        .then(data => {
                            initTreant(data);
                        });
                });
            }

            // Click-and-drag panning, since the chart is now visually clipped
            // (overflow: hidden) instead of relying on browser scrollbars.
            function setupPanning() {
                let isPanning = false;
                let startX = 0;
                let startY = 0;

                chartContainer.addEventListener('mousedown', function(e) {
                    if (e.button !== 0) return;
                    // Don't hijack clicks on the "view employee" link or Treant's own
                    // collapse/expand toggles.
                    if (e.target.closest('a, .collapse-switch')) return;

                    isPanning = true;
                    startX = e.clientX - panX;
                    startY = e.clientY - panY;
                    chartContainer.classList.add('is-panning');
                });

                document.addEventListener('mousemove', function(e) {
                    if (!isPanning) return;
                    panX = e.clientX - startX;
                    panY = e.clientY - startY;
                    applyTransform();
                });

                document.addEventListener('mouseup', function() {
                    if (!isPanning) return;
                    isPanning = false;
                    chartContainer.classList.remove('is-panning');
                });

                // Basic touch support so the chart can be panned on tablets/phones too.
                chartContainer.addEventListener('touchstart', function(e) {
                    if (e.target.closest('a, .collapse-switch')) return;
                    if (e.touches.length !== 1) return;

                    isPanning = true;
                    startX = e.touches[0].clientX - panX;
                    startY = e.touches[0].clientY - panY;
                }, { passive: true });

                chartContainer.addEventListener('touchmove', function(e) {
                    if (!isPanning || e.touches.length !== 1) return;
                    panX = e.touches[0].clientX - startX;
                    panY = e.touches[0].clientY - startY;
                    applyTransform();
                }, { passive: true });

                chartContainer.addEventListener('touchend', function() {
                    isPanning = false;
                });
            }

            function applyTransform() {
                const chartRoot = chartContainer.querySelector('.Treant');
                if (chartRoot) {
                    chartRoot.style.transform = `translate(${panX}px, ${panY}px) scale(${currentScale})`;
                }
            }
        });
    </script>
    @endpush
</x-filament-panels::page>
