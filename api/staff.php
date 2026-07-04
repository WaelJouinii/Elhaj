<?php
// ============================================================
// API — Staff
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? '';
$pdo    = db();

// Attendance / payroll actions
if ($action === 'attendance') {
    if ($method === 'GET') {
        $date = $_GET['date'] ?? date('Y-m-d');
        $rows = $pdo->query("
          SELECT s.*, a.status as att_status, a.work_date
          FROM staff s
          LEFT JOIN attendance a ON a.staff_id=s.id AND a.work_date='$date'
          WHERE s.is_active=1 ORDER BY s.name")->fetchAll();
        jsonSuccess($rows);
    }
    if ($method === 'POST') {
        requireOpenSession($pdo);
        $staffId = intval($input['staff_id'] ?? 0);
        $date    = sanitize($input['work_date'] ?? date('Y-m-d'));
        $status  = sanitize($input['status'] ?? 'present');
        $stmt = $pdo->prepare("
          INSERT INTO attendance (staff_id,work_date,status)
          VALUES (?,?,?)
          ON DUPLICATE KEY UPDATE status=?");
        $stmt->execute([$staffId, $date, $status, $status]);
        jsonSuccess(null, 'Attendance recorded');
    }
}

if ($action === 'payroll') {
    $staffId = intval($_GET['staff_id'] ?? 0);
    if (!$staffId) jsonError('Invalid staff ID');
    $s = $pdo->prepare("SELECT * FROM staff WHERE id=?");
    $s->execute([$staffId]);
    $staff = $s->fetch();
    $present = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE staff_id=? AND status='present' AND MONTH(work_date)=MONTH(NOW()) AND YEAR(work_date)=YEAR(NOW())");
    $present->execute([$staffId]);
    $days = intval($present->fetchColumn());
    $earned = $days * floatval($staff['daily_salary']);
    $paid = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM salary_payments WHERE staff_id=? AND MONTH(paid_at)=MONTH(NOW()) AND YEAR(paid_at)=YEAR(NOW())");
    $paid->execute([$staffId]);
    $paidAmt = floatval($paid->fetchColumn());
    jsonSuccess(['days' => $days, 'earned' => $earned, 'paid' => $paidAmt, 'remaining' => $earned - $paidAmt, 'staff' => $staff]);
}

if ($action === 'pay') {
    requireOpenSession($pdo);
    $staffId = intval($input['staff_id'] ?? 0);
    $amount  = floatval($input['amount'] ?? 0);
    $notes   = sanitize($input['notes'] ?? '');
    if (!$staffId || $amount <= 0) jsonError('Invalid data');
    $pdo->prepare("INSERT INTO salary_payments (staff_id,amount,notes,period_from,period_to) VALUES (?,?,?,?,?)")
        ->execute([$staffId, $amount, $notes, $input['period_from'] ?? null, $input['period_to'] ?? null]);
    jsonSuccess(null, 'Payment recorded');
}

if ($action === 'payments') {
    $staffId = intval($_GET['staff_id'] ?? 0);
    if (!$staffId) jsonError('Invalid');
    $rows = $pdo->prepare("SELECT * FROM salary_payments WHERE staff_id=? ORDER BY paid_at DESC LIMIT 20");
    $rows->execute([$staffId]);
    jsonSuccess($rows->fetchAll());
}

// Standard CRUD
switch ($method) {
  case 'GET':
    if ($action) break;
    $rows = $pdo->query("SELECT * FROM staff WHERE is_active=1 ORDER BY name")->fetchAll();
    jsonSuccess($rows);
    break;

  case 'POST':
    if ($action) break;
    $name = sanitize($input['name'] ?? '');
    if (!$name) jsonError('Name is required');
    $stmt = $pdo->prepare("INSERT INTO staff (name,phone,position,daily_salary) VALUES (?,?,?,?)");
    $stmt->execute([$name, sanitize($input['phone']??''), sanitize($input['position']??''), floatval($input['daily_salary']??0)]);
    jsonSuccess(['id' => $pdo->lastInsertId()], 'Staff member added');
    break;

  case 'PUT':
    if ($action) break;
    $id = intval($input['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("UPDATE staff SET name=?,phone=?,position=?,daily_salary=? WHERE id=?")
        ->execute([sanitize($input['name']??''), sanitize($input['phone']??''), sanitize($input['position']??''), floatval($input['daily_salary']??0), $id]);
    jsonSuccess(null, 'Staff updated');
    break;

  case 'DELETE':
    if ($action) break;
    $id = intval($_GET['id'] ?? 0);
    $pdo->prepare("UPDATE staff SET is_active=0 WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Staff removed');
    break;
}
