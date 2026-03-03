<?php

namespace App\Services;

use App\Models\InfGlmImportModel;
use App\Models\InfGlmMeasurement;
use App\Models\InfGlmMeasurementFile;
use App\Models\InfGlmMeasurementRow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Service for importing GLM measurement CSV/DAT files.
 *
 * Reads a delimited text file according to the import model configuration,
 * applies Stationierung correction, and batch-inserts measurement rows.
 * Supports ISO-8859-1/Windows-1252 encoding and Diamond-S combined GPS format.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmImportService
{
    private const CHUNK_SIZE = 500;

    /**
     * Import a GLM file into the given measurement file record.
     *
     * The effective import model is taken from the file itself; if not set,
     * falls back to the parent measurement's import model.
     *
     * @param  string  $filePath  Absolute path to the uploaded file
     * @return array{rows_imported: int, km_from: ?float, km_to: ?float, errors: array}
     */
    public function import(InfGlmMeasurementFile $file, string $filePath): array
    {
        $file->update(['status' => InfGlmMeasurementFile::STATUS_IMPORTING]);

        // Resolve effective import model
        $importModelId = $file->import_model_id ?? $file->measurement?->import_model_id;
        $importModel = InfGlmImportModel::with('sensors')->findOrFail($importModelId);
        $sensors = $importModel->sensors->keyBy('code');

        $sep = $importModel->separator ?: ';';
        $decSep = $importModel->decimal_separator ?: '.';
        $headerSkip = (int) $importModel->header_rows_skip;
        $distColIdx = $importModel->distance_column_index;
        $distUnit = $importModel->distance_unit;
        $gpsLatIdx = $importModel->gps_lat_column_index;
        $gpsLngIdx = $importModel->gps_lng_column_index;
        $gpsCombinedIdx = $importModel->gps_combined_column_index;
        $gpsFormat = $importModel->gps_format;
        $fileEncoding = $importModel->file_encoding ?? 'UTF-8';
        $ereignisIdx = $importModel->ereignis_column_index;
        $kommentarIdx = $importModel->kommentar_column_index;
        $statusIdx = $importModel->status_column_index;

        // Correction parameters from the file record
        $correctionOffset = (float) ($file->km_correction_offset ?? 0.0);
        $correctionFromRow = $file->km_correction_from_row;
        $correctionDirection = $file->km_correction_direction;

        $errors = [];
        $chunk = [];
        $rowsImported = 0;
        $kmFrom = null;
        $kmTo = null;
        $rowNumber = 0;
        $now = Carbon::now()->toDateTimeString();

        try {
            $handle = fopen($filePath, 'r');
            if (! $handle) {
                throw new \RuntimeException("Cannot open file: {$filePath}");
            }

            $actualSep = $sep === '\t' ? "\t" : $sep;

            // Precompute sensor column index map: column_index => sensor_code
            $sensorColMap = [];
            foreach ($sensors as $sensorCode => $sensor) {
                $sensorColMap[(int) $sensor->column_index] = $sensorCode;
            }

            $fileLineNumber = 0;

            while (($line = fgets($handle)) !== false) {
                $fileLineNumber++;

                if ($fileLineNumber <= $headerSkip) {
                    continue;
                }

                $line = rtrim($line, "\r\n");

                if ($fileEncoding !== 'UTF-8') {
                    $line = mb_convert_encoding($line, 'UTF-8', $fileEncoding);
                }

                if (trim($line) === '') {
                    continue;
                }

                $rowNumber++;

                $cols = explode($actualSep, $line);

                // Parse distance
                $distanceRaw = null;
                if ($distColIdx !== null && isset($cols[$distColIdx])) {
                    $rawVal = $this->parseFloat(trim($cols[$distColIdx]), $decSep);
                    if ($rawVal !== null) {
                        $distanceRaw = $distUnit === 'm' ? $rawVal / 1000.0 : $rawVal;
                    }
                }

                if ($distanceRaw === null) {
                    $errors[] = "Row {$rowNumber} (line {$fileLineNumber}): distance column missing or invalid";

                    continue;
                }

                // Apply Stationierung correction
                $distance = $distanceRaw;
                if ($correctionOffset != 0.0) {
                    if ($correctionFromRow === null || $rowNumber >= $correctionFromRow) {
                        $distance = ($correctionDirection === 'backward')
                            ? $distanceRaw - $correctionOffset
                            : $distanceRaw + $correctionOffset;
                    }
                }

                // Parse GPS
                $gpsLat = null;
                $gpsLng = null;
                if ($gpsCombinedIdx !== null && isset($cols[$gpsCombinedIdx])) {
                    [$gpsLat, $gpsLng] = $this->parseCombinedGps(trim($cols[$gpsCombinedIdx]), $gpsFormat, $decSep);
                } else {
                    if ($gpsLatIdx !== null && isset($cols[$gpsLatIdx])) {
                        $gpsLat = $this->parseGps(trim($cols[$gpsLatIdx]), $gpsFormat, $decSep);
                    }
                    if ($gpsLngIdx !== null && isset($cols[$gpsLngIdx])) {
                        $gpsLng = $this->parseGps(trim($cols[$gpsLngIdx]), $gpsFormat, $decSep);
                    }
                }

                // Parse sensor values
                $values = [];
                foreach ($sensorColMap as $colIdx => $sensorCode) {
                    if (isset($cols[$colIdx])) {
                        $val = $this->parseFloat(trim($cols[$colIdx]), $decSep);
                        if ($val !== null) {
                            $values[$sensorCode] = $val;
                        }
                    }
                }

                // Parse event columns
                $eventLabel = null;
                $eventComment = null;
                $eventStatus = null;
                if ($ereignisIdx !== null && isset($cols[$ereignisIdx])) {
                    $v = trim($cols[$ereignisIdx]);
                    if ($v !== '') {
                        $eventLabel = $v;
                    }
                }
                if ($kommentarIdx !== null && isset($cols[$kommentarIdx])) {
                    $v = trim($cols[$kommentarIdx]);
                    if ($v !== '') {
                        $eventComment = $v;
                    }
                }
                if ($statusIdx !== null && isset($cols[$statusIdx])) {
                    $v = $this->parseFloat(trim($cols[$statusIdx]), $decSep);
                    if ($v !== null) {
                        $eventStatus = (int) $v;
                    }
                }

                // Track km range
                if ($kmFrom === null || $distance < $kmFrom) {
                    $kmFrom = $distance;
                }
                if ($kmTo === null || $distance > $kmTo) {
                    $kmTo = $distance;
                }

                $chunk[] = [
                    'measurement_file_id' => $file->id,
                    'row_number' => $rowNumber,
                    'distance' => round($distance, 3),
                    'distance_raw' => round($distanceRaw, 3),
                    'gps_lat' => $gpsLat !== null ? round($gpsLat, 7) : null,
                    'gps_lng' => $gpsLng !== null ? round($gpsLng, 7) : null,
                    'values' => json_encode($values),
                    'event_label' => $eventLabel,
                    'event_comment' => $eventComment,
                    'event_status' => $eventStatus,
                    'created_at' => $now,
                ];

                if (count($chunk) >= self::CHUNK_SIZE) {
                    InfGlmMeasurementRow::insert($chunk);
                    $rowsImported += count($chunk);
                    $chunk = [];
                }
            }

            fclose($handle);

            if (! empty($chunk)) {
                InfGlmMeasurementRow::insert($chunk);
                $rowsImported += count($chunk);
            }

            $file->update([
                'status' => InfGlmMeasurementFile::STATUS_COMPLETED,
                'row_count' => $rowsImported,
                'km_from' => $kmFrom !== null ? round($kmFrom, 3) : null,
                'km_to' => $kmTo !== null ? round($kmTo, 3) : null,
                'file_name' => basename($filePath),
                'imported_by_id' => auth()->id(),
            ]);

            // Update parent measurement status to completed if all files are done
            $this->updateMeasurementStatus($file->measurement_id);

        } catch (\Throwable $e) {
            $file->update(['status' => InfGlmMeasurementFile::STATUS_ERROR]);
            $this->updateMeasurementStatus($file->measurement_id);

            Log::error('GLM import failed', [
                'measurement_file_id' => $file->id,
                'measurement_id' => $file->measurement_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        return [
            'rows_imported' => $rowsImported,
            'km_from' => $kmFrom,
            'km_to' => $kmTo,
            'errors' => $errors,
        ];
    }

    /**
     * Recompute and update the parent measurement's aggregate status.
     *
     * completed = all files completed
     * error     = at least one file errored
     * importing = at least one file still importing
     * pending   = all files pending
     */
    private function updateMeasurementStatus(int $measurementId): void
    {
        $measurement = InfGlmMeasurement::find($measurementId);
        if (! $measurement) {
            return;
        }

        $statuses = InfGlmMeasurementFile::where('measurement_id', $measurementId)
            ->whereNull('deleted_at')
            ->pluck('status')
            ->toArray();

        if (empty($statuses)) {
            return;
        }

        if (in_array(InfGlmMeasurementFile::STATUS_IMPORTING, $statuses)) {
            $aggregate = InfGlmMeasurement::STATUS_IMPORTING;
        } elseif (in_array(InfGlmMeasurementFile::STATUS_ERROR, $statuses)) {
            $aggregate = InfGlmMeasurement::STATUS_ERROR;
        } elseif (array_unique($statuses) === [InfGlmMeasurementFile::STATUS_COMPLETED]) {
            $aggregate = InfGlmMeasurement::STATUS_COMPLETED;
        } else {
            $aggregate = InfGlmMeasurement::STATUS_PENDING;
        }

        $measurement->update(['status' => $aggregate]);
    }

    // -----------------------------------------------------------------------

    /**
     * Parse up to $maxRows rows of a file without persisting anything (dry run).
     *
     * @return array{
     *     header_rows: array[],
     *     data_rows: array[],
     *     sensor_list: array[],
     *     errors: string[],
     *     total_parsed: int,
     * }
     */
    public function previewFile(InfGlmImportModel $importModel, string $filePath, int $maxRows = 50): array
    {
        $sensors = $importModel->sensors()->orderBy('sort_order')->get()->keyBy('code');
        $sep = $importModel->separator ?: ';';
        $decSep = $importModel->decimal_separator ?: '.';
        $headerSkip = (int) $importModel->header_rows_skip;
        $distColIdx = $importModel->distance_column_index;
        $distUnit = $importModel->distance_unit;
        $gpsLatIdx = $importModel->gps_lat_column_index;
        $gpsLngIdx = $importModel->gps_lng_column_index;
        $gpsCombIdx = $importModel->gps_combined_column_index;
        $gpsFormat = $importModel->gps_format;
        $fileEncoding = $importModel->file_encoding ?? 'UTF-8';
        $ereignisIdx = $importModel->ereignis_column_index;
        $kommentarIdx = $importModel->kommentar_column_index;
        $actualSep = $sep === '\t' ? "\t" : $sep;

        $sensorColMap = [];
        foreach ($sensors as $sensorCode => $sensor) {
            $sensorColMap[(int) $sensor->column_index] = $sensorCode;
        }

        $headerRows = [];
        $dataRows = [];
        $errors = [];
        $rowNumber = 0;
        $fileLine = 0;

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            throw new \RuntimeException("Cannot open file: {$filePath}");
        }

        while (($line = fgets($handle)) !== false) {
            $fileLine++;
            $line = rtrim($line, "\r\n");
            if ($fileEncoding !== 'UTF-8') {
                $line = mb_convert_encoding($line, 'UTF-8', $fileEncoding);
            }

            if ($fileLine <= $headerSkip) {
                $headerRows[] = explode($actualSep, $line);

                continue;
            }

            if (trim($line) === '') {
                continue;
            }

            $rowNumber++;
            if ($rowNumber > $maxRows) {
                break;
            }

            $cols = explode($actualSep, $line);

            $distRaw = null;
            $distKm = null;
            $distOk = false;
            if ($distColIdx !== null && isset($cols[$distColIdx])) {
                $v = $this->parseFloat(trim($cols[$distColIdx]), $decSep);
                if ($v !== null) {
                    $distRaw = $v;
                    $distKm = $distUnit === 'm' ? round($v / 1000.0, 3) : round($v, 3);
                    $distOk = true;
                }
            }
            if (! $distOk) {
                $errors[] = "Row {$rowNumber}: distance column missing or invalid";
            }

            $gpsLat = null;
            $gpsLng = null;
            if ($gpsCombIdx !== null && isset($cols[$gpsCombIdx])) {
                [$gpsLat, $gpsLng] = $this->parseCombinedGps(trim($cols[$gpsCombIdx]), $gpsFormat, $decSep);
            } else {
                if ($gpsLatIdx !== null && isset($cols[$gpsLatIdx])) {
                    $gpsLat = $this->parseGps(trim($cols[$gpsLatIdx]), $gpsFormat, $decSep);
                }
                if ($gpsLngIdx !== null && isset($cols[$gpsLngIdx])) {
                    $gpsLng = $this->parseGps(trim($cols[$gpsLngIdx]), $gpsFormat, $decSep);
                }
            }

            $sensorValues = [];
            foreach ($sensorColMap as $colIdx => $sensorCode) {
                $sensorValues[$sensorCode] = isset($cols[$colIdx])
                    ? $this->parseFloat(trim($cols[$colIdx]), $decSep)
                    : null;
            }

            $eventLabel = null;
            $eventComment = null;
            if ($ereignisIdx !== null && isset($cols[$ereignisIdx])) {
                $v = trim($cols[$ereignisIdx]);
                if ($v !== '') {
                    $eventLabel = $v;
                }
            }
            if ($kommentarIdx !== null && isset($cols[$kommentarIdx])) {
                $v = trim($cols[$kommentarIdx]);
                if ($v !== '') {
                    $eventComment = $v;
                }
            }

            $dataRows[] = [
                'row' => $rowNumber,
                'distance_raw' => $distRaw,
                'distance_km' => $distKm,
                'distance_ok' => $distOk,
                'gps_lat' => $gpsLat !== null ? round($gpsLat, 6) : null,
                'gps_lng' => $gpsLng !== null ? round($gpsLng, 6) : null,
                'sensors' => $sensorValues,
                'event_label' => $eventLabel,
                'event_comment' => $eventComment,
            ];
        }

        fclose($handle);

        return [
            'header_rows' => $headerRows,
            'data_rows' => $dataRows,
            'sensor_list' => $sensors->map(fn ($s) => [
                'code' => $s->code,
                'name' => $s->name,
                'unit' => $s->unit ?? '',
            ])->values()->toArray(),
            'errors' => $errors,
            'total_parsed' => $rowNumber,
        ];
    }

    // -----------------------------------------------------------------------

    private function parseFloat(string $value, string $decSep): ?float
    {
        if ($value === '' || $value === '-' || strtolower($value) === 'nan') {
            return null;
        }

        $thousandsSep = $decSep === '.' ? ',' : '.';
        $value = str_replace($thousandsSep, '', $value);

        if ($decSep !== '.') {
            $value = str_replace($decSep, '.', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function parseGps(string $value, string $format, string $decSep): ?float
    {
        $float = $this->parseFloat($value, $decSep);
        if ($float === null) {
            return null;
        }

        if ($format === 'ddmm') {
            return $this->ddmmToDecimal($float);
        }

        return $float;
    }

    /**
     * Parse a combined GPS string in Diamond-S format: "N5005,4265:E01135,2078".
     *
     * @return array{float|null, float|null}
     */
    private function parseCombinedGps(string $raw, string $gpsFormat, string $decSep): array
    {
        if ($raw === '0:0' || $raw === '' || ! str_contains($raw, ':')) {
            return [null, null];
        }

        $parts = explode(':', $raw, 2);
        if (count($parts) !== 2) {
            return [null, null];
        }

        $latStr = ltrim($parts[0], 'NSns');
        $lngStr = ltrim($parts[1], 'EWew');

        $lat = $this->parseFloat($latStr, $decSep);
        $lng = $this->parseFloat($lngStr, $decSep);

        if ($lat === null || $lng === null) {
            return [null, null];
        }

        if ($gpsFormat === 'ddmm') {
            $lat = $this->ddmmToDecimal($lat);
            $lng = $this->ddmmToDecimal($lng);
        }

        if (str_starts_with(strtoupper($parts[0]), 'S')) {
            $lat = -$lat;
        }
        if (str_starts_with(strtoupper($parts[1]), 'W')) {
            $lng = -$lng;
        }

        return [$lat, $lng];
    }

    private function ddmmToDecimal(float $ddmm): float
    {
        $degrees = floor(abs($ddmm) / 100);
        $minutes = abs($ddmm) - $degrees * 100;

        return $degrees + $minutes / 60.0;
    }
}
