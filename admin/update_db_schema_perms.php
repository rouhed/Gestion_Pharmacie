<?php
require_once 'config/config.php';

try {
    $pdo = getDB();
    
    // Add column if not exists
    $sql = "ALTER TABLE utilisateurs ADD COLUMN acces_remboursement TINYINT(1) DEFAULT 0 AFTER role";
    
    try {
        $pdo->exec($sql);
        echo "Column 'acces_remboursement' added successfully.";
    } catch (PDOException $e) {
        if ($e->getCode() == '42S21') { // Duplicate column name
            echo "Column 'acces_remboursement' already exists.";
        } else {
            throw $e;
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
