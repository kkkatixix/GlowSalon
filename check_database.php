<?php
$pdo = new PDO(
    "mysql:host=127.0.0.1;dbname=glowsalon;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$tables = ["users", "appointments", "feedback", "gallery", "services"];

foreach ($tables as $table) {
    echo "\n===== $table =====\n";

    $stmt = $pdo->query("DESCRIBE `$table`");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
        echo $column["Field"] . " | " .
             $column["Type"] . " | " .
             $column["Null"] . " | " .
             ($column["Key"] ?: "-") . "\n";
    }
}
