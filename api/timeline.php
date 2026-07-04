<?php
// ============================================================
// API — Timeline Events
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = db();

if ($method === 'GET') {
    $from     = $_GET['from']     ?? date('Y-m-d', strtotime('-7 days'));
    $to       = $_GET['to']       ?? date('Y-m-d');
    $category = $_GET['category'] ?? '';
    $search   = '%' . ($_GET['search'] ?? '') . '%';

    $sql = "
        SELECT * FROM timeline_events 
        WHERE DATE(created_at) BETWEEN ? AND ?
        AND (description LIKE ? OR activity_type LIKE ?)
    ";
    $params = [$from, $to, $search, $search];

    if ($category) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY created_at DESC LIMIT 500";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
    
    // Available categories for filter
    $categories = $pdo->query("SELECT DISTINCT category FROM timeline_events ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

    jsonSuccess(['events' => $events, 'categories' => $categories]);
}
