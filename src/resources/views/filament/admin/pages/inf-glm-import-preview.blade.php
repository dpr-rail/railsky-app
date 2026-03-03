<x-filament-panels::page>

    {{-- Model settings summary --}}
    <div class="mb-6 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
        <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
            {{ __('railsky.track_geometry.sections.file_format') }}
        </h3>
        <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm md:grid-cols-4">
            <div class="flex gap-1">
                <span class="text-gray-500">{{ __('railsky.track_geometry.labels.separator') }}:</span>
                <code class="rounded bg-gray-100 px-1 font-mono dark:bg-gray-700">{{ $record->separator === '\t' ? 'Tab' : $record->separator }}</code>
            </div>
            <div class="flex gap-1">
                <span class="text-gray-500">{{ __('railsky.track_geometry.labels.decimal_separator') }}:</span>
                <code class="rounded bg-gray-100 px-1 font-mono dark:bg-gray-700">{{ $record->decimal_separator }}</code>
            </div>
            <div class="flex gap-1">
                <span class="text-gray-500">{{ __('railsky.track_geometry.labels.header_rows_skip') }}:</span>
                <span class="font-medium">{{ $record->header_rows_skip }}</span>
            </div>
            <div class="flex gap-1">
                <span class="text-gray-500">{{ __('railsky.track_geometry.labels.file_encoding') }}:</span>
                <span class="font-medium">{{ $record->file_encoding }}</span>
            </div>
            <div class="flex gap-1">
                <span class="text-gray-500">{{ __('railsky.track_geometry.labels.distance_column_index') }}:</span>
                <span class="font-medium">{{ $record->distance_column_index ?? '—' }} ({{ $record->distance_unit }})</span>
            </div>
            @if($record->gps_combined_column_index !== null)
                <div class="flex gap-1">
                    <span class="text-gray-500">GPS (komb. Sp.):</span>
                    <span class="font-medium">{{ $record->gps_combined_column_index }}</span>
                </div>
            @else
                <div class="flex gap-1">
                    <span class="text-gray-500">GPS Lat/Lng Sp.:</span>
                    <span class="font-medium">{{ $record->gps_lat_column_index ?? '—' }} / {{ $record->gps_lng_column_index ?? '—' }}</span>
                </div>
            @endif
            <div class="flex gap-1">
                <span class="text-gray-500">{{ __('railsky.track_geometry.labels.gps_format') }}:</span>
                <span class="font-medium">{{ $record->gps_format }}</span>
            </div>
        </div>

        @if($record->sensors->count() > 0)
            <div class="mt-3 border-t border-gray-100 pt-3 dark:border-gray-700">
                <span class="text-xs text-gray-500">{{ __('railsky.track_geometry.sections.sensors') }}:</span>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach($record->sensors->sortBy('sort_order') as $sensor)
                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                            {{ $sensor->name }}
                            <span class="text-blue-500">Sp.{{ $sensor->column_index }}</span>
                            @if($sensor->unit)<span class="text-blue-400">[{{ $sensor->unit }}]</span>@endif
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    @if(!$hasPreview)
        {{-- Empty state --}}
        <div class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 bg-white p-16 text-center dark:border-gray-600 dark:bg-gray-800">
            <x-heroicon-o-document-magnifying-glass class="mb-4 h-14 w-14 text-gray-300 dark:text-gray-600"/>
            <p class="text-base font-medium text-gray-600 dark:text-gray-400">
                {{ __('railsky.track_geometry.messages.preview_empty_title') }}
            </p>
            <p class="mt-1 text-sm text-gray-400">
                {{ __('railsky.track_geometry.messages.preview_empty_hint') }}
            </p>
        </div>
    @else
        @php
            $headerRows  = $previewResult['header_rows'] ?? [];
            $dataRows    = $previewResult['data_rows'] ?? [];
            $sensorList  = $previewResult['sensor_list'] ?? [];
            $errors      = $previewResult['errors'] ?? [];
            $totalParsed = $previewResult['total_parsed'] ?? 0;
            $hasGps      = $record->gps_lat_column_index !== null
                        || $record->gps_combined_column_index !== null;
            $hasEvents   = $record->ereignis_column_index !== null;
        @endphp

        {{-- Stats bar --}}
        <div class="mb-4 flex flex-wrap items-center gap-4 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-300">
                {{ $totalParsed }} {{ __('railsky.track_geometry.labels.rows') }} geparst
            </span>
            @if(count($headerRows) > 0)
                <span class="text-gray-500">{{ count($headerRows) }} Header-Zeile(n)</span>
            @endif
            @if(count($errors) > 0)
                <span class="font-medium text-red-600 dark:text-red-400">
                    ⚠ {{ count($errors) }} {{ __('railsky.track_geometry.messages.rows_skipped') }}
                </span>
            @else
                <span class="font-medium text-green-600 dark:text-green-400">✓ Keine Fehler</span>
            @endif
        </div>

        {{-- Parse errors --}}
        @if(!empty($errors))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-800 dark:bg-red-900/20">
                <p class="mb-1.5 text-sm font-medium text-red-800 dark:text-red-200">Parse-Fehler:</p>
                <ul class="list-inside list-disc space-y-0.5 text-xs text-red-700 dark:text-red-300">
                    @foreach(array_slice($errors, 0, 10) as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                    @if(count($errors) > 10)
                        <li class="list-none text-gray-500">… und {{ count($errors) - 10 }} weitere</li>
                    @endif
                </ul>
            </div>
        @endif

        {{-- Header rows (raw) --}}
        @if(!empty($headerRows))
            <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/50">
                <p class="mb-1.5 text-xs font-medium text-gray-500">Übersprungene Header-Zeile(n):</p>
                @foreach($headerRows as $i => $hRow)
                    <div class="font-mono text-xs text-gray-500">
                        <span class="mr-2 text-gray-400">{{ $i + 1 }}:</span>{{ implode(' | ', array_map('trim', array_slice($hRow, 0, 20))) }}
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Data table --}}
        @if(!empty($dataRows))
            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium uppercase tracking-wider text-gray-500">#</th>
                            <th class="px-3 py-2 text-left font-medium uppercase tracking-wider text-gray-500">km</th>
                            @if($hasGps)
                                <th class="px-3 py-2 text-left font-medium uppercase tracking-wider text-gray-500">Lat</th>
                                <th class="px-3 py-2 text-left font-medium uppercase tracking-wider text-gray-500">Lng</th>
                            @endif
                            @foreach($sensorList as $sensor)
                                <th class="px-3 py-2 text-left font-medium uppercase tracking-wider text-blue-600 dark:text-blue-400">
                                    {{ $sensor['name'] }}@if($sensor['unit']) <span class="font-normal text-gray-400">[{{ $sensor['unit'] }}]</span>@endif
                                </th>
                            @endforeach
                            @if($hasEvents)
                                <th class="px-3 py-2 text-left font-medium uppercase tracking-wider text-gray-500">Ereignis</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
                        @foreach($dataRows as $row)
                            <tr class="{{ !$row['distance_ok'] ? 'bg-red-50 dark:bg-red-900/10' : 'hover:bg-gray-50 dark:hover:bg-gray-800/50' }}">
                                <td class="px-3 py-1.5 font-mono text-gray-400">{{ $row['row'] }}</td>
                                <td class="px-3 py-1.5 font-mono {{ $row['distance_ok'] ? 'font-medium text-gray-900 dark:text-gray-100' : 'text-red-500' }}">
                                    {{ $row['distance_km'] ?? '—' }}
                                </td>
                                @if($hasGps)
                                    <td class="px-3 py-1.5 font-mono {{ $row['gps_lat'] !== null ? 'text-green-700 dark:text-green-400' : 'text-gray-300 dark:text-gray-600' }}">
                                        {{ $row['gps_lat'] ?? '—' }}
                                    </td>
                                    <td class="px-3 py-1.5 font-mono {{ $row['gps_lng'] !== null ? 'text-green-700 dark:text-green-400' : 'text-gray-300 dark:text-gray-600' }}">
                                        {{ $row['gps_lng'] ?? '—' }}
                                    </td>
                                @endif
                                @foreach($sensorList as $sensor)
                                    @php $val = $row['sensors'][$sensor['code']] ?? null; @endphp
                                    <td class="px-3 py-1.5 font-mono {{ $val !== null ? 'text-gray-900 dark:text-gray-100' : 'text-gray-300 dark:text-gray-600' }}">
                                        {{ $val !== null ? number_format($val, 4, '.', '') : '—' }}
                                    </td>
                                @endforeach
                                @if($hasEvents)
                                    <td class="px-3 py-1.5 text-blue-700 dark:text-blue-400">
                                        {{ $row['event_label'] ?? '' }}
                                        @if($row['event_comment'])
                                            <span class="text-gray-400"> – {{ $row['event_comment'] }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

</x-filament-panels::page>
