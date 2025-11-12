<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Tcpdf\Fpdi;

class PdfFormFieldExtractorService
{
    /**
     * Extract form field names from a PDF with AcroForms
     *
     * @param string $pdfPath Absolute path to PDF file
     * @return array Array of field names, or empty array if no fields found
     */
    public function extractFieldNames(string $pdfPath): array
    {
        if (!file_exists($pdfPath)) {
            Log::warning("PDF file not found: {$pdfPath}");
            return [];
        }

        try {
            // Try to extract using pdftk first (most reliable)
            $fieldNames = $this->extractWithPdftk($pdfPath);

            if (empty($fieldNames)) {
                // Fallback: Try to extract using TCPDF's parser
                $fieldNames = $this->extractWithTcpdf($pdfPath);
            }

            if (empty($fieldNames)) {
                // Fallback: Try to parse PDF structure directly
                $fieldNames = $this->extractWithPdfParser($pdfPath);
            }

            Log::info("Extracted " . count($fieldNames) . " form fields from PDF: {$pdfPath}");

            return array_unique($fieldNames);

        } catch (\Exception $e) {
            Log::error("Error extracting form fields from PDF: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract field names using pdftk
     */
    private function extractWithPdftk(string $pdfPath): array
    {
        try {
            // Check if pdftk is installed
            exec('which pdftk', $output, $returnCode);
            if ($returnCode !== 0) {
                Log::debug("pdftk not installed");
                return [];
            }

            // Run pdftk to dump form fields
            $command = sprintf('pdftk %s dump_data_fields 2>&1', escapeshellarg($pdfPath));
            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                Log::warning("pdftk command failed: " . implode("\n", $output));
                return [];
            }

            // Parse pdftk output
            $fieldNames = [];
            foreach ($output as $line) {
                if (preg_match('/^FieldName:\s*(.+)$/', $line, $matches)) {
                    $fieldName = trim($matches[1]);
                    if (!empty($fieldName)) {
                        $fieldNames[] = $fieldName;
                    }
                }
            }

            Log::info("Extracted " . count($fieldNames) . " fields using pdftk");
            return $fieldNames;

        } catch (\Exception $e) {
            Log::debug("pdftk extraction failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract field names using TCPDF
     */
    private function extractWithTcpdf(string $pdfPath): array
    {
        try {
            $pdf = new Fpdi();
            $pageCount = $pdf->setSourceFile($pdfPath);

            // TCPDF/FPDI doesn't directly expose form fields
            // We need to parse the PDF structure
            return [];

        } catch (\Exception $e) {
            Log::debug("TCPDF extraction failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract field names by parsing PDF structure
     */
    private function extractWithPdfParser(string $pdfPath): array
    {
        $fieldNames = [];

        try {
            // Read PDF content
            $content = file_get_contents($pdfPath);

            // Look for AcroForm field definitions
            // Pattern: /T (FieldName) - the /T tag indicates a field name
            preg_match_all('/\/T\s*\(([^)]+)\)/', $content, $matches);

            if (!empty($matches[1])) {
                foreach ($matches[1] as $fieldName) {
                    // Clean up field name (remove PDF escape sequences)
                    $cleanName = $this->cleanFieldName($fieldName);
                    if (!empty($cleanName)) {
                        $fieldNames[] = $cleanName;
                    }
                }
            }

            // Alternative pattern: /T<hex-encoded-name>
            preg_match_all('/\/T<([0-9A-Fa-f]+)>/', $content, $hexMatches);

            if (!empty($hexMatches[1])) {
                foreach ($hexMatches[1] as $hexName) {
                    $cleanName = $this->hexToString($hexName);
                    if (!empty($cleanName)) {
                        $fieldNames[] = $cleanName;
                    }
                }
            }

        } catch (\Exception $e) {
            Log::debug("PDF parser extraction failed: " . $e->getMessage());
        }

        return $fieldNames;
    }

    /**
     * Clean PDF field name (remove escape sequences)
     */
    private function cleanFieldName(string $fieldName): string
    {
        // Remove common PDF escape sequences
        $cleaned = str_replace(['\(', '\)', '\r', '\n', '\t'], '', $fieldName);
        $cleaned = trim($cleaned);

        return $cleaned;
    }

    /**
     * Convert hex-encoded string to readable string
     */
    private function hexToString(string $hex): string
    {
        try {
            return hex2bin($hex) ?: '';
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Generate example JSON mapping from field names
     */
    public function generateExampleMapping(array $fieldNames): array
    {
        $mapping = [];

        foreach ($fieldNames as $fieldName) {
            // Try to suggest a placeholder based on field name
            $placeholder = $this->suggestPlaceholder($fieldName);
            $mapping[$fieldName] = $placeholder;
        }

        return $mapping;
    }

    /**
     * Suggest a placeholder based on field name
     */
    private function suggestPlaceholder(string $fieldName): string
    {
        $fieldLower = strtolower($fieldName);

        // Common patterns for employee fields
        if (preg_match('/name|vorname|firstname/', $fieldLower)) {
            if (preg_match('/full|voll|komplett/', $fieldLower)) {
                return '{{employee.full_name}}';
            }
            if (preg_match('/first|vor/', $fieldLower)) {
                return '{{employee.first_name}}';
            }
            if (preg_match('/last|nach|family/', $fieldLower)) {
                return '{{employee.last_name}}';
            }
            return '{{employee.full_name}}';
        }

        if (preg_match('/birth.*date|geburtsdatum|dob/', $fieldLower)) {
            return '{{employee.birth_date}}';
        }

        if (preg_match('/birth.*place|geburtsort|pob/', $fieldLower)) {
            return '{{employee.birth_place}}';
        }

        if (preg_match('/nation|staatsangeh/', $fieldLower)) {
            return '{{employee.nationality_code}}';
        }

        if (preg_match('/employee.*number|personalnummer|mitarbeiter.*nr/', $fieldLower)) {
            return '{{employee.employee_number}}';
        }

        // License fields
        if (preg_match('/license.*number|führerschein.*nummer|license.*nr/', $fieldLower)) {
            return '{{driving_license.license_number}}';
        }

        if (preg_match('/issue.*date|ausstellung/', $fieldLower)) {
            return '{{driving_license.issue_date}}';
        }

        if (preg_match('/expir.*date|ablauf|gültig.*bis/', $fieldLower)) {
            return '{{driving_license.expiry_date}}';
        }

        // Tenant fields
        if (preg_match('/company|firma|unternehmen|tenant/', $fieldLower)) {
            return '{{tenant.name}}';
        }

        // Date fields
        if (preg_match('/date|datum/', $fieldLower)) {
            return '{{report.created_at}}';
        }

        // Default: empty placeholder
        return '{{}}';
    }

    /**
     * Extract field positions from PDF (coordinates on each page)
     *
     * @param string $pdfPath
     * @return array Array with field positions: ['fieldName' => ['page' => 1, 'x' => 100, 'y' => 200, 'width' => 150, 'height' => 20]]
     */
    public function extractFieldPositions(string $pdfPath): array
    {
        try {
            // Check if pdftk is installed
            exec('which pdftk', $output, $returnCode);
            if ($returnCode !== 0) {
                Log::debug("pdftk not installed - cannot extract field positions");
                return [];
            }

            // Run pdftk to dump form fields with detailed info
            $command = sprintf('pdftk %s dump_data_fields 2>&1', escapeshellarg($pdfPath));
            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                Log::warning("pdftk command failed: " . implode("\n", $output));
                return [];
            }

            // Parse pdftk output
            $fields = [];
            $currentField = [];

            foreach ($output as $line) {
                $line = trim($line);

                if (empty($line) && !empty($currentField)) {
                    // End of current field definition
                    if (isset($currentField['name'])) {
                        $fields[] = $currentField;
                    }
                    $currentField = [];
                    continue;
                }

                if (preg_match('/^FieldName:\s*(.+)$/', $line, $matches)) {
                    $currentField['name'] = trim($matches[1]);
                } elseif (preg_match('/^FieldStateOption:\s*(.+)$/', $line, $matches)) {
                    $currentField['page'] = 1; // Default to page 1 if not specified
                } elseif (preg_match('/^FieldFlags:\s*(\d+)$/', $line, $matches)) {
                    $currentField['flags'] = (int) $matches[1];
                }
            }

            // Add last field if exists
            if (!empty($currentField) && isset($currentField['name'])) {
                $fields[] = $currentField;
            }

            // Transform to simpler format
            $result = [];
            foreach ($fields as $field) {
                $result[$field['name']] = [
                    'page' => $field['page'] ?? 1,
                    'x' => 0,  // pdftk doesn't provide coordinates in dump_data_fields
                    'y' => 0,
                    'width' => 0,
                    'height' => 0,
                ];
            }

            Log::info("Extracted positions for " . count($result) . " fields");
            return $result;

        } catch (\Exception $e) {
            Log::error("Error extracting field positions: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract field names grouped by page number using PyMuPDF
     *
     * @param string $pdfPath Absolute path to PDF file
     * @return array Array grouped by page: [1 => ['field1', 'field2'], 2 => ['field3']]
     */
    public function extractFieldNamesByPage(string $pdfPath): array
    {
        try {
            // Check if Python script exists
            $scriptPath = base_path('scripts/extract_pdf_fields.py');
            if (!file_exists($scriptPath)) {
                Log::warning("PyMuPDF script not found at: {$scriptPath}");
                // Fallback to pdftk
                return $this->extractFieldNamesByPagePdftk($pdfPath);
            }

            // Check if Python virtual environment exists
            // Try project venv first, then fallback to /tmp
            $pythonBin = base_path('venv_pdf/bin/python3');
            if (!file_exists($pythonBin)) {
                $pythonBin = '/tmp/pdf_env/bin/python3';
                if (!file_exists($pythonBin)) {
                    Log::warning("Python virtual environment not found");
                    return $this->extractFieldNamesByPagePdftk($pdfPath);
                }
            }

            // Run Python script to extract fields with PyMuPDF
            $command = sprintf('%s %s %s 2>&1',
                escapeshellarg($pythonBin),
                escapeshellarg($scriptPath),
                escapeshellarg($pdfPath)
            );

            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                Log::warning("PyMuPDF script failed: " . implode("\n", $output));
                return $this->extractFieldNamesByPagePdftk($pdfPath);
            }

            // Parse JSON output
            $json = implode("\n", $output);
            $result = json_decode($json, true);

            if (!$result || !isset($result['success']) || !$result['success']) {
                Log::warning("PyMuPDF script returned error: " . ($result['error'] ?? 'unknown'));
                return $this->extractFieldNamesByPagePdftk($pdfPath);
            }

            // Convert string keys to integers
            $fieldsByPage = [];
            foreach ($result['fields_by_page'] as $page => $fields) {
                $fieldsByPage[(int)$page] = $fields;
            }

            Log::info("Extracted fields by page using PyMuPDF: " . json_encode(array_map('count', $fieldsByPage)));

            return $fieldsByPage;

        } catch (\Exception $e) {
            Log::error("Error extracting fields by page: " . $e->getMessage());
            // Fallback to pdftk
            return $this->extractFieldNamesByPagePdftk($pdfPath);
        }
    }

    /**
     * Fallback method using pdftk (returns all fields on page 1)
     */
    private function extractFieldNamesByPagePdftk(string $pdfPath): array
    {
        $allFields = $this->extractFieldNames($pdfPath);
        return [1 => $allFields];
    }

    /**
     * Get available placeholders grouped by category
     * Only includes fields that are configured as 'required' or 'optional'
     */
    public function getAvailablePlaceholders(?int $employeeFunctionId = null): array
    {
        $configuredFields = \App\Models\EmployeeFieldRequirement::getFieldsForContext($employeeFunctionId);

        // Filter to only show fields that are not hidden and sort by display_order
        $availableFields = collect($configuredFields)
            ->filter(fn($field) => $field['requirement_level'] !== \App\Models\EmployeeFieldRequirement::LEVEL_HIDDEN)
            ->sortBy('display_order')
            ->keyBy('field_name');

        // Get all field labels from EmployeeFieldRequirement
        $allFieldLabels = \App\Models\EmployeeFieldRequirement::getAvailableFields();

        // Define field categories for grouping
        $personalDataFields = ['employee_number', 'title', 'birth_date', 'birth_place', 'nationality_code', 'gender', 'passport_photo'];
        $contactFields = ['email', 'phone', 'mobile', 'emergency_contact', 'emergency_phone'];
        $addressFields = ['street', 'house_number', 'postal_code', 'city', 'country'];
        $employmentFields = ['entry_date', 'exit_date', 'employment_type', 'contract_type', 'contract_end_date', 'weekly_hours', 'vacation_days', 'department', 'position'];
        $financialFields = ['bank_name', 'iban', 'bic', 'social_security_number', 'tax_id', 'tax_class', 'health_insurance', 'pension_insurance_number'];
        $otherFields = ['notes'];

        // Base fields (always available - first_name and last_name are always required)
        $employeeBasic = [
            'full_name' => 'Vollständiger Name',
            'first_name' => 'Vorname',
            'last_name' => 'Nachname',
        ];

        // Build categorized employee fields
        $employeePersonalData = [];
        $employeeContact = [];
        $employeeAddress = [];
        $employeeEmployment = [];
        $employeeFinancial = [];
        $employeeOther = [];

        foreach ($availableFields as $fieldName => $field) {
            $label = $allFieldLabels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName));

            // Special case for passport_photo - map to photo_path placeholder
            if ($fieldName === 'passport_photo') {
                $employeePersonalData['photo_path'] = $label . ' (Pfad)';
            } elseif (in_array($fieldName, $personalDataFields)) {
                $employeePersonalData[$fieldName] = $label;
            } elseif (in_array($fieldName, $contactFields)) {
                $employeeContact[$fieldName] = $label;
            } elseif (in_array($fieldName, $addressFields)) {
                $employeeAddress[$fieldName] = $label;
            } elseif (in_array($fieldName, $employmentFields)) {
                $employeeEmployment[$fieldName] = $label;
            } elseif (in_array($fieldName, $financialFields)) {
                $employeeFinancial[$fieldName] = $label;
            } else {
                $employeeOther[$fieldName] = $label;
            }
        }

        $basePlaceholders = array_filter([
            'employee_basic' => $employeeBasic,
            'employee_personal' => !empty($employeePersonalData) ? $employeePersonalData : null,
            'employee_contact' => !empty($employeeContact) ? $employeeContact : null,
            'employee_address' => !empty($employeeAddress) ? $employeeAddress : null,
            'employee_employment' => !empty($employeeEmployment) ? $employeeEmployment : null,
            'employee_financial' => !empty($employeeFinancial) ? $employeeFinancial : null,
            'employee_other' => !empty($employeeOther) ? $employeeOther : null,
        ]);

        return array_merge($basePlaceholders, [
            'tenant' => [
                'name' => 'Firmenname',
                'company_type' => 'Unternehmenstyp (EVU/EIU)',
                'address' => 'Firmenadresse (Straße)',
                'postal_code' => 'Postleitzahl',
                'city' => 'Stadt',
                'country' => 'Land',
            ],
            'operating_unit' => [
                'name' => 'Betriebsteil Name',
                'address' => 'Betriebsteil Adresse',
                'code' => 'Betriebsteil Code',
            ],
            'driving_license' => [
                'license_number' => 'Führerscheinnummer',
                'issue_date' => 'Ausstellungsdatum',
                'expiry_date' => 'Ablaufdatum',
                'issuing_authority' => 'Ausstellende Behörde',
            ],
            'additional_certificate' => [
                'certificate_number' => 'Zusatzbescheinigung Nummer',
                'issue_date' => 'Ausstellungsdatum',
                'expiry_date' => 'Ablaufdatum',
                'class_a' => 'Klasse A (Ja/Nein)',
                'class_b' => 'Klasse B (B/B1/B2)',
                'restrictions' => 'Einschränkungen',
            ],
            'qualifications_vehicles' => [
                'list' => 'Fahrzeug-Qualifikationen (Liste mit Zeilenumbruch)',
                'list_with_dates' => 'Fahrzeug-Qualifikationen mit letzter Überprüfung',
                'list_with_next_check' => 'Fahrzeug-Qualifikationen mit nächster Überprüfung',
                'list_full' => 'Fahrzeug-Qualifikationen (Name | Letzte | Nächste)',
            ],
            'qualifications_infrastructure' => [
                'list' => 'Infrastruktur-Qualifikationen (Liste mit Zeilenumbruch)',
                'list_with_dates' => 'Infrastruktur-Qualifikationen mit letzter Überprüfung',
                'list_with_next_check' => 'Infrastruktur-Qualifikationen mit nächster Überprüfung',
                'list_full' => 'Infrastruktur-Qualifikationen (Name | Letzte | Nächste)',
            ],
            'function_assignment' => [
                'start_date' => 'Startdatum Funktion',
                'end_date' => 'Enddatum Funktion',
            ],
            'execution' => [
                'planned_date' => 'Geplantes Datum Überwachung',
                'actual_date' => 'Tatsächliches Datum Überwachung',
            ],
            'conditional' => [
                'employment_status' => 'Beschäftigungsstatus (Beginn/Ende)',
                'has_exit_date' => 'Hat Austrittsdatum (Ja/Nein)',
            ],
            'report' => [
                'created_at' => 'Meldungsdatum',
                'subject' => 'Betreff',
                'message' => 'Nachricht',
            ],
            'submitter' => [
                'name' => 'Absender Name (vollständig)',
                'first_name' => 'Absender Vorname',
                'last_name' => 'Absender Nachname',
                'email' => 'Absender E-Mail',
                'signature_path' => 'Absender Unterschrift (Pfad)',
            ],
            'contact_person' => [
                'first_name' => 'Kontaktperson Vorname',
                'last_name' => 'Kontaktperson Nachname',
                'full_name' => 'Kontaktperson Name (vollständig)',
                'phone' => 'Kontaktperson Telefon',
                'mobile' => 'Kontaktperson Handy',
                'fax' => 'Kontaktperson Fax',
                'email' => 'Kontaktperson E-Mail',
            ],
        ]);
    }

    /**
     * Get available placeholders for mapping (without function filter)
     * Used for initial mapping configuration
     */
    public function getAllAvailablePlaceholders(): array
    {
        return $this->getAvailablePlaceholders(null);
    }

    /**
     * Get ALL configured placeholders (tenant-wide AND function-specific combined)
     * Used for authority reports where we want to show all possible fields
     */
    public function getAllConfiguredPlaceholders(): array
    {
        // Get ALL configured fields (both tenant-wide and function-specific)
        $allConfiguredFields = \App\Models\EmployeeFieldRequirement::query()
            ->where('requirement_level', '!=', \App\Models\EmployeeFieldRequirement::LEVEL_HIDDEN)
            ->orderBy('display_order')
            ->get()
            ->unique('field_name') // Remove duplicates (tenant-wide + function-specific)
            ->keyBy('field_name');

        // Get all field labels from EmployeeFieldRequirement
        $allFieldLabels = \App\Models\EmployeeFieldRequirement::getAvailableFields();

        // Define field categories for grouping
        $personalDataFields = ['employee_number', 'title', 'birth_date', 'birth_place', 'nationality_code', 'gender', 'passport_photo'];
        $contactFields = ['email', 'phone', 'mobile', 'emergency_contact', 'emergency_phone'];
        $addressFields = ['street', 'house_number', 'postal_code', 'city', 'country'];
        $employmentFields = ['entry_date', 'exit_date', 'employment_type', 'contract_type', 'contract_end_date', 'weekly_hours', 'vacation_days', 'department', 'position'];
        $financialFields = ['bank_name', 'iban', 'bic', 'social_security_number', 'tax_id', 'tax_class', 'health_insurance', 'pension_insurance_number'];

        // Base fields (always available)
        $employeeBasic = [
            'full_name' => 'Vollständiger Name',
            'first_name' => 'Vorname',
            'last_name' => 'Nachname',
        ];

        // Build categorized employee fields
        $employeePersonalData = [];
        $employeeContact = [];
        $employeeAddress = [];
        $employeeEmployment = [];
        $employeeFinancial = [];
        $employeeOther = [];

        foreach ($allConfiguredFields as $fieldName => $field) {
            $label = $allFieldLabels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName));

            // Special case for passport_photo - map to photo_path placeholder
            if ($fieldName === 'passport_photo') {
                $employeePersonalData['photo_path'] = $label . ' (Pfad)';
            } elseif (in_array($fieldName, $personalDataFields)) {
                $employeePersonalData[$fieldName] = $label;
            } elseif (in_array($fieldName, $contactFields)) {
                $employeeContact[$fieldName] = $label;
            } elseif (in_array($fieldName, $addressFields)) {
                $employeeAddress[$fieldName] = $label;
            } elseif (in_array($fieldName, $employmentFields)) {
                $employeeEmployment[$fieldName] = $label;
            } elseif (in_array($fieldName, $financialFields)) {
                $employeeFinancial[$fieldName] = $label;
            } else {
                $employeeOther[$fieldName] = $label;
            }
        }

        $basePlaceholders = array_filter([
            'employee_basic' => $employeeBasic,
            'employee_personal' => !empty($employeePersonalData) ? $employeePersonalData : null,
            'employee_contact' => !empty($employeeContact) ? $employeeContact : null,
            'employee_address' => !empty($employeeAddress) ? $employeeAddress : null,
            'employee_employment' => !empty($employeeEmployment) ? $employeeEmployment : null,
            'employee_financial' => !empty($employeeFinancial) ? $employeeFinancial : null,
            'employee_other' => !empty($employeeOther) ? $employeeOther : null,
        ]);

        return array_merge($basePlaceholders, [
            'tenant' => [
                'name' => 'Firmenname',
                'company_type' => 'Unternehmenstyp (EVU/EIU)',
                'address' => 'Firmenadresse (Straße)',
                'postal_code' => 'Postleitzahl',
                'city' => 'Stadt',
                'country' => 'Land',
            ],
            'operating_unit' => [
                'name' => 'Betriebsteil Name',
                'address' => 'Betriebsteil Adresse',
                'code' => 'Betriebsteil Code',
            ],
            'driving_license' => [
                'license_number' => 'Führerscheinnummer',
                'issue_date' => 'Ausstellungsdatum',
                'expiry_date' => 'Ablaufdatum',
                'issuing_authority' => 'Ausstellende Behörde',
            ],
            'additional_certificate' => [
                'certificate_number' => 'Zusatzbescheinigung Nummer',
                'issue_date' => 'Ausstellungsdatum',
                'expiry_date' => 'Ablaufdatum',
                'class_a' => 'Klasse A (Ja/Nein)',
                'class_b' => 'Klasse B (B/B1/B2)',
                'restrictions' => 'Einschränkungen',
            ],
            'qualifications_vehicles' => [
                'list' => 'Fahrzeug-Qualifikationen (Liste mit Zeilenumbruch)',
                'list_with_dates' => 'Fahrzeug-Qualifikationen mit letzter Überprüfung',
                'list_with_next_check' => 'Fahrzeug-Qualifikationen mit nächster Überprüfung',
                'list_full' => 'Fahrzeug-Qualifikationen (Name | Letzte | Nächste)',
            ],
            'qualifications_infrastructure' => [
                'list' => 'Infrastruktur-Qualifikationen (Liste mit Zeilenumbruch)',
                'list_with_dates' => 'Infrastruktur-Qualifikationen mit letzter Überprüfung',
                'list_with_next_check' => 'Infrastruktur-Qualifikationen mit nächster Überprüfung',
                'list_full' => 'Infrastruktur-Qualifikationen (Name | Letzte | Nächste)',
            ],
            'function_assignment' => [
                'start_date' => 'Startdatum Funktion',
                'end_date' => 'Enddatum Funktion',
            ],
            'execution' => [
                'planned_date' => 'Geplantes Datum Überwachung',
                'actual_date' => 'Tatsächliches Datum Überwachung',
            ],
            'conditional' => [
                'employment_status' => 'Beschäftigungsstatus (Beginn/Ende)',
                'has_exit_date' => 'Hat Austrittsdatum (Ja/Nein)',
            ],
            'report' => [
                'created_at' => 'Meldungsdatum',
                'subject' => 'Betreff',
                'message' => 'Nachricht',
            ],
            'submitter' => [
                'name' => 'Absender Name (vollständig)',
                'first_name' => 'Absender Vorname',
                'last_name' => 'Absender Nachname',
                'email' => 'Absender E-Mail',
                'signature_path' => 'Absender Unterschrift (Pfad)',
            ],
            'contact_person' => [
                'first_name' => 'Kontaktperson Vorname',
                'last_name' => 'Kontaktperson Nachname',
                'full_name' => 'Kontaktperson Name (vollständig)',
                'phone' => 'Kontaktperson Telefon',
                'mobile' => 'Kontaktperson Handy',
                'fax' => 'Kontaktperson Fax',
                'email' => 'Kontaktperson E-Mail',
            ],
        ]);
    }
}
