<?php
// ============================================================
// API — Daily Session
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? (json_decode(file_get_contents('php://input'), true)['action'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

switch ($action) {

  case 'status':
    $row = $pdo->query("SELECT * FROM daily_sessions WHERE session_date = CURDATE()")->fetch();
    jsonSuccess($row ?: ['status' => 'closed']);
    break;

  case 'open':
    // Check if already open today
    $existing = $pdo->query("SELECT id, status FROM daily_sessions WHERE session_date = CURDATE()")->fetch();
    if ($existing && $existing['status'] === 'open') {
      jsonError('A session is already open for today.');
    }
    $cash = floatval($input['opening_cash'] ?? 0);
    if ($existing && $existing['status'] === 'closed') {
      // Reopen existing closed session
      $stmt = $pdo->prepare("UPDATE daily_sessions SET status='open', opening_cash=?, closed_at=NULL WHERE id=?");
      $stmt->execute([$cash, $existing['id']]);
      logTimeline($pdo, 'session', 'Session Reopened', "Cash: $cash TND", $existing['id']);
      jsonSuccess(['id' => $existing['id']], 'Session reopened successfully');
    } else {
      // Create new session
      $stmt = $pdo->prepare("INSERT INTO daily_sessions (session_date, opening_cash, status) VALUES (CURDATE(), ?, 'open')");
      $stmt->execute([$cash]);
      $id = (int)$pdo->lastInsertId();
      logTimeline($pdo, 'session', 'Session Opened', "Cash: $cash TND", $id);
      jsonSuccess(['id' => $id], 'Session opened successfully');
    }
    break;

  case 'close':
    $row = $pdo->query("SELECT * FROM daily_sessions WHERE session_date = CURDATE() AND status='open'")->fetch();
    if (!$row) jsonError('No open session found for today.');

    // Calculate totals
    $income   = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(closed_at)=CURDATE() AND status='closed'")->fetchColumn();
    $expenses = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date=CURDATE()")->fetchColumn();
    $profit   = $income - $expenses;
    $closingCash = floatval($input['closing_cash'] ?? 0);
    $notes   = sanitize($input['notes'] ?? '');

    $stmt = $pdo->prepare("
      UPDATE daily_sessions
      SET status='closed', closing_cash=?, total_income=?, total_expenses=?, profit=?, notes=?, closed_at=NOW()
      WHERE id=?");
    $stmt->execute([$closingCash, $income, $expenses, $profit, $notes, $row['id']]);

    // Build end-of-day report
    $lowStock = $pdo->query("
      SELECT name, fridge_qty, min_qty_alert
      FROM products WHERE is_active=1 AND (fridge_qty + garage_qty) <= min_qty_alert
    ")->fetchAll();

    $orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(closed_at)=CURDATE() AND status='closed'")->fetchColumn();
    logTimeline($pdo, 'session', 'Session Closed', "Income: $income TND, Profit: $profit TND", $row['id']);
    jsonSuccess([
      'income'      => $income,
      'expenses'    => $expenses,
      'profit'      => $profit,
      'closing_cash'=> $closingCash,
      'expected_cash'=> floatval($row['opening_cash']) + floatval($income),
      'orders_count'=> $orders,
      'low_stock'   => $lowStock,
    ], 'Session closed');
    break;

  case 'report':
    $date = $_GET['date'] ?? date('Y-m-d');
    $row  = $pdo->prepare("SELECT * FROM daily_sessions WHERE session_date=?");
    $row->execute([$date]);
    $session = $row->fetch();

    $income   = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(closed_at)=? AND status='closed'");
    $income->execute([$date]);
    $expenses = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date=?");
    $expenses->execute([$date]);

    jsonSuccess([
      'session'  => $session,
      'income'   => $income->fetchColumn(),
      'expenses' => $expenses->fetchColumn(),
    ]);
    break;

  default:
    jsonError('Unknown action', 404);
}
