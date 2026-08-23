@if($hasNoActiveFunction)
    <div style="display: flex; align-items: start; gap: 12px; border-radius: 8px; padding: 16px; background-color: rgb(255 251 235); border: 1px solid rgb(251 191 36); color: rgb(146 64 14); margin-bottom: 16px;">
        <div style="font-size: 14px;">{{ __('railsky.messages.no_active_function_assigned') }}</div>
    </div>
@endif

<div style="display: flex; flex-direction: column; gap: 16px;">
    @include('filament.employee.partials.simple-table', [
        'category' => null,
        'title' => __('railsky.tabs.employee.language_skills'),
        'items' => $languageSkills,
        'columns' => [
            __('railsky.labels.language') => fn ($l) => $l->language,
            __('railsky.labels.language_level') => fn ($l) => $l->level,
            __('railsky.labels.certificate_number') => fn ($l) => $l->certificate ?? __('railsky.labels.not_available'),
        ],
        'statusResolver' => null,
        'emptyMessage' => __('railsky.messages.no_language_skills'),
        'readonly' => true,
        'employeeId' => null,
        'functionAssignmentId' => null,
    ])

    @foreach($sections as $category => $items)
        @include('filament.employee.partials.simple-table', [
            'category' => $category,
            'title' => ($categoryLabel)($category),
            'items' => $items,
            'columns' => ($categoryColumns)($category),
            'statusResolver' => fn ($item) => ($categoryStatus)($category, $item),
            'emptyMessage' => __('railsky.messages.no_entries_yet'),
            'readonly' => false,
            'employeeId' => $employeeId,
            'functionAssignmentId' => $functionAssignmentId,
        ])
    @endforeach

    @include('filament.employee.partials.simple-table', [
        'category' => 'security_event',
        'title' => __('railsky.tabs.employee.security_events'),
        'items' => $securityEvents,
        'columns' => [
            __('railsky.labels.title') => fn ($e) => $e->title,
            __('railsky.labels.occurrence_date') => fn ($e) => $e->occurrence_date?->format('d.m.Y') ?? __('railsky.labels.not_available'),
        ],
        'statusResolver' => null,
        'emptyMessage' => __('railsky.messages.no_entries_yet'),
        'readonly' => false,
        'employeeId' => $employeeId,
        // No single active function here (that's the point of the "Allgemein" tab) — Add still
        // redirects to SecurityEventResource, just without a function pre-filled.
        'functionAssignmentId' => null,
    ])
</div>
