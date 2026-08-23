@php
    $employee = $getRecord();
@endphp

<div style="width: 100%;">
    <div style="display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 24px; padding: 24px;">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px;">
            <!-- Persönliche Daten -->
            <div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235); padding: 24px;">
                <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39); margin-bottom: 16px; border-bottom: 1px solid rgb(229 231 235); padding-bottom: 8px;">
                    {{ __('railsky.labels.personal_data') }}
                </h3>
                <dl style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.employee_number') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39); font-weight: 600;">{{ $employee->employee_number }}</dd>
                    </div>
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.first_name') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->first_name }}</dd>
                    </div>
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.last_name') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->last_name }}</dd>
                    </div>
                    @if($employee->title)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.title') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->title }}</dd>
                    </div>
                    @endif
                    @if($employee->birth_date)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.birth_date') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->birth_date->format('d.m.Y') }}</dd>
                    </div>
                    @endif
                    @if($employee->birth_place)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.birth_place') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->birth_place }}</dd>
                    </div>
                    @endif
                    @if($employee->nationality)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.nationality') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->nationality->name }}</dd>
                    </div>
                    @endif
                    @if($employee->gender)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.gender') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->gender }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            <!-- Kontaktdaten -->
            <div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235); padding: 24px;">
                <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39); margin-bottom: 16px; border-bottom: 1px solid rgb(229 231 235); padding-bottom: 8px;">
                    {{ __('railsky.labels.contact_data') }}
                </h3>
                <dl style="display: flex; flex-direction: column; gap: 12px;">
                    @if($employee->email)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.email') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">
                            <a href="mailto:{{ $employee->email }}" style="color: rgb(37 99 235); text-decoration: none;">{{ $employee->email }}</a>
                        </dd>
                    </div>
                    @endif
                    @if($employee->phone)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.phone') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->phone }}</dd>
                    </div>
                    @endif
                    @if($employee->mobile)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.mobile') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->mobile }}</dd>
                    </div>
                    @endif
                    @if($employee->emergency_contact)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.emergency_contact') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->emergency_contact }}</dd>
                    </div>
                    @endif
                    @if($employee->emergency_phone)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.emergency_phone') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">{{ $employee->emergency_phone }}</dd>
                    </div>
                    @endif
                    @if($employee->street || $employee->postal_code || $employee->city)
                    <div style="display: flex;">
                        <dt style="width: 33.333%; font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.address') }}:</dt>
                        <dd style="width: 66.667%; font-size: 14px; color: rgb(17 24 39);">
                            @if($employee->street){{ $employee->street }}@if($employee->house_number) {{ $employee->house_number }}@endif<br>@endif
                            @if($employee->postal_code){{ $employee->postal_code }} @endif{{ $employee->city }}
                        </dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>

    <!-- Beschäftigungsdaten (Full width) -->
    <div style="background-color: white; border-radius: 8px; border: 1px solid rgb(229 231 235); padding: 24px; margin: 0 24px 24px 24px;">
        <h3 style="font-size: 18px; font-weight: 600; color: rgb(17 24 39); margin-bottom: 16px; border-bottom: 1px solid rgb(229 231 235); padding-bottom: 8px;">
            {{ __('railsky.labels.employment_data') }}
        </h3>
        <dl style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                @if($employee->department)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.department') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->department }}</dd>
                </div>
                @endif
                @if($employee->position)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.position') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->position }}</dd>
                </div>
                @endif
                @if($employee->entry_date)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.entry_date') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->entry_date->format('d.m.Y') }}</dd>
                </div>
                @endif
                @if($employee->exit_date)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.exit_date') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->exit_date->format('d.m.Y') }}</dd>
                </div>
                @endif
                @if($employee->employment_type)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.employment_type') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->employment_type }}</dd>
                </div>
                @endif
                @if($employee->contract_type)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.contract_type') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->contract_type }}</dd>
                </div>
                @endif
                @if($employee->weekly_hours)
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.weekly_hours') }}</dt>
                    <dd style="font-size: 14px; color: rgb(17 24 39); margin-top: 4px;">{{ $employee->weekly_hours }} h</dd>
                </div>
                @endif
                <div style="display: flex; flex-direction: column;">
                    <dt style="font-size: 14px; font-weight: 500; color: rgb(107 114 128);">{{ __('railsky.labels.status') }}</dt>
                    <dd style="font-size: 14px; margin-top: 4px;">
                        <span style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500;
                            @if($employee->status === 'active') background-color: rgb(220 252 231); color: rgb(22 101 52);
                            @elseif($employee->status === 'inactive') background-color: rgb(254 226 226); color: rgb(153 27 27);
                            @elseif($employee->status === 'suspended') background-color: rgb(255 251 235); color: rgb(146 64 14);
                            @else background-color: rgb(243 244 246); color: rgb(55 65 81);
                            @endif">
                            {{ ucfirst($employee->status) }}
                        </span>
                    </dd>
                </div>
        </dl>
    </div>
</div>