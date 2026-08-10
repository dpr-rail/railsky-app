<x-filament-panels::page>
    @php
        $viewData = $this->getViewData();
    @endphp

    <link rel="stylesheet" type="text/css" href="{{ l5_swagger_asset('authentication', 'swagger-ui.css') }}" media="all">
    <style id="swagger-scoped-styles">
        /* Container */
        .swagger-container {
            min-height: 600px;
        }

        /* Hide Swagger topbar */
        .swagger-ui .topbar {
            display: none !important;
        }

        /* Swagger UI tweaks */
        .swagger-ui {
            font-family: inherit;
            font-size: 14px;
        }

        .swagger-ui .info {
            margin: 20px 0;
        }

        .swagger-ui .scheme-container {
            margin: 0 0 20px;
        }

        .swagger-ui .wrapper {
            padding: 0;
        }

        /* FIX: Reset SVG sizes for icons OUTSIDE .swagger-ui */
        svg:not(.swagger-ui svg) {
            width: 1.25rem !important; /* w-5 */
            height: 1.25rem !important; /* h-5 */
        }

        /* Specific size overrides for different icon sizes */
        .w-4 svg, svg.w-4 {
            width: 1rem !important;
            height: 1rem !important;
        }

        .w-5 svg, svg.w-5 {
            width: 1.25rem !important;
            height: 1.25rem !important;
        }

        .w-6 svg, svg.w-6 {
            width: 1.5rem !important;
            height: 1.5rem !important;
        }

        .w-8 svg, svg.w-8 {
            width: 2rem !important;
            height: 2rem !important;
        }

        /* Re-apply critical Tailwind styles with !important */
        .mb-6 { margin-bottom: 1.5rem !important; }
        .mb-3 { margin-bottom: 0.75rem !important; }
        .space-y-4 > * + * { margin-top: 1rem !important; }

        .p-4 { padding: 1rem !important; }
        .p-6 { padding: 1.5rem !important; }

        .rounded-lg { border-radius: 0.5rem !important; }
        .border { border-width: 1px !important; border-style: solid !important; }

        .bg-blue-50 { background-color: #eff6ff !important; }
        .bg-green-50 { background-color: #f0fdf4 !important; }
        .bg-purple-50 { background-color: #faf5ff !important; }
        .bg-yellow-50 { background-color: #fefce8 !important; }
        .bg-gray-50 { background-color: #f9fafb !important; }
        .bg-white { background-color: #ffffff !important; }

        /* Dark mode backgrounds */
        .dark .dark\:bg-blue-900\/20 { background-color: rgba(30, 58, 138, 0.2) !important; }
        .dark .dark\:bg-green-900\/20 { background-color: rgba(20, 83, 45, 0.2) !important; }
        .dark .dark\:bg-purple-900\/20 { background-color: rgba(88, 28, 135, 0.2) !important; }
        .dark .dark\:bg-yellow-900\/20 { background-color: rgba(113, 63, 18, 0.2) !important; }
        .dark .dark\:bg-gray-800\/50 { background-color: rgba(31, 41, 55, 0.5) !important; }
        .dark .dark\:bg-gray-800 { background-color: #1f2937 !important; }
        .dark .dark\:bg-gray-700 { background-color: #374151 !important; }

        .border-blue-200 { border-color: #bfdbfe !important; }
        .border-green-200 { border-color: #bbf7d0 !important; }
        .border-purple-200 { border-color: #e9d5ff !important; }
        .border-yellow-200 { border-color: #fef08a !important; }
        .border-yellow-300 { border-color: #fde047 !important; }
        .border-gray-200 { border-color: #e5e7eb !important; }
        .border-gray-700 { border-color: #374151 !important; }

        /* Dark mode borders */
        .dark .dark\:border-blue-800 { border-color: #1e40af !important; }
        .dark .dark\:border-green-800 { border-color: #166534 !important; }
        .dark .dark\:border-purple-800 { border-color: #6b21a8 !important; }
        .dark .dark\:border-yellow-800 { border-color: #854d0e !important; }
        .dark .dark\:border-yellow-700 { border-color: #a16207 !important; }
        .dark .dark\:border-gray-700 { border-color: #374151 !important; }
        .dark .dark\:border-gray-800 { border-color: #1f2937 !important; }

        .text-gray-600 { color: #4b5563 !important; }
        .text-gray-500 { color: #6b7280 !important; }
        .text-gray-400 { color: #9ca3af !important; }
        .text-gray-900 { color: #111827 !important; }
        .text-blue-900 { color: #1e3a8a !important; }
        .text-blue-700 { color: #1d4ed8 !important; }
        .text-blue-600 { color: #2563eb !important; }
        .text-green-900 { color: #14532d !important; }
        .text-green-700 { color: #15803d !important; }
        .text-green-600 { color: #16a34a !important; }
        .text-purple-900 { color: #581c87 !important; }
        .text-purple-700 { color: #7e22ce !important; }
        .text-purple-600 { color: #9333ea !important; }
        .text-yellow-900 { color: #713f12 !important; }
        .text-yellow-700 { color: #a16207 !important; }
        .text-yellow-600 { color: #ca8a04 !important; }

        /* Dark mode text colors */
        .dark .dark\:text-gray-400 { color: #9ca3af !important; }
        .dark .dark\:text-gray-100 { color: #f3f4f6 !important; }
        .dark .dark\:text-blue-100 { color: #dbeafe !important; }
        .dark .dark\:text-blue-300 { color: #93c5fd !important; }
        .dark .dark\:text-blue-400 { color: #60a5fa !important; }
        .dark .dark\:text-green-100 { color: #dcfce7 !important; }
        .dark .dark\:text-green-300 { color: #86efac !important; }
        .dark .dark\:text-green-400 { color: #4ade80 !important; }
        .dark .dark\:text-purple-100 { color: #f3e8ff !important; }
        .dark .dark\:text-purple-300 { color: #d8b4fe !important; }
        .dark .dark\:text-purple-400 { color: #c084fc !important; }
        .dark .dark\:text-yellow-100 { color: #fef9c3 !important; }
        .dark .dark\:text-yellow-300 { color: #fde047 !important; }
        .dark .dark\:text-yellow-400 { color: #facc15 !important; }

        .text-lg { font-size: 1.125rem !important; line-height: 1.75rem !important; }
        .text-sm { font-size: 0.875rem !important; line-height: 1.25rem !important; }
        .text-xs { font-size: 0.75rem !important; line-height: 1rem !important; }

        .font-semibold { font-weight: 600 !important; }
        .font-medium { font-weight: 500 !important; }

        .flex { display: flex !important; }
        .inline-flex { display: inline-flex !important; }
        .items-center { align-items: center !important; }
        .items-start { align-items: flex-start !important; }
        .gap-2 { gap: 0.5rem !important; }
        .gap-3 { gap: 0.75rem !important; }
        .gap-4 { gap: 1rem !important; }

        .grid { display: grid !important; }
        .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)) !important; }
        .gap-4 { gap: 1rem !important; }

        @media (min-width: 768px) {
            .md\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
        }

        /* Ensure grid items have proper background */
        .grid > a,
        .grid > div {
            background-color: inherit !important;
        }

        .overflow-hidden { overflow: hidden !important; }
        .flex-shrink-0 { flex-shrink: 0 !important; }
        .flex-1 { flex: 1 1 0% !important; }

        a { text-decoration: none !important; }
        .hover\:shadow-md:hover {
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1) !important;
        }

        .hover\:bg-purple-100:hover {
            background-color: #f3e8ff !important;
        }

        .dark .dark\:hover\:bg-purple-800:hover {
            background-color: #6b21a8 !important;
        }

        .transition { transition-property: all !important; transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1) !important; transition-duration: 150ms !important; }

        .cursor-pointer { cursor: pointer !important; }

        .ring-2 { box-shadow: 0 0 0 2px currentColor !important; }
        .ring-purple-500 { --tw-ring-color: #a855f7 !important; box-shadow: 0 0 0 2px #a855f7 !important; }
    </style>

    {{-- Header Info --}}
    <div class="mb-6 space-y-4">
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 class="text-sm font-medium text-blue-900 dark:text-blue-100">
                        {{ __('railsky.pages.api_documentation.intro_title') }}
                    </h3>
                    <p class="mt-1 text-sm text-blue-700 dark:text-blue-300">
                        {{ __('railsky.pages.api_documentation.intro_description') }}
                    </p>
                </div>
            </div>
        </div>

        {{-- API Key Status --}}
        @if(!$viewData['has_api_key'])
            <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0">
                        <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-medium text-yellow-900 dark:text-yellow-100">
                            {{ __('railsky.pages.api_documentation.no_key_title') }}
                        </h3>
                        <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-300">
                            {{ __('railsky.pages.api_documentation.no_key_description') }}
                        </p>
                        <div class="mt-3">
                            <a href="/api-keys"
                               class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-yellow-900 bg-yellow-100 hover:bg-yellow-200 dark:bg-yellow-800 dark:hover:bg-yellow-700 dark:text-yellow-100 rounded-md transition">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                </svg>
                                {{ __('railsky.pages.api_documentation.create_api_key') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Quick Links --}}
    <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="/api-keys"
           class="flex items-center gap-3 p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:shadow-md transition">
            <div class="flex-shrink-0">
                <svg class="w-8 h-8 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('railsky.pages.api_documentation.quick_links.api_keys_title') }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('railsky.pages.api_documentation.quick_links.api_keys_subtitle') }}</p>
            </div>
        </a>

        <a href="{{ route('filament.admin.pages.module-settings') }}"
           class="flex items-center gap-3 p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:shadow-md transition">
            <div class="flex-shrink-0">
                <svg class="w-8 h-8 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('railsky.pages.api_documentation.quick_links.modules_title') }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('railsky.pages.api_documentation.quick_links.modules_subtitle') }}</p>
            </div>
        </a>

        <div class="flex items-center gap-3 p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg">
            <div class="flex-shrink-0">
                <svg class="w-8 h-8 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('railsky.pages.api_documentation.quick_links.rate_limit_title') }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('railsky.pages.api_documentation.quick_links.rate_limit_value') }}</p>
            </div>
        </div>
    </div>

    {{-- Authentication API Documentation --}}
    <div class="mb-6">
        <h2 class="text-lg font-semibold mb-3 flex items-center gap-2">
            <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            {{ __('railsky.pages.api_documentation.auth_section_title') }}
        </h2>

        {{-- Authentication Methods Info --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            {{-- Method 1: User Login --}}
            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-100 mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    {{ __('railsky.pages.api_documentation.method_login.title') }}
                </h3>
                <p class="text-xs text-blue-700 dark:text-blue-300 mb-2">
                    {{ __('railsky.pages.api_documentation.method_login.subtitle') }}
                </p>
                <ul class="text-xs text-blue-600 dark:text-blue-400 space-y-1 ml-4 list-disc">
                    @foreach (__('railsky.pages.api_documentation.method_login.points') as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Method 2: API Key --}}
            <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
                <h3 class="text-sm font-semibold text-green-900 dark:text-green-100 mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                    {{ __('railsky.pages.api_documentation.method_key.title') }}
                </h3>
                <p class="text-xs text-green-700 dark:text-green-300 mb-2">
                    {{ __('railsky.pages.api_documentation.method_key.subtitle') }}
                </p>
                <ul class="text-xs text-green-600 dark:text-green-400 space-y-1 ml-4 list-disc">
                    @foreach (__('railsky.pages.api_documentation.method_key.points') as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Quick Copy Credentials --}}
        @if(auth()->user())
        <div class="bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-lg p-4 mb-4">
            <h3 class="text-sm font-semibold text-purple-900 dark:text-purple-100 mb-2 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                {{ __('railsky.pages.api_documentation.credentials_title') }}
            </h3>
            <div class="grid grid-cols-1 gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs text-purple-700 dark:text-purple-300 w-24">{{ __('railsky.pages.api_documentation.credentials_email_label') }}</span>
                    <code class="flex-1 bg-white dark:bg-gray-700 px-3 py-1.5 rounded text-xs text-purple-900 dark:text-purple-100 font-mono cursor-pointer hover:bg-purple-100 dark:hover:bg-purple-800 transition"
                          onclick="navigator.clipboard.writeText('{{ auth()->user()->email }}'); this.classList.add('ring-2', 'ring-purple-500'); setTimeout(() => this.classList.remove('ring-2', 'ring-purple-500'), 500);"
                          title="Click to copy">
                        {{ auth()->user()->email }}
                    </code>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-purple-700 dark:text-purple-300 w-24">{{ __('railsky.pages.api_documentation.credentials_device_label') }}</span>
                    <code class="flex-1 bg-white dark:bg-gray-700 px-3 py-1.5 rounded text-xs text-purple-900 dark:text-purple-100 font-mono cursor-pointer hover:bg-purple-100 dark:hover:bg-purple-800 transition"
                          onclick="navigator.clipboard.writeText('Swagger UI'); this.classList.add('ring-2', 'ring-purple-500'); setTimeout(() => this.classList.remove('ring-2', 'ring-purple-500'), 500);"
                          title="Click to copy">
                        Swagger UI
                    </code>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-purple-700 dark:text-purple-300 w-24">{{ __('railsky.pages.api_documentation.credentials_password_label') }}</span>
                    <span class="flex-1 bg-white dark:bg-gray-700 px-3 py-1.5 rounded text-xs text-purple-500 dark:text-purple-400 font-mono italic">
                        {{ __('railsky.pages.api_documentation.credentials_password_hint') }}
                    </span>
                </div>
            </div>
            <p class="text-xs text-purple-600 dark:text-purple-400 mt-2 italic">
                {{ __('railsky.pages.api_documentation.credentials_hint') }}
            </p>
        </div>
        @endif

        {{-- Instructions --}}
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4 mb-4">
            <h3 class="text-sm font-medium text-yellow-900 dark:text-yellow-100 mb-2">
                {{ __('railsky.pages.api_documentation.steps_title') }}
            </h3>
            <ol class="text-sm text-yellow-700 dark:text-yellow-300 space-y-2 ml-4 list-decimal">
                <li>{!! __('railsky.pages.api_documentation.steps.step1') !!}</li>
                <li>{!! __('railsky.pages.api_documentation.steps.step2') !!} @if(auth()->user())<span class="text-xs">{{ __('railsky.pages.api_documentation.steps.step2_hint') }}</span>@endif</li>
                <li>{!! __('railsky.pages.api_documentation.steps.step3') !!}</li>
                <li>{!! __('railsky.pages.api_documentation.steps.step4') !!}</li>
                <li>{!! __('railsky.pages.api_documentation.steps.step5') !!}</li>
                <li>{!! __('railsky.pages.api_documentation.steps.step6') !!}<br>
                    <span class="text-xs italic">{{ __('railsky.pages.api_documentation.steps.step6_hint') }}</span>
                </li>
                <li>{!! __('railsky.pages.api_documentation.steps.step7') !!}</li>
                <li>{{ __('railsky.pages.api_documentation.steps.step8') }}</li>
            </ol>
            <div class="mt-3 p-3 bg-white dark:bg-gray-700 rounded border border-yellow-300 dark:border-yellow-700">
                <p class="text-xs text-yellow-900 dark:text-yellow-100 font-semibold mb-1">{{ __('railsky.pages.api_documentation.alternative_title') }}</p>
                <p class="text-xs text-yellow-700 dark:text-yellow-300">
                    {{ __('railsky.pages.api_documentation.alternative_description') }}
                </p>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden p-4 swagger-container">
            <div id="swagger-ui-auth"></div>
        </div>
    </div>

    {{-- Personnel Management API Documentation --}}
    @if($viewData['can_access_personnel'])
        <div class="mb-6">
            <h2 class="text-lg font-semibold mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                {{ __('railsky.pages.api_documentation.personnel_section_title') }}
            </h2>
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden p-4 swagger-container">
                <div id="swagger-ui-personnel"></div>
            </div>
        </div>
    @else
        <div class="mb-6 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">
                        {{ __('railsky.pages.api_documentation.personnel_disabled_title') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('railsky.pages.api_documentation.personnel_disabled_description') }}
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('filament.admin.pages.module-settings') }}"
                           class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-md transition">
                            {{ __('railsky.pages.api_documentation.manage_modules') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Infrastructure Management API Documentation --}}
    @if($viewData['can_access_infrastructure'])
        <div class="mb-6">
            <h2 class="text-lg font-semibold mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                {{ __('railsky.pages.api_documentation.infrastructure_section_title') }}
            </h2>
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden p-4 swagger-container">
                <div id="swagger-ui-infrastructure"></div>
            </div>
        </div>
    @endif

    {{-- Footer Note --}}
    <div class="mt-6 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-lg p-4">
        <p class="text-xs text-gray-500 dark:text-gray-400">
            {!! __('railsky.pages.api_documentation.footer_note') !!}
        </p>
    </div>

    {{-- Load Swagger UI JavaScript --}}
    <script src="{{ l5_swagger_asset('authentication', 'swagger-ui-bundle.js') }}"></script>
    <script src="{{ l5_swagger_asset('authentication', 'swagger-ui-standalone-preset.js') }}"></script>
    <script>
        window.onload = function() {
            // Authentication API Swagger UI
            const authUi = SwaggerUIBundle({
                dom_id: '#swagger-ui-auth',
                url: '{{ asset('api-docs/authentication-docs.json') }}',
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                layout: "BaseLayout",
                deepLinking: true,
                filter: true,
                persistAuthorization: true,
                // Override servers to use current tenant domain
                servers: [
                    {
                        url: '{{ url('/') }}',
                        description: '{{ __('railsky.pages.api_documentation.current_server_label') }} ({{ request()->getHost() }})'
                    }
                ],
                requestInterceptor: function(request) {
                    request.headers['X-CSRF-TOKEN'] = '{{ csrf_token() }}';
                    return request;
                }
            });

            window.authUi = authUi;

            @if($viewData['can_access_personnel'])
            // Personnel API Swagger UI
            const personnelUi = SwaggerUIBundle({
                dom_id: '#swagger-ui-personnel',
                url: '{{ asset('api-docs/personnel-docs.json') }}',
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                layout: "BaseLayout",
                deepLinking: true,
                filter: true,
                persistAuthorization: true,
                // Override servers to use current tenant domain
                servers: [
                    {
                        url: '{{ url('/') }}',
                        description: '{{ __('railsky.pages.api_documentation.current_server_label') }} ({{ request()->getHost() }})'
                    }
                ],
                requestInterceptor: function(request) {
                    request.headers['X-CSRF-TOKEN'] = '{{ csrf_token() }}';
                    return request;
                }
            });

            window.personnelUi = personnelUi;
            @endif

            @if($viewData['can_access_infrastructure'])
            // Infrastructure API Swagger UI
            const infrastructureUi = SwaggerUIBundle({
                dom_id: '#swagger-ui-infrastructure',
                url: '{{ asset('api-docs/infrastructure-docs.json') }}',
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                layout: "BaseLayout",
                deepLinking: true,
                filter: true,
                persistAuthorization: true,
                // Override servers to use current tenant domain
                servers: [
                    {
                        url: '{{ url('/') }}',
                        description: '{{ __('railsky.pages.api_documentation.current_server_label') }} ({{ request()->getHost() }})'
                    }
                ],
                requestInterceptor: function(request) {
                    request.headers['X-CSRF-TOKEN'] = '{{ csrf_token() }}';
                    return request;
                }
            });

            window.infrastructureUi = infrastructureUi;
            @endif
        }
    </script>
</x-filament-panels::page>
