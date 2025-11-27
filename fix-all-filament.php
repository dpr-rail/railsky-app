<?php
/**
 * Comprehensive Filament 4 fix script
 * - Fix component imports
 * - Fix deprecated functions
 * - Clean up broken resources
 */

// Find all Filament Resource files
$resourceFiles = array_merge(
    glob('/home/daniel/railsky-app/src/app/Filament/**/*Resource.php', GLOB_BRACE),
    glob('/home/daniel/railsky-app/src/app/Filament/**/*Resource/*.php', GLOB_BRACE)
);

echo "Found " . count($resourceFiles) . " files to process...\n";

foreach ($resourceFiles as $file) {
    $content = file_get_contents($file);
    $originalContent = $content;

    echo "Processing: " . basename($file) . "\n";

    // Fix Schema import - ensure correct Filament\Schemas\Schema
    $content = preg_replace(
        '/use\s+(?:App\\\\Filament\\\\[^\\\\]+\\\\Resources\\\\|Filament\\\\Forms\\\\)Schema;/',
        'use Filament\\Schemas\\Schema;',
        $content
    );

    // Fix Section import
    $content = preg_replace(
        '/use Filament\\\\Forms\\\\Components\\\\Section;/',
        'use Filament\\Schemas\\Components\\Section;',
        $content
    );

    // Fix Grid import
    $content = preg_replace(
        '/use Filament\\\\Forms\\\\Components\\\\Grid;/',
        'use Filament\\Schemas\\Components\\Grid;',
        $content
    );

    // Fix Tabs import
    $content = preg_replace(
        '/use Filament\\\\Forms\\\\Components\\\\Tabs;/',
        'use Filament\\Schemas\\Components\\Tabs;',
        $content
    );

    // Fix usage in code - instantiation
    $content = preg_replace(
        '/Forms\\\\Components\\\\Section::/',
        'Schemas\\Components\\Section::',
        $content
    );

    $content = preg_replace(
        '/Forms\\\\Components\\\\Grid::/',
        'Schemas\\Components\\Grid::',
        $content
    );

    $content = preg_replace(
        '/Forms\\\\Components\\\\Tabs::/',
        'Schemas\\Components\\Tabs::',
        $content
    );

    // Fix nested Tab component
    $content = preg_replace(
        '/Forms\\\\Components\\\\Tabs\\\\Tab/',
        'Schemas\\Components\\Tabs\\Tab',
        $content
    );

    // Fix deprecated title_case() function
    $content = preg_replace(
        '/title_case\s*\(\s*([^)]+)\s*\)/',
        'ucwords(str_replace("_", " ", $1))',
        $content
    );

    // Remove duplicate use statements
    $lines = explode("\n", $content);
    $useStatements = [];
    $filteredLines = [];

    foreach ($lines as $line) {
        if (preg_match('/^use\s+([^;]+);/', $line, $matches)) {
            $useStatement = $matches[1];
            if (!in_array($useStatement, $useStatements)) {
                $useStatements[] = $useStatement;
                $filteredLines[] = $line;
            }
        } else {
            $filteredLines[] = $line;
        }
    }

    $content = implode("\n", $filteredLines);

    if ($content !== $originalContent) {
        file_put_contents($file, $content);
        echo "✓ Fixed: " . basename($file) . "\n";
    } else {
        echo "- No changes: " . basename($file) . "\n";
    }
}

echo "\nAll fixes completed!\n";