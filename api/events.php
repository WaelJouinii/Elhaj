<?php
// ============================================================
// API — Events
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

switch ($method) {
  case 'GET':
    $filter = $_GET['filter'] ?? 'upcoming'; // upcoming|all|past
    $sql = "SELECT * FROM events WHERE 1=1";
    if ($filter === 'upcoming') $sql .= " AND event_date >= CURDATE() AND status='upcoming'";
    elseif ($filter === 'past')     $sql .= " AND event_date < CURDATE()";
    $sql .= " ORDER BY event_date, event_time";
    jsonSuccess($pdo->query($sql)->fetchAll());
    break;

  case 'POST':
    $name  = sanitize($input['name'] ?? '');
    $date  = $input['event_date'] ?? '';
    if (!$name || !$date) jsonError('Name and date are required');
    $total  = floatval($input['total_amount'] ?? 0);
    $deposit = floatval($input['deposit'] ?? 0);
    $stmt = $pdo->prepare("
      INSERT INTO events (name,event_date,event_time,description,participants,customer_name,customer_phone,
        reserved_tables,deposit,remaining,total_amount,status)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
      $name, $date, $input['event_time'] ?? null,
      sanitize($input['description'] ?? ''),
      intval($input['participants'] ?? 0),
      sanitize($input['customer_name'] ?? ''),
      sanitize($input['customer_phone'] ?? ''),
      sanitize($input['reserved_tables'] ?? ''),
      $deposit, $total - $deposit, $total,
      sanitize($input['status'] ?? 'upcoming'),
    ]);
    jsonSuccess(['id' => $pdo->lastInsertId()], 'Event created');
    break;

  case 'PUT':
    $id   = intval($input['id'] ?? 0);
    $name = sanitize($input['name'] ?? '');
    if (!$id || !$name) jsonError('Invalid data');
    $total   = floatval($input['total_amount'] ?? 0);
    $deposit = floatval($input['deposit'] ?? 0);
    $stmt = $pdo->prepare("
      UPDATE events SET name=?,event_date=?,event_time=?,description=?,participants=?,customer_name=?,
        customer_phone=?,reserved_tables=?,deposit=?,remaining=?,total_amount=?,status=?
      WHERE id=?");
    $stmt->execute([
      $name, $input['event_date'] ?? '', $input['event_time'] ?? null,
      sanitize($input['description'] ?? ''),
      intval($input['participants'] ?? 0),
      sanitize($input['customer_name'] ?? ''),
      sanitize($input['customer_phone'] ?? ''),
      sanitize($input['reserved_tables'] ?? ''),
      $deposit, $total - $deposit, $total,
      sanitize($input['status'] ?? 'upcoming'),
      $id,
    ]);
    jsonSuccess(null, 'Event updated');
    break;

  case 'DELETE':
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("DELETE FROM events WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Event deleted');
    break;

  default:
    jsonError('Method not allowed', 405);
}
