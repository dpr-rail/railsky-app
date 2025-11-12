<x-filament-panels::page>
    @livewire('admin.authority-report-field-mapping', [
        'settingId' => $this->setting->id,
        'reportType' => $this->reportType,
    ])
</x-filament-panels::page>
