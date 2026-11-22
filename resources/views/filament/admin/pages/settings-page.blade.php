<x-filament-panels::page>
    @php
        $tabStatuses = $this->getTabStatuses();
        $visibleTabs = $this->getVisibleTabs();

        $tabConfig = [
            'general' => [
                'label' => __('railsky.settings.tabs.general'),
                'icon'  => 'heroicon-o-cog-6-tooth',
            ],
            'divisions' => [
                'label' => __('railsky.settings.tabs.divisions'),
                'icon'  => 'heroicon-o-building-office',
            ],
            'personnel' => [
                'label' => __('railsky.settings.tabs.personnel'),
                'icon'  => 'heroicon-o-users',
            ],
            'training' => [
                'label' => __('railsky.settings.tabs.training'),
                'icon'  => 'heroicon-o-academic-cap',
            ],
            'exams' => [
                'label' => __('railsky.settings.tabs.exams'),
                'icon'  => 'heroicon-o-clipboard-document-check',
            ],
            'infrastructure' => [
                'label' => __('railsky.settings.tabs.infrastructure'),
                'icon'  => 'heroicon-o-building-office-2',
            ],
        ];

        $statusColors = [
            'complete'    => 'text-green-600 dark:text-green-400',
            'partial'     => 'text-yellow-600 dark:text-yellow-400',
            'incomplete'  => 'text-red-600 dark:text-red-400',
            'unavailable' => 'text-gray-400 dark:text-gray-600',
        ];

        $statusIcons = [
            'complete'    => '✓',
            'partial'     => '◑',
            'incomplete'  => '✗',
            'unavailable' => '—',
        ];

        $personnelSections = [
            'grunddaten'   => ['label' => 'Grunddaten',                'desc' => 'Funktionen, Qualifikationstypen und Feldkonfiguration'],
            'ueberwachung' => ['label' => 'Überwachung',               'desc' => 'Zyklen, Ereignisse und Ereignistypen für die Mitarbeiterüberwachung'],
            'ereignisse'   => ['label' => 'Ereignismanagement',        'desc' => 'Typen, Faktoren und Status für Sicherheitsereignisse (CSM ASLP)'],
            'sperrungen'   => ['label' => 'Sperrungen & Aktionspläne', 'desc' => 'Konfigurierbare Gründe und Aufgabentypen'],
            'behoerden'    => ['label' => 'Behördenmeldungen',         'desc' => 'Kontaktdaten und Fristen für Behördenmeldungen'],
        ];

        $trainingSections = [
            'inhalte'   => ['label' => 'Inhalte & Lerneinheiten', 'desc' => 'Ausbildungsinhaltstypen, Lerneinheitstypen und Berufserfahrungstypen'],
            'strecken'  => ['label' => 'Orte & Strecken',         'desc' => 'Ausbildungsstandorte und -strecken für Strecken- und Ortskenntnis'],
            'feedback'  => ['label' => 'Feedback & Organisation', 'desc' => 'Feedbackformulare und Ausbildungsmanager-Zuordnungen'],
        ];

        $infrastructureSections = [
            'streckennetz'   => ['label' => 'Streckennetz',         'desc' => 'Strecken, Abschnitte, Elementtypen und Eisenbahnunternehmen'],
            'fahrplan'       => ['label' => 'Fahrplan & Trassen',   'desc' => 'Fahrzeiten, Trassenpreise, Halttypen und Standortvorgaben'],
            'entgelte'       => ['label' => __('railsky.infrastructure.pricing.navigation_group'), 'desc' => __('railsky.infrastructure.pricing.settings_desc')],
            'inspektion'     => ['label' => 'Inspektion & Mängel',  'desc' => 'Prüfungszyklen und Mängelschweregradtypen'],
            'zlb'            => ['label' => 'Zugleitbetrieb (ZLB)', 'desc' => 'Zuglaufmeldungstypen und ZLB-Streckenkonfigurationen'],
            'schnittstellen' => ['label' => 'Trassenbestellungen',   'desc' => 'Fahrplan-Versand und Reservail-Integration'],
        ];

        if (! app(\App\Services\ModuleAccessService::class)->isFeatureEnabled('inf_timetable_management')) {
            unset($infrastructureSections['entgelte']);
        }
    @endphp

    {{-- Tab Bar --}}
    <div class="border-b border-gray-200 dark:border-gray-700 mb-6">
        <div class="flex flex-wrap gap-0 -mb-px overflow-x-auto">
            @foreach($visibleTabs as $tabKey)
                @php
                    $tab    = $tabConfig[$tabKey] ?? ['label' => $tabKey, 'icon' => 'heroicon-o-cog'];
                    $status = $tabStatuses[$tabKey] ?? 'complete';
                    $isActive = $this->activeTab === $tabKey;
                @endphp
                <button
                    wire:click="$set('activeTab', '{{ $tabKey }}')"
                    class="flex items-center gap-2 px-5 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap
                        {{ $isActive
                            ? 'border-primary-500 text-primary-600 dark:text-primary-400'
                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200' }}
                        {{ $status === 'unavailable' ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                    @if($status === 'unavailable') disabled @endif
                    title="{{ $status !== 'unavailable' ? '' : __('railsky.settings.status.unavailable') }}"
                >
                    <x-dynamic-component :component="$tab['icon']" class="w-4 h-4" />
                    <span>{{ $tab['label'] }}</span>
                    <span class="text-xs font-bold {{ $statusColors[$status] ?? '' }}"
                          title="{{ __('railsky.settings.status.' . $status, [], app()->getLocale()) }}">
                        {{ $statusIcons[$status] ?? '' }}
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Tab Content --}}
    <div>

        {{-- General Tab --}}
        @if($this->activeTab === 'general' && in_array('general', $visibleTabs))
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">{{ __('railsky.resources.tenant_user.navigation_label', [], app()->getLocale()) ?: 'Benutzer' }}</h3>
                        <a href="{{ route('filament.admin.resources.users.index') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Verwalten</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Benutzerkonten und Zugriffsrechte für diesen Mandanten verwalten.</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">Rollen & Berechtigungen</h3>
                        <a href="{{ route('filament.admin.resources.roles.index') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Verwalten</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Rollen definieren und Berechtigungen pro Rolle festlegen.</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">Design & Theme</h3>
                        <a href="{{ route('filament.admin.resources.design-themes.index') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Verwalten</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Farbschema, Logo und weitere Design-Einstellungen anpassen.</p>
                </div>


                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">Module & Features</h3>
                        <a href="{{ route('filament.admin.pages.module-settings') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Verwalten</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Personal- und Infrastrukturmodul sowie deren Zusatzfeatures aktivieren oder deaktivieren.</p>
                </div>

                @if (\App\Filament\Admin\Pages\SsoSettings::canAccess())
                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">{{ __('railsky.admin.sso.title') }}</h3>
                        <a href="{{ route('filament.admin.pages.sso-settings') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">{{ __('railsky.admin.sso.open') }}</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('railsky.admin.sso.card_description') }}</p>
                </div>
                @endif

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">Systemeinstellungen</h3>
                        <a href="{{ route('filament.admin.pages.tenant-settings') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Öffnen</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Kontaktdaten, Adresse und weitere allgemeine Mandanteneinstellungen.</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">Audit Log</h3>
                        <a href="{{ route('filament.admin.resources.audit-logs.index') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Anzeigen</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Unveränderliche Aufzeichnung aller Datenänderungen (DSGVO, ISO27001).</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">API-Dokumentation</h3>
                        <a href="{{ route('filament.admin.pages.api-documentation') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Öffnen</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Swagger/OpenAPI-Dokumentation für die Railsky REST-API.</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">API Key Management</h3>
                        <a href="{{ route('filament.admin.resources.api-keys.index') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Verwalten</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">API-Keys für den Zugriff auf die Railsky REST-API erstellen und verwalten.</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">Mobile App Setup</h3>
                        <a href="{{ route('filament.admin.pages.user-profile') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Öffnen</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">QR-Code zum Einrichten der Flutter-App für Ihr eigenes Benutzerkonto generieren.</p>
                </div>

                <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-medium text-gray-900 dark:text-white">{{ __('railsky.pages.about_system.title') }}</h3>
                        <a href="{{ route('filament.admin.pages.about') }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs">Öffnen</a>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Version, Lizenz, Drittkomponenten, Impressum und Update-Status.</p>
                </div>
            </div>
        @endif

        {{-- Divisions Tab --}}
        @if($this->activeTab === 'divisions' && in_array('divisions', $visibleTabs))
            <div class="space-y-6">
                @livewire('settings.operational-divisions-table')
                @livewire('settings.deployment-locations-table')
            </div>
        @endif

        {{-- Personnel Tab — left sub-nav + content --}}
        @if($this->activeTab === 'personnel' && in_array('personnel', $visibleTabs))
            @php $activeSection = $this->activeSections['personnel'] ?? 'grunddaten'; @endphp
            <div class="flex gap-6">
                <nav class="w-52 flex-shrink-0 self-start sticky top-4">
                    <ul class="space-y-0.5">
                        @foreach($personnelSections as $sectionKey => $section)
                            <li>
                                <button
                                    type="button"
                                    wire:click="setSection('personnel', '{{ $sectionKey }}')"
                                    class="w-full text-left px-3 py-2.5 text-sm transition-colors rounded-r-lg
                                        {{ $activeSection === $sectionKey
                                            ? 'border-l-2 border-primary-500 bg-primary-50 dark:bg-primary-950/30 text-primary-700 dark:text-primary-300 font-medium'
                                            : 'border-l-2 border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-200' }}"
                                >
                                    {{ $section['label'] }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex-1 min-w-0">
                    @php $info = $personnelSections[$activeSection] ?? null; @endphp
                    @if($info)
                        <div class="mb-5">
                            <h3 class="text-base font-semibold text-gray-700 dark:text-gray-300">{{ $info['label'] }}</h3>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $info['desc'] }}</p>
                        </div>
                    @endif

                    @if($activeSection === 'grunddaten')
                        <div class="space-y-6">
                            @livewire('settings.employee-functions-table')
                            @livewire('settings.qualification-types-table')
                            @livewire('settings.medical-examination-types-table')
                            @livewire('settings.employee-field-requirements-table')
                        </div>
                    @elseif($activeSection === 'ueberwachung')
                        <div class="space-y-6">
                            @livewire('settings.monitoring-cycles-table')
                            @livewire('settings.monitoring-event-types-table')
                            @livewire('settings.monitoring-events-table')
                        </div>
                    @elseif($activeSection === 'ereignisse')
                        <div class="space-y-6">
                            @livewire('settings.event-types-table')
                            @livewire('settings.event-factors-table')
                            @livewire('settings.event-statuses-table')
                        </div>
                    @elseif($activeSection === 'sperrungen')
                        <div class="space-y-6">
                            @livewire('settings.suspension-reasons-table')
                            @livewire('settings.action-plan-task-types-table')
                        </div>
                    @elseif($activeSection === 'behoerden')
                        <div class="space-y-6">
                            @livewire('settings.authority-report-settings-table')
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Training Tab — left sub-nav + content --}}
        @if($this->activeTab === 'training' && in_array('training', $visibleTabs))
            @php $activeSection = $this->activeSections['training'] ?? 'inhalte'; @endphp
            <div class="flex gap-6">
                <nav class="w-52 flex-shrink-0 self-start sticky top-4">
                    <ul class="space-y-0.5">
                        @foreach($trainingSections as $sectionKey => $section)
                            <li>
                                <button
                                    type="button"
                                    wire:click="setSection('training', '{{ $sectionKey }}')"
                                    class="w-full text-left px-3 py-2.5 text-sm transition-colors rounded-r-lg
                                        {{ $activeSection === $sectionKey
                                            ? 'border-l-2 border-primary-500 bg-primary-50 dark:bg-primary-950/30 text-primary-700 dark:text-primary-300 font-medium'
                                            : 'border-l-2 border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-200' }}"
                                >
                                    {{ $section['label'] }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex-1 min-w-0">
                    @php $info = $trainingSections[$activeSection] ?? null; @endphp
                    @if($info)
                        <div class="mb-5">
                            <h3 class="text-base font-semibold text-gray-700 dark:text-gray-300">{{ $info['label'] }}</h3>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $info['desc'] }}</p>
                        </div>
                    @endif

                    @if($activeSection === 'inhalte')
                        <div class="space-y-6">
                            @livewire('settings.training-content-types-table')
                            @livewire('settings.learning-unit-types-table')
                            @livewire('settings.professional-experience-types-table')
                        </div>
                    @elseif($activeSection === 'strecken')
                        <div class="space-y-6">
                            @livewire('settings.training-locations-table')
                            @livewire('settings.training-routes-table')
                        </div>
                    @elseif($activeSection === 'feedback')
                        <div class="space-y-6">
                            @livewire('settings.training-feedback-forms-table')
                            @livewire('settings.training-manager-function-assignments-table')
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Exams Tab --}}
        @if($this->activeTab === 'exams' && in_array('exams', $visibleTabs))
            <div class="space-y-6">
                @livewire('settings.exam-types-table')
                @livewire('settings.exam-assessments-table')
                @livewire('settings.exam-certificates-table')
            </div>
        @endif

        {{-- Infrastructure Tab — left sub-nav + content --}}
        @if($this->activeTab === 'infrastructure' && in_array('infrastructure', $visibleTabs))
            @php $activeSection = $this->activeSections['infrastructure'] ?? 'streckennetz'; @endphp
            <div class="flex gap-6">
                <nav class="w-52 flex-shrink-0 self-start sticky top-4">
                    <ul class="space-y-0.5">
                        @foreach($infrastructureSections as $sectionKey => $section)
                            <li>
                                <button
                                    type="button"
                                    wire:click="setSection('infrastructure', '{{ $sectionKey }}')"
                                    class="w-full text-left px-3 py-2.5 text-sm transition-colors rounded-r-lg
                                        {{ $activeSection === $sectionKey
                                            ? 'border-l-2 border-primary-500 bg-primary-50 dark:bg-primary-950/30 text-primary-700 dark:text-primary-300 font-medium'
                                            : 'border-l-2 border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-200' }}"
                                >
                                    {{ $section['label'] }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex-1 min-w-0">
                    @php $info = $infrastructureSections[$activeSection] ?? null; @endphp
                    @if($info)
                        <div class="mb-5">
                            <h3 class="text-base font-semibold text-gray-700 dark:text-gray-300">{{ $info['label'] }}</h3>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $info['desc'] }}</p>
                        </div>
                    @endif

                    @if($activeSection === 'streckennetz')
                        <div class="space-y-6">
                            @livewire('settings.inf-lines-table')
                            @livewire('settings.inf-line-sections-table')
                            @livewire('settings.inf-element-types-table')
                            @livewire('settings.inf-railway-operators-table')
                        </div>
                    @elseif($activeSection === 'fahrplan')
                        <div class="space-y-6">
                            @livewire('settings.inf-stop-types-table')
                            @livewire('settings.inf-travel-times-table')
                            @livewire('settings.inf-timetable-prices-table')
                            @livewire('settings.inf-timetable-stop-defaults-table')
                            @livewire('settings.inf-timetable-location-messages-table')
                        </div>
                    @elseif($activeSection === 'entgelte')
                        <div class="space-y-6">
                            <div class="flex justify-end">
                                <a href="{{ \App\Filament\Admin\Pages\PriceSheetPage::getUrl() }}" class="fi-btn fi-btn-size-sm fi-color-primary fi-btn-color-primary text-xs px-3 py-2">
                                    {{ __('railsky.infrastructure.pricing.price_sheet.label') }}
                                </a>
                            </div>
                            @livewire('settings.inf-tariffs-table')
                            @livewire('settings.inf-distance-price-bands-table')
                            @livewire('settings.inf-distance-matrix')
                            @livewire('settings.inf-discounts-table')
                            @livewire('settings.inf-change-fee-rules-table')
                        </div>
                    @elseif($activeSection === 'inspektion')
                        <div class="space-y-6">
                            @livewire('settings.inf-inspection-cycles-table')
                            @livewire('settings.inf-defect-severity-types-table')
                        </div>
                    @elseif($activeSection === 'zlb')
                        <div class="space-y-6">
                            @livewire('settings.zlb-configurations-table')
                            @livewire('settings.inf-zuglaufmeldung-types-table')
                            @if(config('railsky-addons.infra_ext1') && \App\Models\Settings::current()->hasFeature('inf_train_control_ext1'))
                                @livewire('settings.infra-ext1-reasons')
                                @livewire('settings.infra-ext1-sms')
                            @endif
                        </div>
                    @elseif($activeSection === 'schnittstellen')
                        <div class="space-y-6">
                            @livewire('settings.timetable-recipients-settings-form')
                            @livewire('settings.reservail-settings-form')
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
