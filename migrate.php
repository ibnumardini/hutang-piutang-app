<?php

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$con = new mysqli(
    $_ENV['DB_HOST'],
    $_ENV['DB_USER'],
    $_ENV['DB_PASS'],
    $_ENV['DB_NAME']
);

if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error . "\n");
}

$con->query("CREATE TABLE IF NOT EXISTS `migrations` (
    `id` int NOT NULL AUTO_INCREMENT,
    `file` varchar(255) NOT NULL,
    `executed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `file` (`file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;");

$result = $con->query("SELECT file FROM migrations");
$executed = [];
while ($row = $result->fetch_assoc()) {
    $executed[] = $row['file'];
}

$migrationsDir = __DIR__ . '/migrations';
$files = glob($migrationsDir . '/*.sql');
sort($files);

$pending = [];
foreach ($files as $file) {
    $basename = basename($file);
    if (!in_array($basename, $executed)) {
        $pending[] = $file;
    }
}

if (empty($pending)) {
    echo "No pending migrations.\n";
    exit(0);
}

foreach ($pending as $file) {
    $basename = basename($file);
    $sql = file_get_contents($file);

    if ($con->multi_query($sql)) {
        do {
            if ($result = $con->store_result()) {
                $result->free();
            }
        } while ($con->more_results() && $con->next_result());

        if ($con->errno) {
            die("Error in {$basename}: " . $con->error . "\n");
        }

        $con->query("INSERT INTO migrations (file) VALUES ('" . $con->real_escape_string($basename) . "')");
        echo "Migrated: {$basename}\n";
    } else {
        die("Error in {$basename}: " . $con->error . "\n");
    }
}

echo "Done.\n";
$con->close();
