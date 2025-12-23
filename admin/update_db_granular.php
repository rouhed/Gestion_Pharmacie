<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

try {
    $pdo = getDB();
    
    // 1. Drop old column if exists
    try {
        $pdo->exec("ALTER TABLE utilisateurs DROP COLUMN acces_remboursement");
        echo "Old column 'acces_remboursement' dropped.<br>";
    } catch (PDOException $e) {
        // Ignore if valid column check fails, effectively "IF EXISTS"
        echo "Old column 'acces_remboursement' not found or already dropped.<br>";
    }

    // 2. Add new columns
    $columns = [
        'acces_remb_client',
        'acces_remb_facture',
        'acces_remb_manuel'
    ];

    foreach ($columns as $col) {
        try {
            $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN $col TINYINT(1) DEFAULT 0 AFTER role");
            echo "Column '$col' added.<br>";
        } catch (PDOException $e) {
            if ($e->getCode() == '42S21') {
                echo "Column '$col' already exists.<br>";
            } else {
                throw $e;
            }
        }
    }
    
    echo "Database schema updated successfully for Granular Permissions.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
