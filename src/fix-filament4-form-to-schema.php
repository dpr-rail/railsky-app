#!/usr/bin/env php
<?php

/**
 * Filament 4 Form → Schema Migration
 *
 * Updates all Filament Resources to use Schema instead of deprecated Form:
 * - Changes: use Filament\Forms\Form → use Filament\Schemas\Schema
 * - Changes: form(Form $form): Form → form(Schema $schema): Schema
 * - Changes: return $form → return $schema
 */

$basePath = __DIR__;
$directories = [
    'app/Filament/Admin/Resources',
    'app/Filament/SuperAdmin/Resources',
];

$stats = [
    'files_scanned' => 0,
    'files_updated' => 0,
    'errors' => 0,
];

echo "🔍 Scanning for Form → Schema migration...\n\n";

foreach ($directories as $directory) {
    $fullPath = $basePath . '/' . $directory;

    if (!is_dir($fullPath)) {
        echo "⚠️  Directory not found: $directory\n";
        continue;
    }

    echo "📁 Scanning: $directory\n";

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($fullPath),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php' || $file->isDir()) {
            continue;
        }

        $stats['files_scanned']++;
        $filePath = $file->getPathname();
        $content = file_get_contents($filePath);
        $originalContent = $content;
        $updated = false;

        // Check if file uses old Form class
        if (!preg_match('/use Filament\\\\Forms\\\\Form;/', $content)) {
            continue;
        }

        echo "  ⚡ Migrating: " . basename($filePath) . "\n";

        // 1. Replace use statement
        if (preg_match('/use Filament\\\\Forms\\\\Form;/', $content)) {
            $content = preg_replace(
                '/use Filament\\\\Forms\\\\Form;/',
                'use Filament\\Schemas\\Schema;',
                $content
            );
            $updated = true;
            echo "    ✓ Updated use statement\n";
        }

        // 2. Replace form method signature
        if (preg_match('/public static function form\(Form \$form\): Form/', $content)) {
            $content = preg_replace(
                '/public static function form\(Form \$form\): Form/',
                'public static function form(Schema $schema): Schema',
                $content
            );
            $updated = true;
            echo "    ✓ Updated form() signature\n";
        }

        // 3. Replace return $form with return $schema
        if (preg_match('/return \$form/', $content)) {
            $content = preg_replace(
                '/return \$form/',
                'return $schema',
                $content
            );
            $updated = true;
            echo "    ✓ Updated return statement\n";
        }

        // Save if changed
        if ($updated && $content !== $originalContent) {
            if (file_put_contents($filePath, $content)) {
                echo "    ✅ Migrated successfully\n";
                $stats['files_updated']++;
            } else {
                echo "    ❌ Failed to write file\n";
                $stats['errors']++;
            }
        }
    }
}

echo "\n";
echo "═══════════════════════════════════════════\n";
echo "📊 Summary:\n";
echo "   Files scanned: {$stats['files_scanned']}\n";
echo "   Files updated: {$stats['files_updated']}\n";
echo "   Errors: {$stats['errors']}\n";
echo "═══════════════════════════════════════════\n";

if ($stats['files_updated'] > 0) {
    echo "\n✨ Running optimize:clear to apply changes...\n";
    system('php artisan optimize:clear');
    echo "\n✅ All done! Form → Schema migration complete.\n";
} else {
    echo "\n✅ All files already migrated to Schema.\n";
}
