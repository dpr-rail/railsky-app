{{--
    Generic record table used by the function-tab sub-menu sections and the general tab.

    Props:
    - string $category                 key into EmployeeOverview::CATEGORY_RESOURCES (or
                                        'security_event' for the read-only exception)
    - string $title
    - \Illuminate\Support\Collection $items
    - array<string, \Closure> $columns   header label => fn ($item) => cell content
    - ?\Closure $statusResolver          fn ($item) => 'ok'|'warning'|'expired'|'missing'|'blocked', or null to skip the column
    - string $emptyMessage
    - bool $readonly                     when true: no add/edit/delete actions (security events)
    - ?int $employeeId                   passed to the "add" action, null when readonly
    - ?int $functionAssignmentId         passed to the "add" action for function-scoped categories
--}}
@php
    $readonly = $readonly ?? false;
    $palette = \App\Filament\Admin\Resources\EmployeeResource\Pages\EmployeeOverview::STATUS_PALETTE;
    $statusLabels = [
        'ok' => __('railsky.labels.status_ok'),
        'pending' => __('railsky.labels.status_pending'),
        'warning' => __('railsky.labels.status_warning'),
        'expired' => __('railsky.labels.status_expired'),
        'missing' => __('railsky.labels.status_missing'),
        'blocked' => __('railsky.labels.status_blocked'),
    ];
    // Same HasModuleAccess gate (module/feature switch + Spatie "{action}_{code}" permission)
    // the modal actions enforce server-side — hidden here too so a user without the matching
    // role/permission never sees a control they can't actually use.
    $resourceClass = $category ? \App\Filament\Admin\Resources\EmployeeResource\Pages\EmployeeOverview::categoryResourceClass($category) : null;
    // security_event isn't in CATEGORY_RESOURCES (see categoryResourceClass()) — it's gated
    // against SecurityEventResource directly instead, and its add/edit are redirects rather than
    // modals (its form is a multi-person repeater, not reducible to one employee's record).
    $isSecurityEvent = $category === 'security_event';
    $canCreate = ! $readonly && ($isSecurityEvent
        ? \App\Filament\Admin\Resources\SecurityEventResource::canCreate()
        : ($resourceClass && $resourceClass::canCreate()));
@endphp

