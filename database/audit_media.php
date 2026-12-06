<?php

declare(strict_types=1);

function readEnv(string $path): array
{
    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', $line, $m)) {
            $values[$m[1]] = trim($m[2], " \t\n\r\0\x0B\"'");
        }
    }

    return $values;
}

function relativePath(string $base, string $path): string
{
    return str_replace('\\', '/', substr($path, strlen($base) + 1));
}

function normalizePath(string $path): string
{
    return ltrim(str_replace('\\', '/', $path), '/');
}

$project = 'C:/xampp/upac-deploy/UPAC';
$root = $project;
$sourceEnv = readEnv('C:/xampp/htdocs/UPAC/.env');
$mediaExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'avif', 'ico', 'mp4', 'webm', 'mov', 'pdf'];

$source = new PDO(
    'mysql:host='.$sourceEnv['DB_HOST'].';port='.$sourceEnv['DB_PORT'].';dbname='.$sourceEnv['DB_DATABASE'].';charset=utf8mb4',
    $sourceEnv['DB_USERNAME'],
    $sourceEnv['DB_PASSWORD'] ?? '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$refs = [
    'categories' => $source->query("SELECT id, name, image_path FROM categories WHERE image_path IS NOT NULL AND image_path <> '' ORDER BY id")->fetchAll(),
    'brands' => $source->query("SELECT id, name, logo_path FROM brands WHERE logo_path IS NOT NULL AND logo_path <> '' ORDER BY id")->fetchAll(),
    'hero_media' => $source->query('SELECT id, type, path, size_bytes, is_active, is_previous FROM hero_media ORDER BY id')->fetchAll(),
    'product_images' => $source->query('SELECT id, product_id, path FROM product_images ORDER BY id')->fetchAll(),
    'datasheets' => $source->query("SELECT id, name, datasheet_path FROM products WHERE datasheet_path IS NOT NULL AND datasheet_path <> '' ORDER BY id")->fetchAll(),
];

$directories = ['public', 'storage/app/public', 'storage/app/private'];
$disk = [];
$mediaExtensionsByLower = array_flip($mediaExtensions);

foreach ($directories as $directory) {
    $absolute = $root.'/'.$directory;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS)
    );

    $count = 0;
    $bytes = 0;
    $mediaCount = 0;
    $mediaBytes = 0;

    foreach ($iterator as $file) {
        if (! $file->isFile()) {
            continue;
        }

        $path = $file->getPathname();
        $relative = relativePath($root, $path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $size = $file->getSize();
        $isMedia = isset($mediaExtensionsByLower[$extension]);

        $count++;
        $bytes += $size;

        if ($isMedia) {
            $mediaCount++;
            $mediaBytes += $size;
        }

        $disk[$relative] = [
            'path' => $relative,
            'size' => $size,
            'media' => $isMedia,
            'sha256' => $isMedia && $size > 0 ? hash_file('sha256', $path) : null,
        ];
    }

    $summary[$directory] = [
        'all_files' => $count,
        'all_bytes' => $bytes,
        'media_files' => $mediaCount,
        'media_bytes' => $mediaBytes,
    ];
}

$totalMediaBytes = 0;
$totalMediaFiles = 0;
foreach ($disk as $file) {
    if ($file['media']) {
        $totalMediaFiles++;
        $totalMediaBytes += $file['size'];
    }
}

$resolve = function (string $path, array $candidates) use ($project): ?string {
    $path = normalizePath($path);
    foreach ($candidates as $candidate) {
        $full = $project.'/'.trim($candidate, '/').'/'.$path;
        if (is_file($full)) {
            return normalizePath(trim($candidate, '/').'/'.$path);
        }
    }

    return null;
};

$resolved = [];
$missing = [];

foreach ($refs['categories'] as $row) {
    $found = $resolve($row['image_path'], ['public/images', 'public', 'public/media', 'storage/app/public']);
    $resolved[] = ['type' => 'category', 'id' => $row['id'], 'path' => $row['image_path'], 'disk' => $found];
    if ($found === null) {
        $missing[] = ['type' => 'category', 'id' => $row['id'], 'path' => $row['image_path']];
    }
}

foreach ($refs['brands'] as $row) {
    $found = $resolve($row['logo_path'], ['public/media', 'public', 'storage/app/public']);
    $resolved[] = ['type' => 'brand', 'id' => $row['id'], 'path' => $row['logo_path'], 'disk' => $found];
    if ($found === null) {
        $missing[] = ['type' => 'brand', 'id' => $row['id'], 'path' => $row['logo_path']];
    }
}

