<div
    x-data="inlineTranslationEditor()"
    data-current-locale="{{ app()->getLocale() }}"
    x-cloak
>
    <div
        x-show="open"
        x-transition
        @click.outside="close()"
        @keydown.escape.window="close()"
        class="railsky-i18n-popover"
        :style="'top: '+top+'px; left: '+left+'px;'"
    >
        <div class="railsky-i18n-popover__field">
            <label>{{ __('railsky.inline_translate.popover.label_de') }}</label>
            <textarea x-model="de" rows="2"></textarea>
        </div>
        <div class="railsky-i18n-popover__field">
            <label>{{ __('railsky.inline_translate.popover.label_en') }}</label>
            <textarea x-model="en" rows="2"></textarea>
        </div>
        <p class="railsky-i18n-popover__error" x-show="error" x-text="error"></p>
        <div class="railsky-i18n-popover__actions">
            <button type="button" @click="close()">{{ __('railsky.inline_translate.popover.cancel') }}</button>
            <button type="button" @click="save()" :disabled="saving">
                <span x-show="!saving">{{ __('railsky.inline_translate.popover.save') }}</span>
                <span x-show="saving">{{ __('railsky.inline_translate.popover.saving') }}</span>
            </button>
        </div>
    </div>
</div>

<style>
    .railsky-i18n-editable {
        cursor: pointer;
        text-decoration: underline dashed;
        text-underline-offset: 3px;
        text-decoration-color: rgb(99 102 241 / 0.5);
    }

    .railsky-i18n-editable:hover::after {
        content: '\270E';
        display: inline-block;
        margin-inline-start: 0.25em;
        font-size: 0.85em;
        opacity: 0.7;
    }

    .railsky-i18n-popover {
        position: fixed;
        z-index: 9999;
        width: 320px;
        background: white;
        border: 1px solid rgb(229 231 235);
        border-radius: 0.5rem;
        box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        padding: 0.75rem;
    }

    :is(.dark .railsky-i18n-popover) {
        background: rgb(31 41 55);
        border-color: rgb(55 65 81);
        color: rgb(243 244 246);
    }

    .railsky-i18n-popover__field { margin-bottom: 0.5rem; }

    .railsky-i18n-popover__field label {
        display: block;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        opacity: 0.6;
        margin-bottom: 0.15rem;
    }

    .railsky-i18n-popover__field textarea {
        width: 100%;
        font-size: 0.8rem;
        border-radius: 0.375rem;
        border: 1px solid rgb(209 213 219);
        padding: 0.35rem 0.5rem;
        background: inherit;
        color: inherit;
    }

    .railsky-i18n-popover__error {
        color: rgb(220 38 38);
        font-size: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .railsky-i18n-popover__actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    .railsky-i18n-popover__actions button {
        font-size: 0.75rem;
        font-weight: 500;
        padding: 0.3rem 0.6rem;
        border-radius: 0.375rem;
        border: 1px solid rgb(209 213 219);
        background: transparent;
        cursor: pointer;
    }

    .railsky-i18n-popover__actions button:last-child {
        background: rgb(99 102 241);
        border-color: rgb(99 102 241);
        color: white;
    }
</style>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('inlineTranslationEditor', () => ({
            open: false,
            key: null,
            de: '',
            en: '',
            top: 0,
            left: 0,
            saving: false,
            error: null,
            currentLocale: null,

            init() {
                this.currentLocale = this.$root.dataset.currentLocale;

                document.addEventListener('click', (event) => {
                    const target = event.target.closest('[data-i18n-key]');

                    if (! target) {
                        return;
                    }

                    event.preventDefault();
                    event.stopPropagation();
                    this.openFor(target, event);
                });
            },

            openFor(target, event) {
                this.key = target.dataset.i18nKey;
                this.de = target.dataset.i18nDe;
                this.en = target.dataset.i18nEn;
                this.error = null;

                const rect = target.getBoundingClientRect();
                this.top = rect.bottom + 8;
                this.left = Math.min(rect.left, window.innerWidth - 336);
                this.open = true;
            },

            close() {
                this.open = false;
                this.key = null;
                this.error = null;
            },

            async save() {
                this.saving = true;
                this.error = null;

                try {
                    const response = await fetch('{{ route('admin.inline-translations.update') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ key: this.key, de: this.de, en: this.en }),
                    });

                    const data = await response.json();

                    if (! response.ok || ! data.success) {
                        this.error = data.message || 'Error';
                        this.saving = false;
                        return;
                    }

                    document.querySelectorAll('[data-i18n-key="' + CSS.escape(this.key) + '"]').forEach((el) => {
                        el.dataset.i18nDe = data.de;
                        el.dataset.i18nEn = data.en;
                        el.textContent = this.currentLocale === 'de' ? data.de : data.en;
                    });

                    this.saving = false;
                    this.close();
                } catch (e) {
                    this.error = 'Error';
                    this.saving = false;
                }
            },
        }));
    });
</script>
