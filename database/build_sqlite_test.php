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

$sourceEnv = readEnv('C:/xampp/htdocs/UPAC/.env');
$targetEnv = readEnv('C:/xampp/upac-deploy/UPAC/.env');
$targetPath = $targetEnv['DB_DATABASE'] ?? 'C:/xampp/upac-deploy/UPAC/database/upac-test.sqlite';

if (is_file($targetPath)) {
    fwrite(STDERR, "TARGET_EXISTS=1\n");
    exit(2);
}

$pdo = new PDO('sqlite:'.$targetPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('PRAGMA busy_timeout = 5000');

$schema = <<<'SQL'
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR NOT NULL,
    email VARCHAR NOT NULL UNIQUE,
    email_verified_at DATETIME NULL,
    password VARCHAR NOT NULL,
    remember_token VARCHAR NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    role VARCHAR NOT NULL DEFAULT 'customer'
);
CREATE INDEX users_role_index ON users(role);

CREATE TABLE password_reset_tokens (
    email VARCHAR PRIMARY KEY,
    token VARCHAR NOT NULL,
    created_at DATETIME NULL
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR NOT NULL,
    slug VARCHAR NOT NULL UNIQUE,
    description TEXT NULL,
    image_path VARCHAR NULL,
    parent_id INTEGER NULL,
    status VARCHAR NOT NULL DEFAULT 'active',
    display_order INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE RESTRICT
);
CREATE INDEX categories_parent_id_status_index ON categories(parent_id, status);

CREATE TABLE brands (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR NOT NULL UNIQUE,
    slug VARCHAR NOT NULL UNIQUE,
    logo_path VARCHAR NULL,
    status VARCHAR NOT NULL DEFAULT 'active',
    display_order INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);
CREATE INDEX brands_status_display_order_index ON brands(status, display_order);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    brand_id INTEGER NULL,
    name VARCHAR NOT NULL,
    slug VARCHAR NOT NULL UNIQUE,
    sku VARCHAR NOT NULL UNIQUE,
    description TEXT NULL,
    status VARCHAR NOT NULL DEFAULT 'draft',
    is_visible TINYINT NOT NULL DEFAULT 1,
    stock INTEGER NOT NULL DEFAULT 0,
    meta_title VARCHAR NULL,
    meta_description VARCHAR NULL,
    datasheet_path VARCHAR NULL,
    manual_badges TEXT NULL,
    rupture_activated_at DATETIME NULL,
    published_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT
);
CREATE INDEX products_category_id_status_index ON products(category_id, status);
CREATE INDEX products_status_created_at_index ON products(status, created_at);

CREATE TABLE product_images (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    path VARCHAR NOT NULL,
    alt VARCHAR NULL,
    width INTEGER NULL,
    height INTEGER NULL,
    is_primary TINYINT NOT NULL DEFAULT 0,
    position INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX product_images_product_id_path_unique ON product_images(product_id, path);
CREATE INDEX product_images_product_id_position_index ON product_images(product_id, position);

CREATE TABLE product_specs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    label VARCHAR NOT NULL,
    value TEXT NOT NULL,
    position INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
CREATE INDEX product_specs_product_id_position_index ON product_specs(product_id, position);

CREATE TABLE hero_media (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type VARCHAR NOT NULL,
    path VARCHAR NOT NULL UNIQUE,
    original_name VARCHAR NOT NULL,
    alt VARCHAR NULL,
    mime_type VARCHAR NOT NULL,
    size_bytes INTEGER NOT NULL,
    checksum VARCHAR NOT NULL,
    width INTEGER NULL,
    height INTEGER NULL,
    duration_seconds INTEGER NULL,
    uploaded_by INTEGER NULL,
    is_active TINYINT NOT NULL DEFAULT 0,
    is_previous TINYINT NOT NULL DEFAULT 0,
    activated_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE INDEX hero_media_is_active_is_previous_index ON hero_media(is_active, is_previous);
CREATE INDEX hero_media_checksum_index ON hero_media(checksum);

CREATE TABLE migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    migration VARCHAR NOT NULL,
    batch INTEGER NOT NULL
);
SQL;

$pdo->exec($schema);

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

$pdo->exec('PRAGMA foreign_keys = OFF');
$pdo->beginTransaction();

$insertRows = function (string $table, array $rows) use ($pdo): void {
    if ($rows === []) {
        return;
    }

    $columns = array_keys($rows[0]);
    $quoted = array_map(fn (string $column): string => '"'.str_replace('"', '""', $column).'"', $columns);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $sql = 'INSERT INTO "'.str_replace('"', '""', $table).'" ('.implode(', ', $quoted).') VALUES ('.$placeholders.')';
    $statement = $pdo->prepare($sql);

    foreach ($rows as $row) {
        $statement->execute(array_values($row));
    }
};

$categories = $source->query('SELECT * FROM categories ORDER BY (parent_id IS NOT NULL), id')->fetchAll();
$brands = $source->query('SELECT * FROM brands ORDER BY id')->fetchAll();
$admins = $source->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id")->fetchAll();

$insertRows('categories', $categories);
$insertRows('brands', $brands);
$insertRows('users', $admins);

$migrationNames = [
    '0001_01_01_000000_create_users_table',
    '0001_01_01_000001_create_cache_table',
    '0001_01_01_000002_create_jobs_table',
    '2026_11_15_110001_add_role_to_users_table',
    '2026_11_15_110002_create_categories_table',
    '2026_11_15_110003_create_products_table',
    '2026_11_15_110004_create_product_images_table',
    '2026_11_18_000001_create_brands_table',
    '2026_11_18_000002_add_brand_id_to_products_table',
    '2026_11_19_010001_create_product_specs_table',
    '2026_11_19_010002_add_catalog_details_to_products_table',
    '2026_11_19_010003_drop_warranty_sav_from_products_table',
    '2026_11_24_000001_add_visibility_fields_to_products_table',
    '2026_11_24_000002_drop_product_price_columns',
    '2026_12_01_000001_create_hero_media_table',
];

$migrationInsert = $pdo->prepare('INSERT INTO migrations (migration, batch) VALUES (?, 1)');
foreach ($migrationNames as $migration) {
    $migrationInsert->execute([$migration]);
}

$pdo->commit();
$pdo->exec('PRAGMA foreign_keys = ON');

$counts = [];
foreach (['users', 'categories', 'brands', 'products', 'product_images', 'product_specs', 'hero_media', 'migrations'] as $table) {
    $counts[$table] = (int) $pdo->query('SELECT COUNT(*) FROM "'.$table.'"')->fetchColumn();
}

$fkViolations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
$integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
$sqliteVersion = $pdo->query('SELECT sqlite_version()')->fetchColumn();

$adminAlgorithms = [];
foreach ($admins as $admin) {
    $info = password_get_info((string) $admin['password']);
    $adminAlgorithms[] = $info['algoName'] ?? 'unknown';
}

echo 'TARGET_PATH='.$targetPath.PHP_EOL;
echo 'SQLITE_VERSION='.$sqliteVersion.PHP_EOL;
echo 'INTEGRITY='.$integrity.PHP_EOL;
echo 'FK_VIOLATIONS='.count($fkViolations).PHP_EOL;
foreach ($counts as $table => $count) {
    echo strtoupper($table).'='.$count.PHP_EOL;
}
echo 'ADMIN_PASSWORD_ALGOS='.implode(',', array_unique($adminAlgorithms)).PHP_EOL;
