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
            overflow: auto;
            background: #f9fafb;
            position: relative;
        }

        /* Treant.js Node Styling */
        .Treant .node {
            background-color: white;
            border: 2px solid #3b82f6;
            border-radius: 0.5rem;
            padding: 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            min-width: 220px;
            max-width: 280px;
        }

        .Treant .node:hover {
            background-color: #eff6ff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .Treant .node .node-title {
            background-color: #3b82f6;
            color: white;
            padding: 0.75rem;
            border-radius: 0.375rem 0.375rem 0 0;
            font-weight: 600;
            font-size: 0.95rem;
            word-wrap: break-word;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .Treant .node .view-employee-link {
            color: white;
            opacity: 0.8;
            transition: opacity 0.2s;
            display: inline-flex;
            padding: 0.25rem;
        }

        .Treant .node .view-employee-link:hover {
            opacity: 1;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 0.25rem;
        }

        .Treant .node .employee-photo-container {
            display: flex;
            justify-content: center;
            padding: 0.75rem;
            background: #f9fafb;
        }

        .Treant .node .employee-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #3b82f6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .Treant .node .node-content {
            padding: 0.75rem;
            font-size: 0.85rem;
            color: #374151;
        }

        .Treant .node .employee-number {
            font-size: 0.75rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .Treant .node .position {
            font-weight: 500;
            margin-bottom: 0.25rem;
            color: #1f2937;
        }

        .Treant .node .department {
            color: #6b7280;
            font-size: 0.75rem;
            margin-bottom: 0.25rem;
        }

        .Treant .node .operational-division {
            color: #059669;
            font-size: 0.75rem;
            margin-bottom: 0.25rem;
            font-weight: 500;
        }

        .Treant .node .deployment-location {
            color: #7c3aed;
            font-size: 0.75rem;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .Treant .node .subordinates {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 0.75rem;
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
            noEmployees: "{{ __('railsky.hierarchy.no_employees') }}"
        };

        document.addEventListener('DOMContentLoaded', function() {
            let treant;
            let currentScale = 1;
            let currentOrientation = 'NORTH'; // NORTH (vertical) or WEST (horizontal)

            // Fetch hierarchy data
            fetch('/admin/api/employee-hierarchy')
                .then(response => response.json())
                .then(data => {
                    initTreant(data);
                })
                .catch(error => {
                    console.error('Error loading hierarchy data:', error);
                    document.getElementById('orgchart').innerHTML =
                        `<div class="p-8 text-center text-gray-500">${translations.errorLoading}</div>`;
                });

            function initTreant(data) {
                // Clear container
                document.getElementById('orgchart').innerHTML = '';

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
                        levelSeparation: 60,
                        siblingSeparation: 40,
                        subTeeSeparation: 60
                    },
                    nodeStructure: treantData
                };

                treant = new Treant(config);
                setupControls();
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

            function buildNodeHTML(node) {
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
                const subordinates = node.subordinates_count > 0 ?
                    `<div class="subordinates">👥 ${node.subordinates_count} ${node.subordinates_count === 1 ? translations.subordinate : translations.subordinates}</div>` : '';
                const emptyDivisionNotice = node.is_empty ?
                    `<div class="subordinates">${translations.noEmployees}</div>` : '';

                // Add view icon if node has an id (actual employee)
                const viewIcon = node.id ?
                    `<a href="/employees/${node.id}" class="view-employee-link" title="View Employee Details">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </a>` : '';

                return `
                    <div class="node-title">
                        <span>${node.name || translations.organization}</span>
                        ${viewIcon}
                    </div>
                    ${photo}
                    <div class="node-content">
                        ${employeeNumber}
                        ${position}
                        ${department}
                        ${operationalDivision}
                        ${deploymentLocation}
                        ${subordinates}
                        ${emptyDivisionNotice}
                    </div>
                `;
            }

            function setupControls() {
                // Zoom controls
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
                    // Reload chart with new orientation
                    fetch('/admin/api/employee-hierarchy')
                        .then(response => response.json())
                        .then(data => {
                            initTreant(data);
                        });
                });
            }

            function applyZoom() {
                const container = document.querySelector('#orgchart');
                if (container) {
                    container.style.transform = `scale(${currentScale})`;
                    container.style.transformOrigin = 'top left';
                }
            }
        });
    </script>
    @endpush
</x-filament-panels::page>
