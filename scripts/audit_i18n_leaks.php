<?php

declare(strict_types=1);

/**
 * Read-only audit script for raw translation keys and missing lang() definitions.
 *
 * Usage:
 *   php scripts/audit_i18n_leaks.php [--json]
 */

$rootDir  = dirname(__DIR__);
$langDir  = $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Language' . DIRECTORY_SEPARATOR . 'en';
$scanDirs = [
    $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views',
    $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Controllers',
    $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Helpers',
    $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Libraries',
];

$langMaps    = [];
$systemLang  = $rootDir . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'codeigniter4' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR . 'Language' . DIRECTORY_SEPARATOR . 'en';
foreach ([$systemLang, $langDir] as $dirPath) {
    if (! is_dir($dirPath)) {
        continue;
    }
    foreach (glob($dirPath . DIRECTORY_SEPARATOR . '*.php') ?: [] as $langFile) {
        $fileKey            = pathinfo($langFile, PATHINFO_FILENAME);
        $loaded             = require $langFile;
        $langMaps[$fileKey] = array_merge($langMaps[$fileKey] ?? [], is_array($loaded) ? $loaded : []);
    }
}

$findings = [];

foreach ($scanDirs as $dir) {
    if (! is_dir($dir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $fileInfo) {
        if (! $fileInfo->isFile() || $fileInfo->getExtension() !== 'php') {
            continue;
        }

        $filePath = $fileInfo->getPathname();
        $relPath  = str_replace($rootDir . DIRECTORY_SEPARATOR, '', $filePath);
        $lines    = file($filePath, FILE_IGNORE_NEW_LINES) ?: [];

        foreach ($lines as $index => $line) {
            $lineNo = $index + 1;

            if (preg_match_all('/\blang\(\s*[\'"]([A-Za-z0-9_ \-]+)\.([A-Za-z0-9_.\-]+)[\'"]\s*(?:,|\))/', $line, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $fileKey = $match[1];
                    $itemKey = $match[2];
                    $fullKey = $fileKey . '.' . $itemKey;

                    if (! array_key_exists($fileKey, $langMaps)) {
                        $findings[] = [
                            'file'   => $relPath,
                            'line'   => $lineNo,
                            'key'    => $fullKey,
                            'reason' => "Missing language file: app/Language/en/{$fileKey}.php",
                        ];
                    } elseif (! array_key_exists($itemKey, $langMaps[$fileKey])) {
                        $findings[] = [
                            'file'   => $relPath,
                            'line'   => $lineNo,
                            'key'    => $fullKey,
                            'reason' => "Missing key '{$itemKey}' in app/Language/en/{$fileKey}.php",
                        ];
                    }
                }
            }
        }
    }
}

$asJson = in_array('--json', $argv ?? [], true);
if ($asJson) {
    echo json_encode(['total' => count($findings), 'findings' => $findings], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

echo "OSPOS i18n Leak Audit (read-only)\n";
echo str_repeat('=', 60) . "\n";
echo 'Total candidate findings: ' . count($findings) . "\n\n";

$byFileKey = [];
foreach ($findings as $finding) {
    $prefix               = explode('.', $finding['key'], 2)[0];
    $byFileKey[$prefix][] = $finding;
}
ksort($byFileKey);

foreach ($byFileKey as $prefix => $items) {
    echo "[{$prefix}] (" . count($items) . ")\n";
    foreach ($items as $item) {
        echo "  {$item['file']}:{$item['line']}  {$item['key']}  -- {$item['reason']}\n";
    }
    echo "\n";
}
