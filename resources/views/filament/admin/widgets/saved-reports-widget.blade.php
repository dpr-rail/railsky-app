<x-filament-widgets::widget>
    <div class="space-y-3">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('railsky.pages.report_builder.widget_title') }}</h2>

        @if (empty($this->getCards()))
            <p class="rounded-xl bg-white p-4 text-sm text-gray-600 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-300 dark:ring-white/10">
                {{ __('railsky.pages.report_builder.widget_empty') }}
                <a href="{{ \App\Filament\Admin\Pages\ReportBuilder::getUrl() }}" class="text-primary-600 hover:underline dark:text-primary-400">{{ __('railsky.pages.report_builder.widget_open_builder') }}</a>
            </p>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($this->getCards() as $card)
                @php($report = $card['report'])
                <section class="min-w-0 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="pinned-report-{{ $report->id }}">
                    <header class="mb-2 flex items-center justify-between gap-2">
                        <h3 class="min-w-0 truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $report->name }}</h3>
                        <a href="{{ \App\Filament\Admin\Pages\ReportBuilder::getUrl(['report' => $report->id]) }}" class="shrink-0 text-xs text-primary-600 hover:underline dark:text-primary-400">{{ __('railsky.pages.report_builder.widget_open') }}</a>
                    </header>

                    @if ($card['error'])
                        <p role="alert" class="rounded-lg bg-danger-50 px-3 py-2 text-sm text-danger-700 dark:bg-danger-500/10 dark:text-danger-400">{{ $card['error'] }}</p>
                    @elseif (($card['result']['kind'] ?? 'pivot') === 'detail')
                        @php($result = $card['result'])
                        <div class="max-h-96 overflow-auto">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 bg-gray-50 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    <tr>
                                        @foreach ($result['headers'] as $header)
                                            <th class="px-2 py-1 text-start">{{ $header }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach ($result['records'] as $record)
                                        <tr>
                                            @foreach ($record as $i => $value)
                                                <td class="px-2 py-1 {{ $result['types'][$i] === 'measure' ? 'text-end tabular-nums' : '' }}">
                                                    @if ($value === null) @elseif ($result['types'][$i] === 'boolean') {{ $value ? __('railsky.pages.report_builder.yes') : __('railsky.pages.report_builder.no') }} @elseif ($result['types'][$i] === 'measure') {{ \Illuminate\Support\Number::format($value, maxPrecision: 2) }} @else {{ $value }} @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif ($report->chart_type === 'table')
                        @php($result = $card['result'])
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 text-gray-700 dark:bg-white/5 dark:text-gray-200">
                                    @if ($result['columns'])
                                        <tr>
                                            <th class="px-2 py-1" colspan="{{ count($result['row_headers']) }}"></th>
                                            @foreach ($result['columns'] as $column)
                                                <th class="px-2 py-1 text-center" colspan="{{ count($result['value_labels']) }}">{{ implode(' / ', $column) }}</th>
                                            @endforeach
                                            <th class="px-2 py-1 text-center" colspan="{{ count($result['value_labels']) }}">{{ __('railsky.pages.report_builder.total') }}</th>
                                        </tr>
                                    @endif
                                    <tr>
                                        @foreach ($result['row_headers'] as $header)
                                            <th class="px-2 py-1 text-start">{{ $header }}</th>
                                        @endforeach
                                        @for ($i = 0; $i <= count($result['columns']); $i++)
                                            @foreach ($result['value_labels'] as $label)
                                                <th class="px-2 py-1 text-end">{{ $label }}</th>
                                            @endforeach
                                        @endfor
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach ($result['rows'] as $row)
                                        <tr>
                                            @foreach ($row['keys'] as $key)
                                                <td class="px-2 py-1">{{ $key }}</td>
                                            @endforeach
                                            @foreach ($row['cells'] as $cell)
                                                @if ($result['columns'])
                                                    @foreach ($cell as $value)
                                                        <td class="px-2 py-1 text-end tabular-nums">{{ $value === null ? '' : \Illuminate\Support\Number::format($value, maxPrecision: 2) }}</td>
                                                    @endforeach
                                                @endif
                                            @endforeach
                                            @foreach ($row['total'] as $value)
                                                <td class="px-2 py-1 text-end font-medium tabular-nums">{{ $value === null ? '' : \Illuminate\Support\Number::format($value, maxPrecision: 2) }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div x-data="reportChart({ result: @js($card['result']), chartType: @js($report->chart_type), needs: @js(trans('railsky.pages.report_builder.needs')), vs: @js(__('railsky.pages.report_builder.vs')) })">
                            <div x-ref="canvas" class="h-72 w-full" role="img" aria-label="{{ $report->name }}"></div>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
