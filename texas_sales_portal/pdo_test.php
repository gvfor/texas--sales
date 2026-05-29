<?php

try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=texasconnect_sales",
        "root",
        "",
        [
            PDO::ATTR_TIMEOUT => 5
        ]
    );

    echo "CONNECTED SUCCESSFULLY";
} catch (PDOException $e) {
    die("ERROR: " . $e->getMessage());
}