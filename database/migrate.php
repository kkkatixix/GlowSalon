<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Database;

try {
    $pdo = Database::connect();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS migration_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $migrationName = '001_create_migration_history';

    $stmt = $pdo->prepare(
        'SELECT id FROM migration_history WHERE migration = ?'
    );
    $stmt->execute([$migrationName]);

    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare(
            'INSERT INTO migration_history (migration) VALUES (?)'
        );
        $stmt->execute([$migrationName]);
        echo "Миграция выполнена: $migrationName\n";
    } else {
        echo "Миграция уже выполнена: $migrationName\n";
    }

    echo "Миграции завершены успешно.\n";

} catch (PDOException $e) {
    echo "Ошибка миграции: " . $e->getMessage() . "\n";
    exit(1);
}