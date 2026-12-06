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

$env = readEnv('C:/xampp/htdocs/UPAC/.env');
$pdo = new PDO(
    'mysql:host='.$env['DB_HOST'].';port='.$env['DB_PORT'].';dbname='.$env['DB_DATABASE'].';charset=utf8mb4',
    $env['DB_USERNAME'],
    $env['DB_PASSWORD'] ?? '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

echo 'PRODUCTS_RAW='.(int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn().PHP_EOL;
echo 'PRODUCTS_NOT_DELETED='.(int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')->fetchColumn().PHP_EOL;
echo 'PRODUCTS_SOFT_DELETED='.(int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL')->fetchColumn().PHP_EOL;
echo 'PRODUCT_IMAGES_RAW='.(int) $pdo->query('SELECT COUNT(*) FROM product_images')->fetchColumn().PHP_EOL;
echo 'HERO_MEDIA_RAW='.(int) $pdo->query('SELECT COUNT(*) FROM hero_media')->fetchColumn().PHP_EOL;

$products = $pdo->query('SELECT id, name, slug, sku, status, is_visible, deleted_at FROM products ORDER BY id')->fetchAll();
foreach ($products as $product) {
    echo 'PRODUCT='.json_encode($product, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
}

$images = $pdo->query('SELECT id, product_id, path, is_primary, position FROM product_images ORDER BY id')->fetchAll();
foreach ($images as $image) {
    echo 'IMAGE='.json_encode($image, JSON_UNESCAPED_SLASHES).PHP_EOL;
}

$hero = $pdo->query('SELECT id, type, path, is_active, is_previous FROM hero_media ORDER BY id')->fetchAll();
foreach ($hero as $row) {
    echo 'HERO='.json_encode($row, JSON_UNESCAPED_SLASHES).PHP_EOL;
}
