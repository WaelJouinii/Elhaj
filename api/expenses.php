<?php
// ============================================================
// API — Expenses
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

if ($method === 'GET') {
    $from   = $_GET['from'] ?? date('Y-m-01');
    $to     = $_GET['to']   ?? date('Y-m-d');
    $cat    = intval($_GET['category_id'] ?? 0);
    $cats   = $pdo->query("SELECT * FROM expense_categories ORDER BY name")->fetchAll();
    $sql    = "SELECT e.*, ec.name as cat_name, ec.icon FROM expenses e JOIN expense_categories ec ON ec.id=e.category_id
               WHERE e.expense_date BETWEEN ? AND ?";
    $params = [$from, $to];
    if ($cat) { $sql .= ' AND e.category_id=?'; $params[] = $cat; }
    $sql .= ' ORDER BY e.expense_date DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $expenses = $stmt->fetchAll();
    $total = array_sum(array_column($expenses, 'amount'));
    jsonSuccess(['expenses' => $expenses, 'categories' => $cats, 'total' => $total]);
}

if ($method === 'POST') {
    requireOpenSession($pdo);
    $cat    = intval($input['category_id'] ?? 0);
    $amount = floatval($input['amount'] ?? 0);
    $date   = $input['expense_date'] ?? date('Y-m-d');
    if (!$cat || $amount <= 0) jsonError('Category and amount are required');
    $stmt = $pdo->prepare("INSERT INTO expenses (category_id,amount,expense_date,description) VALUES (?,?,?,?)");
    $stmt->execute([$cat, $amount, $date, sanitize($input['description'] ?? '')]);
    $id = (int)$pdo->lastInsertId();
    logTimeline($pdo, 'expense', 'Expense Recorded', "Expense of " . $amount . " TND", $id);
    jsonSuccess(['id' => $id], 'Expense recorded');
}

if ($method === 'PUT') {
    $id  = intval($input['id'] ?? 0);
    $cat = intval($input['category_id'] ?? 0);
    $amt = floatval($input['amount'] ?? 0);
    if (!$id || !$cat || $amt <= 0) jsonError('Invalid data');
    $pdo->prepare("UPDATE expenses SET category_id=?,amount=?,expense_date=?,description=? WHERE id=?")
        ->execute([$cat, $amt, $input['expense_date'] ?? date('Y-m-d'), sanitize($input['description']??''), $id]);
    jsonSuccess(null, 'Expense updated');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Expense deleted');
}
