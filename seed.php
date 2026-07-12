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

$seedsDir = __DIR__ . '/seeds';
$files = glob($seedsDir . '/*.sql');
sort($files);

if (empty($files)) {
    echo "No seed files found.\n";
    exit(0);
}

foreach ($files as $file) {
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

        echo "Seeded: {$basename}\n";
    } else {
        die("Error in {$basename}: " . $con->error . "\n");
    }
}

echo "Done.\n";
$con->close();
