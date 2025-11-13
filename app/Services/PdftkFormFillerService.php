<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Service to fill PDF forms using pdftk (PDF Toolkit)
 */
class PdftkFormFillerService
{
    /**
     * Fill a PDF form with data using pdftk
     *
     * @param  string  $templatePath  Absolute path to PDF template
     * @param  array  $fieldMapping  Field name => placeholder mapping
     * @param  array  $context  Data context for placeholders
     * @param  string  $outputPath  Absolute path for output PDF
     * @return bool Success status
     */
    public function fillPdfForm(string $templatePath, array $fieldMapping, array $context, string $outputPath): bool
    {
        if (! $this->isPdftkInstalled()) {
            Log::warning('pdftk is not installed on this system');

            return false;
        }

        if (! file_exists($templatePath)) {
            Log::error("Template file not found: {$templatePath}");

            return false;
        }

        try {
            // Create FDF file with form data
            $fdfPath = $this->createFdfFile($fieldMapping, $context);

            if (! $fdfPath) {
                return false;
            }

            // Fill PDF using pdftk
            $success = $this->executePdftk($templatePath, $fdfPath, $outputPath);

            // Clean up FDF file
            if (file_exists($fdfPath)) {
                unlink($fdfPath);
            }

            return $success;

        } catch (\Exception $e) {
            Log::error('Error filling PDF form with pdftk: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Check if pdftk is installed
     */
    public function isPdftkInstalled(): bool
    {
        $result = Process::run('which pdftk');

        return $result->successful();
    }

    /**
     * Create FDF (Forms Data Format) file with form data
     *
     * @param  array  $fieldMapping  Field name => placeholder mapping
     * @param  array  $context  Data context
     * @return string|null Path to created FDF file, or null on error
     */
    private function createFdfFile(array $fieldMapping, array $context): ?string
    {
        try {
            // Resolve all placeholders to actual values
            $formData = [];
            $unresolvedPlaceholders = [];

            foreach ($fieldMapping as $fieldName => $placeholder) {
                // Support multiple placeholders (array) or single placeholder (string)
                if (is_array($placeholder)) {
                    // Resolve each placeholder and concatenate with space
                    $values = [];
                    foreach ($placeholder as $singlePlaceholder) {
                        $resolvedValue = $this->resolvePlaceholder($singlePlaceholder, $context);
                        if ($resolvedValue !== null && $resolvedValue !== '') {
                            $values[] = $resolvedValue;
                        } else {
                            $unresolvedPlaceholders[] = $singlePlaceholder;
                        }
                    }
                    $value = ! empty($values) ? implode(' ', $values) : null;
                } else {
                    // Single placeholder (backward compatibility)
                    $value = $this->resolvePlaceholder($placeholder, $context);
                    if ($value === null || $value === '') {
                        $unresolvedPlaceholders[] = $placeholder;
                    }
                }

                if ($value !== null && $value !== '') {
                    $formData[$fieldName] = $value;
                }
            }

            if (! empty($unresolvedPlaceholders)) {
                Log::warning('Some placeholders could not be resolved:', $unresolvedPlaceholders);
            }

            if (empty($formData)) {
                Log::warning('No form data to fill - field mapping or context might be empty');
                Log::warning('Field mapping count: '.count($fieldMapping));
                Log::warning('Context keys: '.implode(', ', array_keys($context)));

                return null;
            }

            // Generate FDF content
            $fdfContent = $this->generateFdfContent($formData);

            // Save to temporary file
            $fdfPath = sys_get_temp_dir().'/form_data_'.uniqid().'.fdf';
            file_put_contents($fdfPath, $fdfContent);

            Log::info("Created FDF file: {$fdfPath} with ".count($formData).' fields');
            Log::info('Form data fields: '.implode(', ', array_keys($formData)));

            return $fdfPath;

        } catch (\Exception $e) {
            Log::error('Error creating FDF file: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Generate FDF file content
     *
     * @param  array  $formData  Field name => value array
     * @return string FDF content
     */
    private function generateFdfContent(array $formData): string
    {
        $fdf = "%FDF-1.2\n";
        $fdf .= "%âãÏÓ\n";
        $fdf .= "1 0 obj\n";
        $fdf .= "<<\n";
        $fdf .= "/FDF << /Fields [\n";

        foreach ($formData as $fieldName => $value) {
            // Escape special characters
            $escapedName = $this->escapeFdfString($fieldName);
            $escapedValue = $this->escapeFdfString((string) $value);

            $fdf .= "<< /T ({$escapedName}) /V ({$escapedValue}) >>\n";
        }

        $fdf .= "] >>\n";
        $fdf .= ">>\n";
        $fdf .= "endobj\n";
        $fdf .= "trailer\n";
        $fdf .= "<<\n";
        $fdf .= "/Root 1 0 R\n";
        $fdf .= ">>\n";
        $fdf .= "%%EOF\n";

        return $fdf;
    }

    /**
     * Escape string for FDF format
     */
    private function escapeFdfString(string $str): string
    {
        $str = str_replace('\\', '\\\\', $str);
        $str = str_replace('(', '\\(', $str);
        $str = str_replace(')', '\\)', $str);
        $str = str_replace("\r", '\\r', $str);
        $str = str_replace("\n", '\\n', $str);

        return $str;
    }

    /**
     * Execute pdftk command to fill form
     */
    private function executePdftk(string $templatePath, string $fdfPath, string $outputPath): bool
    {
        // Ensure output directory exists
        $outputDir = dirname($outputPath);
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        // Build pdftk command
        // pdftk template.pdf fill_form data.fdf output filled.pdf flatten
        $command = sprintf(
            'pdftk %s fill_form %s output %s flatten',
            escapeshellarg($templatePath),
            escapeshellarg($fdfPath),
            escapeshellarg($outputPath)
        );

        Log::info("Executing pdftk command: {$command}");

        $result = Process::run($command);

        if ($result->successful()) {
            Log::info("PDF form filled successfully: {$outputPath}");

            return true;
        } else {
            Log::error('pdftk command failed: '.$result->errorOutput());

            return false;
        }
    }

    /**
     * Resolve placeholder from context (e.g., "@{{employee.full_name}}" or "{{employee.full_name}}")
     */
    private function resolvePlaceholder(string $placeholder, array $context): ?string
    {
        // Remove @{{ and }} markers (support both @{{...}} and {{...}} formats)
        $placeholder = trim($placeholder);
        $placeholder = preg_replace('/^@?\{\{(.+)\}\}$/', '$1', $placeholder);
        $placeholder = trim($placeholder);

        // Split by dot notation (e.g., "employee.full_name" -> ["employee", "full_name"])
        $parts = explode('.', $placeholder);

        $value = $context;
        foreach ($parts as $part) {
            if (is_array($value) && isset($value[$part])) {
                $value = $value[$part];
            } else {
                return null;
            }
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Dump form fields from a PDF (for debugging)
     *
     * @param  string  $pdfPath  Path to PDF file
     * @return array List of form fields
     */
    public function dumpFormFields(string $pdfPath): array
    {
        if (! $this->isPdftkInstalled()) {
            return [];
        }

        $command = sprintf('pdftk %s dump_data_fields', escapeshellarg($pdfPath));
        $result = Process::run($command);

        if (! $result->successful()) {
            return [];
        }

        $fields = [];
        $lines = explode("\n", $result->output());
        $currentField = [];

        foreach ($lines as $line) {
            if (str_starts_with($line, 'FieldName:')) {
                if (! empty($currentField)) {
                    $fields[] = $currentField;
                }
                $currentField = ['name' => trim(substr($line, 10))];
            } elseif (str_starts_with($line, 'FieldType:')) {
                $currentField['type'] = trim(substr($line, 10));
            } elseif (str_starts_with($line, 'FieldValue:')) {
                $currentField['value'] = trim(substr($line, 11));
            }
        }

        if (! empty($currentField)) {
            $fields[] = $currentField;
        }

        return $fields;
    }
}
