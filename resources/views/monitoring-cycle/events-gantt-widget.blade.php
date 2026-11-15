<x-filament-widgets::widget>
    @if($record)
        <!-- Events Table -->
        <x-filament::section>
            <x-slot name="heading">
                Events für {{ $record->name }}
            </x-slot>

            @include('monitoring-cycle.events-table')
        </x-filament::section>

        <!-- Professional Gantt Chart -->
        <x-filament::section>
            <x-slot name="heading">
                Gantt Chart Timeline
            </x-slot>

            @include('monitoring-cycle.timeline-widget')
        </x-filament::section>

        <!-- Chart.js Bar Chart -->
        <x-filament::section>
            <x-slot name="heading">
                Interactive Gantt Chart
            </x-slot>

            <div class="bg-white dark:bg-gray-900 rounded-lg p-6">
                <canvas id="ganttChart" height="400"></canvas>
            </div>

            <script src="{{ asset('vendor/chartjs/4.4.7/chart.umd.js') }}"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('ganttChart');
                    if (!ctx) {
                        console.error('Canvas element #ganttChart not found');
                        return;
                    }

                    const chartCtx = ctx.getContext('2d');

                    // Prepare data from server
                    const events = @json($events);
                    const startDate = new Date('@php echo $startDate->toISOString(); @endphp');
                    const endDate = new Date('@php echo $endDate->toISOString(); @endphp');
                    const totalDays = {{ $totalDays }};

                    console.log('Events:', events);
                    console.log('Total days:', totalDays);

                    if (events.length === 0) {
                        console.warn('No events to display in Gantt chart');
                        ctx.parentElement.innerHTML = '<div style="padding: 2rem; text-align: center; color: #6b7280;">Keine Events für diesen Zyklus definiert.</div>';
                        return;
                    }

                    const labels = [];
                    const datasets = [];

                    events.forEach((event, index) => {
                        const eventName = event.name || event.event_type?.name || 'Unbekanntes Event';
                        labels.push(eventName);

                        // Calculate dummy due date for visualization
                        const dummyDueDate = new Date(startDate.getTime() + (Math.random() * (endDate.getTime() - startDate.getTime())));
                        const dayFromStart = Math.floor((dummyDueDate - startDate) / (1000 * 60 * 60 * 24));
                        const percentFromStart = (dayFromStart / totalDays) * 100;

                        // Window data
                        let windowStart = 0;
                        let windowEnd = 100;

                        if (event.due_after_days) {
                            windowStart = (event.due_after_days / totalDays) * 100;
                        }
                        if (event.due_before_days) {
                            windowEnd = ((totalDays - event.due_before_days) / totalDays) * 100;
                        }

                        // Add window dataset
                        datasets.push({
                            label: eventName + ' - Zeitfenster',
                            data: new Array(labels.length).fill(0).map((_, i) => i === index ? Math.max(windowEnd - windowStart, 5) : 0),
                            backgroundColor: event.is_mandatory ? 'rgba(239, 68, 68, 0.3)' : 'rgba(59, 130, 246, 0.3)',
                            borderColor: event.is_mandatory ? 'rgba(239, 68, 68, 0.6)' : 'rgba(59, 130, 246, 0.6)',
                            borderWidth: 2,
                            categoryPercentage: 0.8,
                            barPercentage: 0.8
                        });
                    });

                    new Chart(chartCtx, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: datasets
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return context.dataset.label + ': ' + Math.round(context.parsed.x) + '%';
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    max: 100,
                                    title: {
                                        display: true,
                                        text: 'Zeitverlauf (%)'
                                    }
                                },
                                y: {
                                    title: {
                                        display: true,
                                        text: 'Events'
                                    }
                                }
                            }
                        }
                    });
                });
            </script>
        </x-filament::section>
    @else
        <x-filament::section>
            <div class="text-center py-8">
                <p class="text-gray-500 dark:text-gray-400">Kein MonitoringCycle Record gefunden.</p>
            </div>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>