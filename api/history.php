<?php
// ============================================================
// API â€” History Calendar
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = db();
$action = $_GET['action'] ?? '';

switch ($action) {
  case 'list':
    $month = $_GET['month'] ?? date('Y-m');
    $startDate = $month . '-01';
    $endDate = date('Y-m-t', strtotime($startDate));

    $sessions = $pdo->prepare("SELECT * FROM daily_sessions WHERE session_date BETWEEN ? AND ?");
    $sessions->execute([$startDate, $endDate]);
    $results = $sessions->fetchAll();

    jsonSuccess($results);
    break;

  case 'report':
    $date = $_GET['date'];
    if (!$date) jsonError('Date required');

    $row  = $pdo->prepare("SELECT * FROM daily_sessions WHERE session_date=?");
    $row->execute([$date]);
    $session = $row->fetch();
    if (!$session) {
      jsonError('No session found for this date', 404);
    }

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
