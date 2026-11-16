<x-filament-panels::page>
    <div class="space-y-6">
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <div class="grid gap-4 md:grid-cols-5">
                <label class="block text-sm">
                    <span class="font-medium">{{ __('railsky.infrastructure.pricing.price_sheet.source') }}</span>
                    <select wire:model.live="source" class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="draft">{{ __('railsky.infrastructure.pricing.price_sheet.draft') }}</option>
                        @foreach($this->versionOptions() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block text-sm">
                    <span class="font-medium">{{ __('railsky.infrastructure.pricing.price_sheet.compare') }}</span>
                    <select wire:model.live="against" class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">{{ __('railsky.infrastructure.pricing.price_sheet.clean') }}</option>
                        @foreach($this->versionOptions() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                @if($source === 'draft')
                    <label class="block text-sm">
                        <span class="font-medium">{{ __('railsky.infrastructure.pricing.labels.valid_from') }}</span>
                        <input type="date" wire:model.live.debounce.500ms="validFrom" class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </label>
                @endif

                <label class="block text-sm">
                    <span class="font-medium">{{ __('railsky.infrastructure.pricing.price_sheet.format') }}</span>
                    <select wire:model.live="format" class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="html">HTML</option>
                        <option value="markdown">Markdown / Text</option>
                    </select>
                </label>

                <label class="block text-sm">
                    <span class="font-medium">{{ __('railsky.infrastructure.pricing.price_sheet.language') }}</span>
                    <select wire:model.live="locale" class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="de">Deutsch</option>
                        <option value="en">English</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6"
             x-data="{
                 copied: false,
                 async copy() {
                     const el = this.$refs.sheet;
                     const html = el.innerHTML;
                     const text = el.innerText;
                     try {
                         if (window.ClipboardItem) {
                             await navigator.clipboard.write([new ClipboardItem({
                                 'text/html': new Blob([html], { type: 'text/html' }),
                                 'text/plain': new Blob([text], { type: 'text/plain' }),
                             })]);
                         } else {
                             await navigator.clipboard.writeText(text);
                         }
                         this.copied = true; setTimeout(() => this.copied = false, 2000);
                     } catch (e) {
                         const r = document.createRange(); r.selectNodeContents(el);
                         const s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
                     }
                 },
                 async copyRaw() {
                     await navigator.clipboard.writeText($wire.rendered ? await $wire.rendered() : this.$refs.sheet.innerText);
                     this.copied = true; setTimeout(() => this.copied = false, 2000);
                 }
             }">
            <div class="mb-4 flex flex-wrap gap-2">
                <x-filament::button color="primary" icon="heroicon-o-clipboard-document" x-on:click="copy()">
                    {{ __('railsky.infrastructure.pricing.price_sheet.copy_formatted') }}
                </x-filament::button>
                <x-filament::button color="gray" icon="heroicon-o-code-bracket" x-on:click="copyRaw()">
                    {{ __('railsky.infrastructure.pricing.price_sheet.copy_source') }}
                </x-filament::button>
                <span x-show="copied" x-cloak class="self-center text-sm text-success-600">{{ __('railsky.infrastructure.pricing.price_sheet.copied') }}</span>
            </div>

            <div x-ref="sheet" class="prose max-w-none dark:prose-invert">
                {{ $this->renderedHtml() }}
            </div>
        </div>
    </div>
</x-filament-panels::page>
