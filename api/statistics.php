<?php
// ============================================================
// API — Statistics
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$pdo    = db();
$from   = $_GET['from'] ?? date('Y-m-01');
$to     = $_GET['to']   ?? date('Y-m-d');

// Summary
$income   = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='closed' AND DATE(closed_at) BETWEEN ? AND ?");
$income->execute([$from, $to]); $income = floatval($income->fetchColumn());
$expenses = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?");
$expenses->execute([$from, $to]); $expenses = floatval($expenses->fetchColumn());
$profit   = $income - $expenses;
$orders   = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status='closed' AND DATE(closed_at) BETWEEN ? AND ?");
$orders->execute([$from, $to]); $orders = intval($orders->fetchColumn());
$clients  = $orders; // 1 order = 1 client group

// Top products by qty
$topProducts = $pdo->prepare("
  SELECT p.name, c.icon, SUM(oi.qty) as qty_sold, SUM(oi.subtotal) as revenue
  FROM order_items oi
  JOIN products p ON p.id=oi.product_id
  JOIN categories c ON c.id=p.category_id
  JOIN orders o ON o.id=oi.order_id
  WHERE o.status='closed' AND DATE(o.closed_at) BETWEEN ? AND ?
  GROUP BY oi.product_id ORDER BY qty_sold DESC LIMIT 10");
$topProducts->execute([$from, $to]);

// Bottom products
$bottomProducts = $pdo->prepare("
  SELECT p.name, c.icon, SUM(oi.qty) as qty_sold, SUM(oi.subtotal) as revenue
  FROM order_items oi
  JOIN products p ON p.id=oi.product_id
  JOIN categories c ON c.id=p.category_id
  JOIN orders o ON o.id=oi.order_id
  WHERE o.status='closed' AND DATE(o.closed_at) BETWEEN ? AND ?
  GROUP BY oi.product_id ORDER BY qty_sold ASC LIMIT 10");
$bottomProducts->execute([$from, $to]);

// Most profitable tables
$topTables = $pdo->prepare("
  SELECT t.name, SUM(o.total) as revenue, COUNT(o.id) as orders
  FROM orders o LEFT JOIN shop_tables t ON t.id=o.table_id
  WHERE o.status='closed' AND DATE(o.closed_at) BETWEEN ? AND ?
  GROUP BY o.table_id ORDER BY revenue DESC LIMIT 10");
$topTables->execute([$from, $to]);

// Expense by category
$expByCategory = $pdo->prepare("
  SELECT ec.name, ec.icon, SUM(e.amount) as total
  FROM expenses e JOIN expense_categories ec ON ec.id=e.category_id
  WHERE e.expense_date BETWEEN ? AND ?
  GROUP BY e.category_id ORDER BY total DESC");
$expByCategory->execute([$from, $to]);

// Monthly income vs expense (last 12 months)
$monthlyTrend = $pdo->query("
  SELECT DATE_FORMAT(m,'%Y-%m') as month,
    COALESCE((SELECT SUM(total) FROM orders WHERE status='closed' AND DATE_FORMAT(closed_at,'%Y-%m')=DATE_FORMAT(m,'%Y-%m')),0) as income,
    COALESCE((SELECT SUM(amount) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=DATE_FORMAT(m,'%Y-%m')),0) as expenses
  FROM (
    SELECT DATE_SUB(LAST_DAY(NOW()), INTERVAL n MONTH) + INTERVAL 1 DAY as m
    FROM (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
          UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11) nums
  ) months ORDER BY month")->fetchAll();

// Staff attendance this month
$staffAttendance = $pdo->query("
  SELECT s.name, s.position, s.daily_salary,
    COALESCE(SUM(a.status='present'),0) as days_present,
    COALESCE(SUM(a.status='absent'),0)  as days_absent
  FROM staff s
  LEFT JOIN attendance a ON a.staff_id=s.id AND MONTH(a.work_date)=MONTH(NOW()) AND YEAR(a.work_date)=YEAR(NOW())
  WHERE s.is_active=1 GROUP BY s.id ORDER BY s.name")->fetchAll();

// Events summary
$eventStats = $pdo->query("
  SELECT status, COUNT(*) as count, COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(deposit),0) as collected
  FROM events GROUP BY status")->fetchAll();

jsonSuccess([
  'from'            => $from,
  'to'              => $to,
  'income'          => $income,
  'expenses'        => $expenses,
  'profit'          => $profit,
  'orders'          => $orders,
  'clients'         => $clients,
  'avg_order'       => $orders > 0 ? round($income / $orders, 2) : 0,
  'top_products'    => $topProducts->fetchAll(),
  'bottom_products' => $bottomProducts->fetchAll(),
  'top_tables'      => $topTables->fetchAll(),
  'exp_by_category' => $expByCategory->fetchAll(),
  'monthly_trend'   => $monthlyTrend,
  'staff_attendance'=> $staffAttendance,
  'event_stats'     => $eventStats,
]);
