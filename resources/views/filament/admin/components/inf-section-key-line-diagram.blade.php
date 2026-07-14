<div class="mb-6 p-4 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700">
    @if(! ($line ?? null))
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Keine aktive Strecke ausgewählt. Bitte zuerst eine Strecke auswählen.
        </p>
    @elseif(empty($stations))
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Für die Strecke {{ $line->code }} sind weniger als zwei Betriebsstellen hinterlegt — keine Streckengrafik möglich.
        </p>
    @else
        <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
            Strecke {{ $line->code }} – {{ $line->name }}
        </div>

        <div class="overflow-x-auto">
            <svg viewBox="0 0 {{ $width }} {{ $height }}" width="{{ $width }}" height="{{ $height }}" class="min-w-full" style="min-width: {{ $width }}px;">
                {{-- Base line: black (dark mode: white), operational points with names --}}
                <line x1="{{ $stations[0]['x'] }}" y1="{{ $baseY }}" x2="{{ $stations[count($stations) - 1]['x'] }}" y2="{{ $baseY }}"
                      class="stroke-black dark:stroke-white" stroke-width="2" />

                @foreach($stations as $station)
                    <line x1="{{ $station['x'] }}" y1="{{ $baseY - 6 }}" x2="{{ $station['x'] }}" y2="{{ $baseY + 6 }}"
                          class="stroke-black dark:stroke-white" stroke-width="2" />
                    <text x="{{ $station['x'] }}" y="{{ $baseY - 12 }}" text-anchor="start"
                          transform="rotate(-40 {{ $station['x'] }} {{ $baseY - 12 }})"
                          class="fill-black dark:fill-white" font-size="11">{{ $station['label'] }}</text>
                @endforeach

                {{-- One colored track per Streckenabschnitt-Schlüssel, home station marked --}}
                @foreach($keys as $key)
                    <line x1="{{ $key['x1'] }}" y1="{{ $key['y'] }}" x2="{{ $key['x2'] }}" y2="{{ $key['y'] }}"
                          stroke="{{ $key['color'] }}" stroke-width="4" stroke-linecap="round" />
                    <text x="{{ $key['x1'] - 8 }}" y="{{ $key['y'] + 4 }}" text-anchor="end"
                          fill="{{ $key['color'] }}" font-size="11" font-weight="600">{{ $key['code'] }}</text>

                    @if($key['homeX'] !== null)
                        <circle cx="{{ $key['homeX'] }}" cy="{{ $key['y'] }}" r="6"
                                fill="{{ $key['color'] }}" class="stroke-black dark:stroke-white" stroke-width="1.5" />
                    @endif
                @endforeach
            </svg>
        </div>

        <div class="mt-2 text-xs text-gray-400 dark:text-gray-500">
            Farbige Linie = Streckenabschnittschlüssel über die zugeordneten Abschnitte, Kreis = Heimatbahnhof des Schlüssels.
        </div>
    @endif
</div>
