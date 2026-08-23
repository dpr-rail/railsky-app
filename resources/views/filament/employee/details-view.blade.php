@php
    $record = $getRecord();
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Persönliche Daten -->
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    {{ __('railsky.labels.personal_data') }}
                </h3>
                <dl class="space-y-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.employee_number') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100 font-semibold">{{ $record->employee_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.first_name') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->first_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.last_name') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->last_name }}</dd>
                    </div>
                    @if($record->title)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.title') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->title }}</dd>
                    </div>
                    @endif
                    @if($record->birth_date)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.birth_date') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->birth_date->format('d.m.Y') }}</dd>
                    </div>
                    @endif
                    @if($record->birth_place)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.birth_place') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->birth_place }}</dd>
                    </div>
                    @endif
                    @if($record->nationality)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.nationality') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->nationality->name }}</dd>
                    </div>
                    @endif
                    @if($record->gender)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.gender') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->gender }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        <!-- Kontaktdaten -->
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    {{ __('railsky.labels.contact_data') }}
                </h3>
                <dl class="space-y-3">
                    @if($record->email)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.email') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">
                            <a href="mailto:{{ $record->email }}" class="text-blue-600 hover:text-blue-800">{{ $record->email }}</a>
                        </dd>
                    </div>
                    @endif
                    @if($record->phone)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.phone') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->phone }}</dd>
                    </div>
                    @endif
                    @if($record->mobile)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.mobile') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->mobile }}</dd>
                    </div>
                    @endif
                    @if($record->emergency_contact)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.emergency_contact') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->emergency_contact }}</dd>
                    </div>
                    @endif
                    @if($record->emergency_phone)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.emergency_phone') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->emergency_phone }}</dd>
                    </div>
                    @endif
                    @if($record->street || $record->postal_code || $record->city)
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.address') }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100">
                            @if($record->street){{ $record->street }}@if($record->house_number) {{ $record->house_number }}@endif<br>@endif
                            @if($record->postal_code){{ $record->postal_code }} @endif{{ $record->city }}
                        </dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>

    <!-- Beschäftigungsdaten -->
    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                {{ __('railsky.labels.employment_data') }}
            </h3>
            <dl class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @if($record->department)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.department') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->department }}</dd>
                </div>
                @endif
                @if($record->position)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.position') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->position }}</dd>
                </div>
                @endif
                @if($record->entry_date)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.entry_date') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->entry_date->format('d.m.Y') }}</dd>
                </div>
                @endif
                @if($record->exit_date)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.exit_date') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->exit_date->format('d.m.Y') }}</dd>
                </div>
                @endif
                @if($record->employment_type)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.employment_type') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->employment_type }}</dd>
                </div>
                @endif
                @if($record->contract_type)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.contract_type') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->contract_type }}</dd>
                </div>
                @endif
                @if($record->weekly_hours)
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.weekly_hours') }}</dt>
                    <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $record->weekly_hours }} h</dd>
                </div>
                @endif
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('railsky.labels.status') }}</dt>
                    <dd class="text-sm">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                            @if($record->status === 'active') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                            @elseif($record->status === 'inactive') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                            @elseif($record->status === 'suspended') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                            @else bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200
                            @endif">
                            {{ ucfirst($record->status) }}
                        </span>
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</div>