foreach ($refs['hero_media'] as $row) {
    $found = $resolve($row['path'], ['storage/app/private', 'public/media', 'public', 'storage/app/public']);
    $resolved[] = ['type' => 'hero_media', 'id' => $row['id'], 'path' => $row['path'], 'disk' => $found];
    if ($found === null) {
        $missing[] = ['type' => 'hero_media', 'id' => $row['id'], 'path' => $row['path']];
    }
}

foreach ($refs['product_images'] as $row) {
    $found = $resolve($row['path'], ['storage/app/public', 'public', 'public/media']);
    $resolved[] = ['type' => 'product_image', 'id' => $row['id'], 'path' => $row['path'], 'disk' => $found];
    if ($found === null) {
        $missing[] = ['type' => 'product_image', 'id' => $row['id'], 'path' => $row['path']];
    }
}

foreach ($refs['datasheets'] as $row) {
    $found = $resolve($row['datasheet_path'], ['storage/app/public', 'public', 'public/media']);
    $resolved[] = ['type' => 'datasheet', 'id' => $row['id'], 'path' => $row['datasheet_path'], 'disk' => $found];
    if ($found === null) {
        $missing[] = ['type' => 'datasheet', 'id' => $row['id'], 'path' => $row['datasheet_path']];
    }
}

$referencedDiskPaths = [];
foreach ($resolved as $row) {
    if ($row['disk'] !== null) {
        $referencedDiskPaths[$row['disk']] = true;
    }
}

$duplicates = [];
foreach ($disk as $file) {
    if ($file['sha256'] !== null) {
        $duplicates[$file['sha256']][] = $file;
    }
}
$duplicates = array_values(array_filter($duplicates, fn (array $files): bool => count($files) > 1));

$unreferencedMedia = [];
foreach ($disk as $file) {
    if ($file['media'] && ! isset($referencedDiskPaths[$file['path']])) {
        $unreferencedMedia[] = $file;
    }
}
usort($unreferencedMedia, fn (array $a, array $b): int => $b['size'] <=> $a['size']);

$output = [
    'db_refs' => [
        'categories' => count($refs['categories']),
        'brands' => count($refs['brands']),
        'hero_media' => count($refs['hero_media']),
        'product_images' => count($refs['product_images']),
        'datasheets' => count($refs['datasheets']),
    ],
    'refs' => $refs,
    'resolved' => $resolved,
    'missing' => $missing,
    'disk_summary' => $summary,
    'total_media_files' => $totalMediaFiles,
    'total_media_bytes' => $totalMediaBytes,
    'duplicates' => $duplicates,
    'unreferenced_media' => $unreferencedMedia,
];

$json = json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
file_put_contents('C:/xampp/upac-deploy/media-audit.json', $json);

echo 'DB_CATEGORIES_WITH_IMAGE='.count($refs['categories']).PHP_EOL;
echo 'DB_BRANDS_WITH_LOGO='.count($refs['brands']).PHP_EOL;
echo 'DB_HERO_MEDIA='.count($refs['hero_media']).PHP_EOL;
echo 'DB_PRODUCT_IMAGES='.count($refs['product_images']).PHP_EOL;
echo 'DB_DATASHEETS='.count($refs['datasheets']).PHP_EOL;
echo 'DISK_TOTAL_MEDIA_FILES='.$totalMediaFiles.PHP_EOL;
echo 'DISK_TOTAL_MEDIA_BYTES='.$totalMediaBytes.PHP_EOL;
foreach ($summary as $directory => $row) {
    echo 'DIR='.$directory.' ALL_FILES='.$row['all_files'].' ALL_BYTES='.$row['all_bytes'].' MEDIA_FILES='.$row['media_files'].' MEDIA_BYTES='.$row['media_bytes'].PHP_EOL;
}
echo 'MISSING_REFERENCES='.count($missing).PHP_EOL;
echo 'UNREFERENCED_MEDIA_FILES='.count($unreferencedMedia).PHP_EOL;
echo 'UNREFERENCED_MEDIA_BYTES='.array_sum(array_column($unreferencedMedia, 'size')).PHP_EOL;
echo 'DUPLICATE_SETS='.count($duplicates).PHP_EOL;
echo 'AUDIT_JSON=C:/xampp/upac-deploy/media-audit.json'.PHP_EOL;
