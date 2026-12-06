<?php

declare(strict_types=1);

$project = 'C:/xampp/upac-deploy/UPAC';
$audit = json_decode((string) file_get_contents('C:/xampp/upac-deploy/media-audit.json'), true, 512, JSON_THROW_ON_ERROR);

$codeRoots = ['app', 'config', 'database', 'resources', 'routes'];
$codeFiles = [];
foreach ($codeRoots as $root) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($project.'/'.$root, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (! $file->isFile()) {
            continue;
        }

        $extension = strtolower($file->getExtension());
        if (in_array($extension, ['php', 'js', 'css', 'json'], true)) {
            $codeFiles[] = $file->getPathname();
        }
    }
}

$code = [];
foreach ($codeFiles as $file) {
    $code[] = [
        'path' => str_replace('\\', '/', substr($file, strlen($project) + 1)),
        'text' => (string) file_get_contents($file),
    ];
}

$dbPaths = [];
foreach ($audit['resolved'] as $row) {
    if ($row['disk'] !== null) {
        $dbPaths[$row['disk']] = true;
    }
}

$diskFiles = [];
foreach ($audit['disk_summary'] as $directory => $summary) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($project.'/'.$directory, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (! $file->isFile()) {
            continue;
        }

        $extension = strtolower($file->getExtension());
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'avif', 'ico', 'mp4', 'webm', 'mov', 'pdf'], true)) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($project) + 1));
        $diskFiles[$relative] = [
            'path' => $relative,
            'size' => $file->getSize(),
            'basename' => $file->getFilename(),
            'sha256' => hash_file('sha256', $file->getPathname()),
        ];
    }
}

$needles = function (string $path, string $basename): array {
    $candidates = [$path, $basename];

    foreach (['public/', 'storage/app/public/', 'storage/app/private/'] as $prefix) {
        if (str_starts_with($path, $prefix)) {
            $candidates[] = substr($path, strlen($prefix));
        }
    }

    $candidates = array_values(array_unique(array_filter($candidates)));
    $encoded = [];
    foreach ($candidates as $candidate) {
        $encoded[] = str_replace(' ', '%20', $candidate);
    }

    return array_values(array_unique(array_merge($candidates, $encoded)));
};

$codeReferences = [];
foreach ($diskFiles as $relative => $file) {
    $matches = [];
    foreach ($code as $source) {
        $haystack = str_replace('\\', '/', $source['text']);
        foreach ($needles($relative, $file['basename']) as $needle) {
            if ($needle !== '' && stripos($haystack, $needle) !== false) {
                $matches[$source['path']] = true;
                break;
            }
        }
    }

    if ($matches !== []) {
        $codeReferences[$relative] = array_keys($matches);
    }
}

$unreferenced = [];
$unreferencedBytes = 0;
$referencedCodeBytes = 0;
$referencedDbBytes = 0;

foreach ($diskFiles as $relative => $file) {
    $isDb = isset($dbPaths[$relative]);
    $isCode = isset($codeReferences[$relative]);

    if ($isDb) {
        $referencedDbBytes += $file['size'];
    }

    if ($isCode) {
        $referencedCodeBytes += $file['size'];
    }

    if (! $isDb && ! $isCode) {
        $unreferenced[$relative] = $file;
        $unreferencedBytes += $file['size'];
    }
}

uasort($unreferenced, fn (array $a, array $b): int => $b['size'] <=> $a['size']);

$output = [
    'code_references' => $codeReferences,
    'db_paths' => array_keys($dbPaths),
    'unreferenced' => array_values($unreferenced),
    'unreferenced_bytes' => $unreferencedBytes,
    'referenced_db_bytes' => $referencedDbBytes,
    'referenced_code_bytes' => $referencedCodeBytes,
    'duplicate_files' => array_values(array_filter($audit['duplicates'], fn (array $group): bool => count($group) > 1)),
];

file_put_contents('C:/xampp/upac-deploy/media-references.json', json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo 'MEDIA_FILES='.count($diskFiles).PHP_EOL;
echo 'DB_REFERENCED_FILES='.count($dbPaths).PHP_EOL;
echo 'CODE_REFERENCED_FILES='.count($codeReferences).PHP_EOL;
echo 'REFERENCED_DB_BYTES='.$referencedDbBytes.PHP_EOL;
echo 'REFERENCED_CODE_BYTES='.$referencedCodeBytes.PHP_EOL;
echo 'UNREFERENCED_FILES='.count($unreferenced).PHP_EOL;
echo 'UNREFERENCED_BYTES='.$unreferencedBytes.PHP_EOL;
echo 'CODE_REFERENCE_ROWS='.array_sum(array_map('count', $codeReferences)).PHP_EOL;
echo 'OUTPUT=C:/xampp/upac-deploy/media-references.json'.PHP_EOL;
