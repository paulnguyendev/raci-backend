<?php

require 'vendor/autoload.php';

$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$pdo = new PDO(
    'pgsql:host=' . $_ENV['DB_HOST'] . ';port=' . $_ENV['DB_PORT'] . ';dbname=' . $_ENV['DB_DATABASE'],
    $_ENV['DB_USERNAME'],
    $_ENV['DB_PASSWORD']
);

// Check users table
echo "=== USERS TABLE ===\n";
$result = $pdo->query("SELECT column_name, data_type, udt_name FROM information_schema.columns WHERE table_name = 'users' ORDER BY ordinal_position");
foreach ($result as $row) {
    echo "{$row['column_name']}: {$row['data_type']} ({$row['udt_name']})\n";
}

// Check tasks table
echo "\n=== TASKS TABLE ===\n";
$result = $pdo->query("SELECT column_name, data_type, udt_name FROM information_schema.columns WHERE table_name = 'tasks' ORDER BY ordinal_position");
foreach ($result as $row) {
    echo "{$row['column_name']}: {$row['data_type']} ({$row['udt_name']})\n";
}

// Check task_comments table
echo "\n=== TASK_COMMENTS TABLE ===\n";
$result = $pdo->query("SELECT column_name, data_type, udt_name FROM information_schema.columns WHERE table_name = 'task_comments' ORDER BY ordinal_position");
foreach ($result as $row) {
    echo "{$row['column_name']}: {$row['data_type']} ({$row['udt_name']})\n";
}

// Check notifications table
echo "\n=== NOTIFICATIONS TABLE ===\n";
$result = $pdo->query("SELECT column_name, data_type, udt_name FROM information_schema.columns WHERE table_name = 'notifications' ORDER BY ordinal_position");
foreach ($result as $row) {
    echo "{$row['column_name']}: {$row['data_type']} ({$row['udt_name']})\n";
}

echo "\n✅ Schema check complete!\n";

