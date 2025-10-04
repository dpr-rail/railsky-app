<?php

namespace App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;

use App\Filament\Admin\Resources\AdditionalCertificateResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;

class ViewAdditionalCertificate extends ViewRecord
{
    protected static string $resource = AdditionalCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('generate_pdf')
                ->label('PDF generieren')
                ->icon('heroicon-o-document-text')
                ->url(fn () => route('additional-certificate.generate', $this->record->employee))
                ->openUrlInNewTab(),
        ];
    }
}