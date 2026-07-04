<?php
// ============================================================
// API — Dashboard
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = db();

// Today's income (closed orders)
$todayIncome = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(closed_at)=CURDATE() AND status='closed'")->fetchColumn();

// Weekly income
$weekIncome = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE YEARWEEK(closed_at,1)=YEARWEEK(NOW(),1) AND status='closed'")->fetchColumn();

// Monthly income
$monthIncome = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE YEAR(closed_at)=YEAR(NOW()) AND MONTH(closed_at)=MONTH(NOW()) AND status='closed'")->fetchColumn();

// Today's expenses
$todayExpenses = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date=CURDATE()")->fetchColumn();

// Today's profit
$todayProfit = $todayIncome - $todayExpenses;

// Tables
$tableStats = $pdo->query("
  SELECT
    COUNT(*) as total,
    SUM(status='occupied') as occupied,
    SUM(status='reserved') as reserved,
    SUM(status='empty') as empty
  FROM shop_tables
")->fetch();

// Clients served today (distinct closed orders)
$clientsToday = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(closed_at)=CURDATE() AND status='closed'")->fetchColumn();

// Open orders count
$openOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='open'")->fetchColumn();

// Low stock alerts
$lowStock = $pdo->query("
  SELECT p.name, p.fridge_qty, p.garage_qty, p.min_qty_alert, c.icon
  FROM products p
  JOIN categories c ON c.id=p.category_id
  WHERE p.is_active=1 AND (p.fridge_qty + p.garage_qty) <= p.min_qty_alert
  ORDER BY (p.fridge_qty + p.garage_qty) ASC
  LIMIT 8
")->fetchAll();

// Today's events
$todayEvents = $pdo->query("
  SELECT * FROM events WHERE event_date=CURDATE() AND status!='cancelled' ORDER BY event_time
")->fetchAll();

// Staff working today (present attendance)
$staffToday = $pdo->query("
  SELECT s.name, s.position, a.status
  FROM attendance a JOIN staff s ON s.id=a.staff_id
  WHERE a.work_date=CURDATE()
")->fetchAll();

// Daily sales chart (last 7 days)
$dailySales = $pdo->query("
  SELECT DATE(closed_at) as day, COALESCE(SUM(total),0) as total
  FROM orders WHERE status='closed' AND closed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
  GROUP BY DATE(closed_at) ORDER BY day
")->fetchAll();

// Monthly sales chart (last 6 months)
$monthlySales = $pdo->query("
  SELECT DATE_FORMAT(closed_at,'%Y-%m') as month, COALESCE(SUM(total),0) as total
  FROM orders WHERE status='closed' AND closed_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(closed_at,'%Y-%m') ORDER BY month
")->fetchAll();

// Top products
$topProducts = $pdo->query("
  SELECT p.name, SUM(oi.qty) as qty_sold, SUM(oi.subtotal) as revenue
  FROM order_items oi
  JOIN products p ON p.id=oi.product_id
  JOIN orders o ON o.id=oi.order_id
  WHERE o.status='closed'
  GROUP BY oi.product_id ORDER BY qty_sold DESC LIMIT 8
")->fetchAll();

jsonSuccess([
  'today_income'   => floatval($todayIncome),
  'week_income'    => floatval($weekIncome),
  'month_income'   => floatval($monthIncome),
  'today_expenses' => floatval($todayExpenses),
  'today_profit'   => floatval($todayProfit),
  'tables'         => $tableStats,
  'clients_today'  => intval($clientsToday),
  'open_orders'    => intval($openOrders),
  'low_stock'      => $lowStock,
  'today_events'   => $todayEvents,
  'staff_today'    => $staffToday,
  'daily_sales'    => $dailySales,
  'monthly_sales'  => $monthlySales,
  'top_products'   => $topProducts,
]);
