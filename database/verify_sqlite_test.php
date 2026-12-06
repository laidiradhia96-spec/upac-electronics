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
$targetPath = $targetEnv['DB_DATABASE'];

$source = new PDO(
    'mysql:host='.$sourceEnv['DB_HOST'].';port='.$sourceEnv['DB_PORT'].';dbname='.$sourceEnv['DB_DATABASE'].';charset=utf8mb4',
    $sourceEnv['DB_USERNAME'],
    $sourceEnv['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$target = new PDO('sqlite:'.$targetPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$normalise = function (array $rows): string {
    usort($rows, fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));

    return hash('sha256', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
};

$sourceCategories = $source->query('SELECT * FROM categories ORDER BY id')->fetchAll();
$targetCategories = $target->query('SELECT * FROM categories ORDER BY id')->fetchAll();
$sourceBrands = $source->query('SELECT * FROM brands ORDER BY id')->fetchAll();
$targetBrands = $target->query('SELECT * FROM brands ORDER BY id')->fetchAll();
$sourceAdmins = $source->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id")->fetchAll();
$targetAdmins = $target->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id")->fetchAll();

$sourceAdminHash = $sourceAdmins[0]['password'] ?? '';
$targetAdminHash = $targetAdmins[0]['password'] ?? '';

echo 'CATEGORY_ROWS_MATCH='.(($normalise($sourceCategories) === $normalise($targetCategories)) ? 'True' : 'False').PHP_EOL;
echo 'BRAND_ROWS_MATCH='.(($normalise($sourceBrands) === $normalise($targetBrands)) ? 'True' : 'False').PHP_EOL;
echo 'ADMIN_ROWS_MATCH='.(($normalise($sourceAdmins) === $normalise($targetAdmins)) ? 'True' : 'False').PHP_EOL;
echo 'ADMIN_HASH_MATCH='.(($sourceAdminHash !== '' && hash_equals($sourceAdminHash, $targetAdminHash)) ? 'True' : 'False').PHP_EOL;
echo 'ADMIN_HASH_ALGO='.(password_get_info($targetAdminHash)['algoName'] ?? 'unknown').PHP_EOL;
echo 'TOP_LEVEL_CATEGORIES='.(int) $target->query('SELECT COUNT(*) FROM categories WHERE parent_id IS NULL')->fetchColumn().PHP_EOL;
echo 'SUBCATEGORIES='.(int) $target->query('SELECT COUNT(*) FROM categories WHERE parent_id IS NOT NULL')->fetchColumn().PHP_EOL;
echo 'CATEGORIES_WITH_PARENT='.(int) $target->query('SELECT COUNT(*) FROM categories WHERE parent_id IS NOT NULL')->fetchColumn().PHP_EOL;
