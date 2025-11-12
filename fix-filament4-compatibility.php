#!/usr/bin/env php
<?php

/**
 * Filament 4 Compatibility Fixer
 *
 * This script updates all Filament Resources and Pages to be compatible with Filament 4:
 * - Changes $navigationIcon from ?string to BackedEnum|string|null
 * - Changes $navigationGroup from ?string to UnitEnum|string|null
 * - Ensures proper use statements are added
 */

$basePath = __DIR__;
$directories = [
    'app/Filament/Admin/Resources',
    'app/Filament/Admin/Pages',
    'app/Filament/SuperAdmin/Resources',
    'app/Filament/SuperAdmin/Pages',
];

$stats = [
    'files_scanned' => 0,
    'files_updated' => 0,
    'errors' => 0,
];

echo "🔍 Scanning for Filament 4 compatibility issues...\n\n";

foreach ($directories as $directory) {
    $fullPath = $basePath . '/' . $directory;

    if (!is_dir($fullPath)) {
        echo "⚠️  Directory not found: $directory\n";
        continue;
    }

    echo "📁 Scanning: $directory\n";

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($fullPath)
    );

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $stats['files_scanned']++;
        $filePath = $file->getPathname();
        $content = file_get_contents($filePath);
        $originalContent = $content;
        $updated = false;

        // Check if file needs updating
        $needsNavigationIcon = preg_match('/protected static \?string \$navigationIcon/', $content);
        $needsNavigationGroup = preg_match('/protected static \?string \$navigationGroup/', $content);

        if (!$needsNavigationIcon && !$needsNavigationGroup) {
            continue;
        }

        echo "  ⚡ Updating: " . basename($filePath) . "\n";

        // Add use statements if needed
        $hasBackedEnum = preg_match('/^use BackedEnum;/m', $content);
        $hasUnitEnum = preg_match('/^use UnitEnum;/m', $content);

        if (($needsNavigationIcon && !$hasBackedEnum) || ($needsNavigationGroup && !$hasUnitEnum)) {
            // Find the position after namespace and existing use statements
            if (preg_match('/(namespace [^;]+;\n\n)(use .+;\n)*/s', $content, $matches, PREG_OFFSET_CAPTURE)) {
                $insertPos = $matches[0][1] + strlen($matches[0][0]);

                $useStatements = '';
                if ($needsNavigationIcon && !$hasBackedEnum) {
                    $useStatements .= "use BackedEnum;\n";
                }
                if ($needsNavigationGroup && !$hasUnitEnum) {
                    $useStatements .= "use UnitEnum;\n";
                }

                // Insert use statements
                $content = substr_replace($content, $useStatements, $insertPos, 0);
                $updated = true;
            }
        }

        // Update navigationIcon
        if ($needsNavigationIcon) {
            $content = preg_replace(
                '/protected static \?string (\$navigationIcon)/',
                'protected static BackedEnum|string|null $1',
                $content
            );
            $updated = true;
        }

        // Update navigationGroup
        if ($needsNavigationGroup) {
            $content = preg_replace(
                '/protected static \?string (\$navigationGroup)/',
                'protected static UnitEnum|string|null $1',
                $content
            );
            $updated = true;
        }

        // Save if changed
        if ($updated && $content !== $originalContent) {
            if (file_put_contents($filePath, $content)) {
                echo "    ✅ Updated successfully\n";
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
    echo "\n✅ All done! Your Filament files are now compatible with Filament 4.\n";
} else {
    echo "\n✅ All files are already compatible with Filament 4.\n";
}
