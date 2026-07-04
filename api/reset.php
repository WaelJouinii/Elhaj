<?php
// ============================================================
// API — Reset System Data
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    // Disable foreign key checks for truncation
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // Truncate transaction tables
    $tables = [
        'orders',
        'order_items',
        'stock_movements',
        'attendance',
        'salary_payments',
        'daily_sessions',
        'expenses',
        'events'
    ];

    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE $table");
    }

    // Reset table statuses to empty
    $pdo->exec("UPDATE shop_tables SET status='empty'");

    // Reset stock quantities to 0
    $pdo->exec("UPDATE products SET fridge_qty=0, garage_qty=0");

    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    $pdo->commit();
    jsonSuccess(null, 'System has been successfully reset.');

} catch (Exception $e) {
    $pdo->rollBack();
    // Re-enable foreign key checks in case of error
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    jsonError('Reset failed: ' . $e->getMessage());
}
