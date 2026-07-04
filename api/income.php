<?php
// ============================================================
// API — Income (Sales History)
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$pdo    = db();
$from   = $_GET['from'] ?? date('Y-m-01');
$to     = $_GET['to']   ?? date('Y-m-d');
$period = $_GET['period'] ?? 'custom'; // today|week|month|year|custom

if ($period === 'today') { $from = $to = date('Y-m-d'); }
elseif ($period === 'week')  { $from = date('Y-m-d', strtotime('monday this week')); $to = date('Y-m-d'); }
elseif ($period === 'month') { $from = date('Y-m-01'); $to = date('Y-m-d'); }
elseif ($period === 'year')  { $from = date('Y-01-01'); $to = date('Y-m-d'); }

// Orders in range
$orders = $pdo->prepare("
  SELECT o.*, t.name as table_name,
    (SELECT COUNT(*) FROM order_items WHERE order_id=o.id) as item_count
  FROM orders o
  LEFT JOIN shop_tables t ON t.id=o.table_id
  WHERE o.status='closed' AND DATE(o.closed_at) BETWEEN ? AND ?
  ORDER BY o.closed_at DESC");
$orders->execute([$from, $to]);
$orderList = $orders->fetchAll();

// Totals
$totals = $pdo->prepare("
  SELECT COALESCE(SUM(total),0) as income, COUNT(*) as count,
    COALESCE(AVG(total),0) as avg_order
  FROM orders WHERE status='closed' AND DATE(closed_at) BETWEEN ? AND ?");
$totals->execute([$from, $to]);
$t = $totals->fetch();

// Daily breakdown
$daily = $pdo->prepare("
  SELECT DATE(closed_at) as day, SUM(total) as total, COUNT(*) as count
  FROM orders WHERE status='closed' AND DATE(closed_at) BETWEEN ? AND ?
  GROUP BY DATE(closed_at) ORDER BY day");
$daily->execute([$from, $to]);

// Per-table breakdown
$byTable = $pdo->prepare("
  SELECT t.name, COALESCE(SUM(o.total),0) as total, COUNT(*) as count
  FROM orders o LEFT JOIN shop_tables t ON t.id=o.table_id
  WHERE o.status='closed' AND DATE(o.closed_at) BETWEEN ? AND ?
  GROUP BY o.table_id ORDER BY total DESC LIMIT 10");
$byTable->execute([$from, $to]);

jsonSuccess([
  'from'        => $from,
  'to'          => $to,
  'income'      => floatval($t['income']),
  'count'       => intval($t['count']),
  'avg_order'   => floatval($t['avg_order']),
  'orders'      => $orderList,
  'daily'       => $daily->fetchAll(),
  'by_table'    => $byTable->fetchAll(),
]);
