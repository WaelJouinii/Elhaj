<?php
// ============================================================
// API — Weather Tracking (daily_weather)
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'history';

    if ($action === 'today') {
        $stmt = $pdo->prepare("SELECT * FROM daily_weather WHERE weather_date = CURDATE()");
        $stmt->execute();
        jsonSuccess(['today' => $stmt->fetch() ?: null]);
    }

    // History
    $from = $_GET['from'] ?? date('Y-m-01');
    $to   = $_GET['to']   ?? date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT dw.*,
               COALESCE(SUM(o.total),0) AS day_income,
               COUNT(o.id)              AS orders_count
        FROM daily_weather dw
        LEFT JOIN orders o ON DATE(o.closed_at) = dw.weather_date AND o.status='closed'
        WHERE dw.weather_date BETWEEN ? AND ?
        GROUP BY dw.id
        ORDER BY dw.weather_date DESC
    ");
    $stmt->execute([$from, $to]);
    jsonSuccess(['history' => $stmt->fetchAll()]);
}

// POST or PUT — upsert today's weather
if ($method === 'POST' || $method === 'PUT') {
    $conditions = sanitize($input['conditions'] ?? '');
    $notes      = sanitize($input['notes']      ?? '');
    $date       = $input['weather_date'] ?? date('Y-m-d');

    if (!$conditions) jsonError('Weather condition is required');

    // Upsert
    $pdo->prepare("
        INSERT INTO daily_weather (weather_date, conditions, notes)
        VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE conditions=VALUES(conditions), notes=VALUES(notes)
    ")->execute([$date, $conditions, $notes]);

    jsonSuccess(null, 'Weather saved');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("DELETE FROM daily_weather WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Weather record deleted');
}
