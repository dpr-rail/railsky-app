<?php
/**
 * Complete Filament 4 fix for ALL panels
 */

// Find all PHP files in all Filament directories
$filamentFiles = [];
$directories = [
    '/home/daniel/railsky-app/src/app/Filament/Admin',
    '/home/daniel/railsky-app/src/app/Filament/SuperAdmin',
    '/home/daniel/railsky-app/src/app/Filament/Resources'
];

foreach ($directories as $dir) {
    if (is_dir($dir)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filamentFiles[] = $file->getPathname();
            }
        }
    }
}

echo "Found " . count($filamentFiles) . " PHP files to process...\n";

foreach ($filamentFiles as $file) {
    $content = file_get_contents($file);
    $originalContent = $content;

    echo "Processing: " . basename($file) . "\n";

    // Fix incorrect Action import (double Filament)
    $content = preg_replace(
        '/use Filament\\\\Filament\\\\Actions\\\\Action;/',
        'use Filament\\Actions\\Action;',
        $content
    );

    // Fix component imports - Layout components go to Schemas
    $content = preg_replace(
        '/use Filament\\\\Forms\\\\Components\\\\Section;/',
        'use Filament\\Schemas\\Components\\Section;',
        $content
    );

    $content = preg_replace(
        '/use Filament\\\\Forms\\\\Components\\\\Grid;/',
        'use Filament\\Schemas\\Components\\Grid;',
        $content
    );

    $content = preg_replace(
        '/use Filament\\\\Forms\\\\Components\\\\Tabs;/',
        'use Filament\\Schemas\\Components\\Tabs;',
        $content
    );

    // Fix usage in code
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

    $content = preg_replace(
        '/Forms\\\\Components\\\\Tabs\\\\Tab/',
        'Schemas\\Components\\Tabs\\Tab',
        $content
    );

    // Fix deprecated functions
    $content = preg_replace(
        '/title_case\s*\(\s*([^)]+)\s*\)/',
        'ucwords(str_replace("_", " ", $1))',
        $content
    );

    // Fix incorrect Schema imports
    $content = preg_replace(
        '/use\s+App\\\\Filament\\\\[^\\\\]+\\\\Resources\\\\Schema;/',
        'use Filament\\Schemas\\Schema;',
        $content
    );

    if ($content !== $originalContent) {
        file_put_contents($file, $content);
        echo "✓ Fixed: " . basename($file) . "\n";
    } else {
        echo "- No changes: " . basename($file) . "\n";
    }
}

echo "\n✅ All Filament panels fixed!\n";