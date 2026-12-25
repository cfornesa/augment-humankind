<?php

declare(strict_types=1);

/**
 * S3-05: add the three reference image columns to art_piece_versions, only the
 * ones that are missing. Safe to run again. Prints no connection value.
 *
 * Usage: php apply-art-piece-version-reference-image-schema.php [path/to/.env]
 * The path defaults to the .env one level above this script. Pass it when the
 * script runs from a place outside the repo (scripts/ is not deployed).
 */

require_once __DIR__ . '/../public/app/helpers/env.php';

ah_load_env_file($argv[1] ?? dirname(__DIR__) . '/.env');

$columns = [
    'reference_image_data' => 'MEDIUMBLOB NULL',
    'reference_image_mime' => 'VARCHAR(64) NULL',
    'reference_image_user_id' => 'VARCHAR(191) NULL',
];

try {
    if (ah_env('DB_NAME') === '' || ah_env('DB_USER') === '') {
        throw new RuntimeException('DB_NAME or DB_USER is not set.');
    }

    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    if (strtolower(ah_env('DB_SSL')) === 'true' && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
    $pdo = new PDO(
        'mysql:host=' . ah_env('DB_HOST', 'localhost') . ';port=' . ah_env('DB_PORT', '3306')
            . ';dbname=' . ah_env('DB_NAME') . ';charset=utf8mb4',
        ah_env('DB_USER'),
        (string) ($_ENV['DB_PASS'] ?? ''),
        $options
    );

    $probe = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $added = [];
    foreach ($columns as $name => $definition) {
        $probe->execute(['art_piece_versions', $name]);
        if ($probe->fetchColumn()) {
            continue;
        }
        $pdo->exec("ALTER TABLE art_piece_versions ADD COLUMN {$name} {$definition}");
        $added[] = $name;
    }

    echo $added === []
        ? "Nothing needed: the reference image columns are already present.\n"
        : 'Added to art_piece_versions: ' . implode(', ', $added) . "\n";
} catch (Throwable $e) {
    // Driver messages can carry the user and host, so only the code is printed.
    $reason = $e instanceof PDOException ? 'database error ' . $e->getCode() : $e->getMessage();
    fwrite(STDERR, 'Reference image schema step failed: ' . $reason . "\n");
    exit(1);
}
