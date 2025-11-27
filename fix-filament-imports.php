<?php
/**
 * Fix Filament 4 component imports
 * Components are split between two packages:
 * - Layout components (Section, Grid, Tabs) come from Filament\Schemas\Components
 * - Form input components come from Filament\Forms\Components
 */

$resourceFiles = glob('/home/daniel/railsky-app/src/app/Filament/**/*Resource.php', GLOB_BRACE);

foreach ($resourceFiles as $file) {
    $content = file_get_contents($file);
    $originalContent = $content;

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

    // Also need to fix nested Tab component
    $content = preg_replace(
        '/Forms\\\\Components\\\\Tabs\\\\Tab/',
        'Schemas\\Components\\Tabs\\Tab',
        $content
    );

    // Fix instantiation in form methods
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

    if ($content !== $originalContent) {
        file_put_contents($file, $content);
        echo "Fixed: " . basename($file) . "\n";
    }
}

echo "Import fixes completed.\n";