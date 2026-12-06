<?php

declare(strict_types=1);

$action = $argv[1] ?? 'state';
$dbPath = 'C:/xampp/upac-deploy/UPAC/database/upac-test.sqlite';
$pdo = new PDO('sqlite:'.$dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

$testEmail = 'deploy-test-admin@invalid.local';

if ($action === 'create-admin') {
    $password = getenv('UPAC_TEST_ADMIN_PASSWORD');
    if (! is_string($password) || strlen($password) < 20) {
        fwrite(STDERR, "TEST_PASSWORD_INVALID\n");
        exit(2);
    }

    $existing = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $existing->execute([$testEmail]);
    if ($existing->fetchColumn() !== false) {
        fwrite(STDERR, "TEST_ADMIN_EXISTS\n");
        exit(3);
    }

    $statement = $pdo->prepare('INSERT INTO users (name, email, password, role, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
    $statement->execute([
        'Deploy Test Admin',
        $testEmail,
        password_hash($password, PASSWORD_BCRYPT),
        'admin',
        date('Y-m-d H:i:s'),
        date('Y-m-d H:i:s'),
    ]);

    echo 'TEST_ADMIN_ID='.$pdo->lastInsertId().PHP_EOL;
    exit(0);
}

if ($action === 'delete-admin') {
    $statement = $pdo->prepare('DELETE FROM users WHERE email = ?');
    $statement->execute([$testEmail]);
    echo 'TEST_ADMIN_DELETED='.$statement->rowCount().PHP_EOL;
    exit(0);
}

if ($action === 'purge-test-product') {
    $statement = $pdo->prepare('DELETE FROM products WHERE slug = ?');
    $statement->execute(['test-deployment-product']);
    echo 'TEST_PRODUCT_PURGED='.$statement->rowCount().PHP_EOL;
    exit(0);
}

if ($action === 'product-debug') {
    $products = $pdo->query('SELECT id, slug, status, is_visible, deleted_at FROM products ORDER BY id')->fetchAll();
    echo 'PRODUCT_ROWS='.json_encode($products, JSON_UNESCAPED_SLASHES).PHP_EOL;
    exit(0);
}

echo 'USERS='.(int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn().PHP_EOL;
echo 'ADMINS='.(int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn().PHP_EOL;
echo 'TEST_ADMIN_PRESENT='.(int) $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'deploy-test-admin@invalid.local'")->fetchColumn().PHP_EOL;
echo 'PRODUCTS='.(int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn().PHP_EOL;
echo 'PRODUCTS_NOT_DELETED='.(int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')->fetchColumn().PHP_EOL;
echo 'PRODUCTS_SOFT_DELETED='.(int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL')->fetchColumn().PHP_EOL;
echo 'PRODUCT_IMAGES='.(int) $pdo->query('SELECT COUNT(*) FROM product_images')->fetchColumn().PHP_EOL;
echo 'PRODUCT_SPECS='.(int) $pdo->query('SELECT COUNT(*) FROM product_specs')->fetchColumn().PHP_EOL;

$product = $pdo->query('SELECT id, slug FROM products ORDER BY id LIMIT 1')->fetch();
if ($product) {
    echo 'PRODUCT_ID='.$product['id'].PHP_EOL;
    echo 'PRODUCT_SLUG='.$product['slug'].PHP_EOL;
}
