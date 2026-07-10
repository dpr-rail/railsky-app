<div>
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
        Übliche Anzahl je Lerneinheitstyp und Berufserfahrung. Wird als änderbare Vorlage vorgeschlagen,
        wenn diese{{ $this->isRoute() ? ' Strecke' : ' dieser Ort' }} einer Einsatzstelle zugeordnet wird.
    </p>

    <div class="overflow-x-auto">
        <table class="min-w-full border-collapse text-sm">
            <thead>
                <tr>
                    <th class="px-2 py-1 text-left border-b border-gray-200 dark:border-gray-700">Lerneinheitstyp</th>
                    @forelse($experienceTypes as $exp)
                        <th class="px-2 py-1 text-center border-b border-l border-gray-200 dark:border-gray-700 font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">
                            {{ $exp['name'] }}
                        </th>
                    @empty
                        <th class="px-2 py-1 text-center border-b border-gray-200 dark:border-gray-700 text-gray-400">
                            Keine Berufserfahrungstypen angelegt
                        </th>
                    @endforelse
                </tr>
            </thead>
            <tbody>
                @forelse($learningUnitTypes as $lut)
                    <tr>
                        <td class="px-2 py-1 border-t border-gray-100 dark:border-gray-800 whitespace-nowrap">
                            {{ $lut['name'] }}
                        </td>
                        @foreach($experienceTypes as $exp)
                            <td class="border-t border-l border-gray-100 dark:border-gray-800 px-1 py-1 text-center align-top">
                                <div class="flex flex-col items-center gap-0.5">
                                    <input
                                        type="number"
                                        min="0"
                                        wire:model="values.{{ $lut['id'] }}.{{ $exp['id'] }}.repetitions"
                                        class="w-20 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-center text-sm py-1.5"
                                    />
                                    @if($this->isRoute())
                                        <label class="flex items-center gap-1 text-[10px] text-gray-400 dark:text-gray-500 whitespace-nowrap" title="Aus: nur Hinfahrt wird gezählt. Ein: Hin- UND Rückfahrt müssen je einzeln die Anzahl links erreichen (insgesamt doppelt so viele Sitzungen).">
                                            <input
                                                type="checkbox"
                                                wire:model="values.{{ $lut['id'] }}.{{ $exp['id'] }}.return_trip"
                                                class="h-3 w-3 rounded border-gray-300 dark:border-gray-700"
                                            />
                                            Rück getrennt
                                        </label>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 1 + count($experienceTypes) }}" class="px-2 py-6 text-center text-gray-400">
                            Keine aktiven Lerneinheitstypen angelegt.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-end">
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg"
        >
            <span wire:loading.remove>Speichern</span>
            <span wire:loading>Speichern …</span>
        </button>
    </div>
</div>
