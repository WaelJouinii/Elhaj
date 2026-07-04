<?php
// ============================================================
// API — Smart Alerts
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = db();
$alerts = [];

// 1. Low Stock (Critical)
$lowStock = $pdo->query("
    SELECT p.name, p.fridge_qty, p.garage_qty, p.min_qty_alert 
    FROM products p 
    WHERE p.is_active=1 AND (p.fridge_qty + p.garage_qty) <= p.min_qty_alert
")->fetchAll();

foreach ($lowStock as $p) {
    $qty = floatval($p['fridge_qty']) + floatval($p['garage_qty']);
    $alerts[] = [
        'type'     => 'danger',
        'icon'     => '⚠️',
        'title'    => 'Low Stock Alert',
        'message'  => "{$p['name']} is running low ({$qty} remaining). Min alert is {$p['min_qty_alert']}.",
        'action'   => 'stock' // Link to stock/purchases page
    ];
}

// 2. Upcoming Events (Today / Tomorrow)
$events = $pdo->query("
    SELECT name, event_date, event_time 
    FROM events 
    WHERE event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY) 
    AND status != 'cancelled'
")->fetchAll();

foreach ($events as $e) {
    $dayStr = ($e['event_date'] == date('Y-m-d')) ? 'Today' : 'Tomorrow';
    $timeStr = substr($e['event_time'], 0, 5);
    $alerts[] = [
        'type'     => 'info',
        'icon'     => '🎉',
        'title'    => "Upcoming Event $dayStr",
        'message'  => "{$e['name']} at $timeStr.",
        'action'   => 'events'
    ];
}

// 3. Pinned Notes
$notes = $pdo->query("SELECT title, updated_at FROM app_notes WHERE is_pinned=1 ORDER BY updated_at DESC LIMIT 3")->fetchAll();
foreach ($notes as $n) {
    $alerts[] = [
        'type'     => 'accent',
        'icon'     => '📌',
        'title'    => 'Pinned Note',
        'message'  => $n['title'],
        'action'   => 'notes'
    ];
}

// 4. Pending Salary (Not paid this month)
// Let's assume a simple check: active staff who haven't had a salary_payments entry this month
$unpaidStaff = $pdo->query("
    SELECT s.name 
    FROM staff s 
    WHERE s.is_active=1 
    AND s.id NOT IN (
        SELECT staff_id FROM salary_payments 
        WHERE YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())
    )
")->fetchAll();

if (date('d') >= 25 && count($unpaidStaff) > 0) {
    $names = array_column($unpaidStaff, 'name');
    $count = count($names);
    $alerts[] = [
        'type'     => 'warning',
        'icon'     => '💰',
        'title'    => 'Pending Salaries',
        'message'  => "$count staff members haven't been paid this month.",
        'action'   => 'staff'
    ];
}

// 5. Old Backup
$lastBackup = $pdo->query("SELECT created_at FROM backups WHERE status='completed' ORDER BY created_at DESC LIMIT 1")->fetchColumn();
if (!$lastBackup) {
    $alerts[] = [
        'type'     => 'warning',
        'icon'     => '💾',
        'title'    => 'No Backups',
        'message'  => 'System has never been backed up!',
        'action'   => 'backup'
    ];
} else {
    $daysOld = (time() - strtotime($lastBackup)) / (60 * 60 * 24);
    if ($daysOld > 7) {
        $alerts[] = [
            'type'     => 'warning',
            'icon'     => '💾',
            'title'    => 'Stale Backup',
            'message'  => 'Last backup is over ' . floor($daysOld) . ' days old.',
            'action'   => 'backup'
        ];
    }
}

// 6. Recent Waste (Last 24h)
$recentWaste = $pdo->query("
    SELECT SUM(qty) as total_qty FROM waste_records WHERE waste_date = CURDATE()
")->fetchColumn();
if (floatval($recentWaste) > 0) {
    $alerts[] = [
        'type'     => 'danger',
        'icon'     => '🗑️',
        'title'    => 'Recent Waste',
        'message'  => floatval($recentWaste) . ' items were recorded as waste today.',
        'action'   => 'waste'
    ];
}

jsonSuccess(['alerts' => $alerts]);
