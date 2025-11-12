<?php

namespace App\Livewire\Admin;

use App\Services\PdfFormFieldExtractorService;
use Livewire\Component;
use Illuminate\Support\Facades\Log;

class PdfFieldMapper extends Component
{
    public ?string $pdfPath = null;
    public array $pdfFields = [];
    public array $fieldMapping = [];
    public array $availablePlaceholders = [];
    public string $templateType = 'employment_declaration'; // employment_declaration, competence_check, certificate_proof

    protected $listeners = ['pdfUploaded' => 'handlePdfUpload'];

    public function mount(?string $pdfPath = null, ?array $fieldMapping = null, string $templateType = 'employment_declaration')
    {
        $this->pdfPath = $pdfPath;
        $this->fieldMapping = $fieldMapping ?? [];
        $this->templateType = $templateType;

        $extractor = new PdfFormFieldExtractorService();
        $this->availablePlaceholders = $extractor->getAvailablePlaceholders();

        if ($pdfPath) {
            $this->extractFieldsFromPdf();
        }
    }

    public function handlePdfUpload($pdfPath)
    {
        $this->pdfPath = $pdfPath;
        $this->extractFieldsFromPdf();
    }

    public function extractFieldsFromPdf()
    {
        if (!$this->pdfPath) {
            return;
        }

        $fullPath = storage_path('app/' . $this->pdfPath);

        if (!file_exists($fullPath)) {
            Log::warning("PDF not found for field extraction: {$fullPath}");
            return;
        }

        $extractor = new PdfFormFieldExtractorService();
        $this->pdfFields = $extractor->extractFieldNames($fullPath);

        // Generate example mapping if no mapping exists yet
        if (empty($this->fieldMapping)) {
            $this->fieldMapping = $extractor->generateExampleMapping($this->pdfFields);
        }

        // Notify parent component about the updated mapping
        $this->dispatch('fieldMappingUpdated', $this->fieldMapping);
    }

    public function updateMapping(string $fieldName, string $placeholder)
    {
        $this->fieldMapping[$fieldName] = $placeholder;
        $this->dispatch('fieldMappingUpdated', $this->fieldMapping);
    }

    public function clearMapping(string $fieldName)
    {
        if (isset($this->fieldMapping[$fieldName])) {
            $this->fieldMapping[$fieldName] = '{{}}';
            $this->dispatch('fieldMappingUpdated', $this->fieldMapping);
        }
    }

    public function autoSuggest()
    {
        if (empty($this->pdfFields)) {
            return;
        }

        $extractor = new PdfFormFieldExtractorService();
        $this->fieldMapping = $extractor->generateExampleMapping($this->pdfFields);
        $this->dispatch('fieldMappingUpdated', $this->fieldMapping);
    }

    public function getJsonMapping(): string
    {
        return json_encode($this->fieldMapping, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function render()
    {
        return view('livewire.admin.pdf-field-mapper');
    }
}