<div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235);">
    <div style="padding: 12px 24px; border-bottom: 1px solid rgb(229 231 235); display: flex; align-items: center; justify-content: space-between; gap: 8px;">
        <h3 style="font-size: 16px; font-weight: 600; color: rgb(17 24 39);">{{ $title }}</h3>

        @if($canCreate && $isSecurityEvent)
            <a
                href="{{ \App\Filament\Admin\Resources\SecurityEventResource::getUrl('create', array_filter([
                    'employee_id' => $employeeId,
                    'employee_function_assignment_id' => $functionAssignmentId,
                ])) }}"
                style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; font-size: 13px; font-weight: 500; color: white; background-color: rgb(37 99 235); border-radius: 6px; text-decoration: none;"
            >
                + {{ __('railsky.actions.add') }}
            </a>
        @elseif($canCreate)
            <button
                type="button"
                wire:click="openAddRecordModal('{{ $category }}', {{ $employeeId }}, {{ $functionAssignmentId ?? 'null' }})"
                style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; font-size: 13px; font-weight: 500; color: white; background-color: rgb(37 99 235); border-radius: 6px; border: none; cursor: pointer;"
            >
                + {{ __('railsky.actions.add') }}
            </button>
        @endif
    </div>

    @if($items->isNotEmpty())
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: rgb(249 250 251); border-bottom: 1px solid rgb(229 231 235);">
                    <tr>
                        @if(! $readonly)
                            {{-- Actions lead the row (not trail it) — shown even if this particular
                                 user can only edit or only delete; per-row buttons below decide
                                 individually via canEdit()/canDelete(). --}}
                            <th style="padding: 10px 24px;"></th>
                        @endif
                        @foreach(array_keys($columns) as $header)
                            <th style="padding: 10px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                                {{ $header }}
                            </th>
                        @endforeach
                        @if($statusResolver)
                            <th style="padding: 10px 24px; text-align: left; font-size: 12px; font-weight: 500; color: rgb(107 114 128); text-transform: uppercase; letter-spacing: 0.05em;">
                                {{ __('railsky.fields.status') }}
                            </th>
                        @endif
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @foreach($items as $item)
                        <tr style="border-bottom: 1px solid rgb(229 231 235);">
                            @if(! $readonly)
                                @php
                                    // Same HasModuleAccess::canEdit()/canDelete() the modal actions themselves
                                    // enforce server-side (Action::authorize()) — computed per row since the
                                    // Resource signature takes the record, even though this trait's result
                                    // doesn't currently vary per-record.
                                    $canEditItem = $isSecurityEvent
                                        ? \App\Filament\Admin\Resources\SecurityEventResource::canEdit($item)
                                        : ($resourceClass && $resourceClass::canEdit($item));
                                    $canDeleteItem = $resourceClass && $resourceClass::canDelete($item);
                                @endphp
                                <td style="padding: 12px 24px; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 8px; align-items: center;">
                                        @if($isSecurityEvent)
                                            @if($canEditItem)
                                                <a href="{{ \App\Filament\Admin\Resources\SecurityEventResource::getUrl('edit', ['record' => $item->id]) }}" title="{{ __('railsky.actions.edit') }}" style="color: rgb(75 85 99);">
                                                    <x-heroicon-o-pencil-square class="w-4 h-4" />
                                                </a>
                                                <button type="button" wire:click="openRemoveSecurityEventInvolvementModal({{ $employeeId }}, {{ $item->id }})" title="{{ __('railsky.actions.remove') }}" style="color: rgb(220 38 38); background: none; border: none; cursor: pointer;">
                                                    <x-heroicon-o-x-circle class="w-4 h-4" />
                                                </button>
                                            @endif
                                        @endif

                                        @if($category === 'authority_report')
                                            @if($canEditItem && $item->is_formal && ! $item->is_sent)
                                                <button type="button" wire:click="openAuthorityReportQuickAction('generatePdf', {{ $item->id }})" title="{{ __('onboarding.confirmation.generate_pdf') }}" style="color: rgb(37 99 235); background: none; border: none; cursor: pointer;">
                                                    <x-heroicon-o-document-text class="w-4 h-4" />
                                                </button>
                                            @endif
                                            @if($item->pdf_path)
                                                <button type="button" wire:click="openAuthorityReportQuickAction('downloadPdf', {{ $item->id }})" title="{{ __('onboarding.confirmation.download_pdf') }}" style="color: rgb(37 99 235); background: none; border: none; cursor: pointer;">
                                                    <x-heroicon-o-document-arrow-down class="w-4 h-4" />
                                                </button>
                                            @endif
                                            @if($canEditItem && $item->canSend())
                                                <button type="button" wire:click="openAuthorityReportQuickAction('sendNow', {{ $item->id }})" title="{{ __('onboarding.confirmation.send_now') }}" style="color: rgb(21 128 61); background: none; border: none; cursor: pointer;">
                                                    <x-heroicon-o-paper-airplane class="w-4 h-4" />
                                                </button>
                                            @endif
                                        @endif

                                        @if($category === 'additional_certificate' && $canEditItem)
                                            <a href="{{ route('additional-certificate.generate-preview', ['employee' => $item->employee_id]) }}" target="_blank" title="{{ __('railsky.actions.preview') }}" style="color: rgb(37 99 235); text-decoration: none; font-size: 13px;">
                                                {{ __('railsky.actions.preview') }}
                                            </a>
                                            @if(in_array($item->status, ['in_progress', null], true))
                                                <a href="{{ route('additional-certificate.generate', ['employee' => $item->employee_id]) }}" target="_blank" title="{{ __('railsky.actions.issue') }}" style="color: rgb(21 128 61); text-decoration: none; font-size: 13px;">
                                                    {{ __('railsky.actions.issue') }}
                                                </a>
                                            @endif
                                        @endif

                                        @if((! $isSecurityEvent) && $canEditItem)
                                            <button type="button" wire:click="openEditRecordModal('{{ $category }}', {{ $item->id }})" title="{{ __('railsky.actions.edit') }}" style="color: rgb(75 85 99); background: none; border: none; cursor: pointer;">
                                                <x-heroicon-o-pencil-square class="w-4 h-4" />
                                            </button>
                                        @endif
                                        @if((! $isSecurityEvent) && $canDeleteItem)
                                            <button type="button" wire:click="openDeleteRecordModal('{{ $category }}', {{ $item->id }})" title="{{ __('railsky.actions.delete') }}" style="color: rgb(220 38 38); background: none; border: none; cursor: pointer;">
                                                <x-heroicon-o-trash class="w-4 h-4" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif

                            @foreach($columns as $render)
                                <td style="padding: 12px 24px; font-size: 14px; color: rgb(17 24 39); white-space: nowrap;">
                                    {{ $render($item) }}
                                </td>
                            @endforeach

                            @if($statusResolver)
                                @php $status = $statusResolver($item); $colors = $palette[$status] ?? $palette['ok']; @endphp
                                <td style="padding: 12px 24px; white-space: nowrap;">
                                    <span style="display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; border: 1px solid; background-color: {{ $colors['bg'] }}; color: {{ $colors['color'] }}; border-color: {{ $colors['border'] }};">
                                        {{ $statusLabels[$status] ?? $status }}
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="padding: 24px; font-size: 14px; color: rgb(107 114 128);">
            {{ $emptyMessage }}
        </div>
    @endif
</div>
