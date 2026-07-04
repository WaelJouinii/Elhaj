<?php
// ============================================================
// API — Waste Management
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

$reasons = ['Broken', 'Expired', 'Damaged', 'Lost', 'Employee consumption', 'Other'];

if ($method === 'GET') {
    $from      = $_GET['from']   ?? date('Y-m-01');
    $to        = $_GET['to']     ?? date('Y-m-d');
    $reason    = $_GET['reason'] ?? '';
    $productId = intval($_GET['product_id'] ?? 0);

    $products = $pdo->query("SELECT id, name, unit FROM products WHERE is_active=1 ORDER BY name")->fetchAll();

    $sql = "
        SELECT wr.*, p.name AS product_name, p.unit
        FROM waste_records wr
        JOIN products p ON p.id = wr.product_id
        WHERE wr.waste_date BETWEEN ? AND ?
    ";
    $params = [$from, $to];
    if ($reason)    { $sql .= ' AND wr.reason=?';      $params[] = $reason; }
    if ($productId) { $sql .= ' AND wr.product_id=?';  $params[] = $productId; }
    $sql .= ' ORDER BY wr.waste_date DESC, wr.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records   = $stmt->fetchAll();
    $total_qty = array_sum(array_column($records, 'qty'));

    // By reason breakdown
    $breakdown = [];
    foreach ($records as $r) {
        $breakdown[$r['reason']] = ($breakdown[$r['reason']] ?? 0) + floatval($r['qty']);
    }

    jsonSuccess([
        'records'   => $records,
        'products'  => $products,
        'reasons'   => $reasons,
        'total_qty' => $total_qty,
        'breakdown' => $breakdown,
    ]);
}

if ($method === 'POST') {
    requireOpenSession($pdo);
    $productId = intval($input['product_id'] ?? 0);
    $qty       = floatval($input['qty']       ?? 0);
    $reason    = $input['reason']    ?? 'Other';
    $date      = $input['waste_date']?? date('Y-m-d');
    $notes     = sanitize($input['notes'] ?? '');

    if (!$productId || $qty <= 0) jsonError('Product and quantity are required');
    if (!in_array($reason, $reasons)) jsonError('Invalid reason');

    // Decrease stock (from garage first, then fridge)
    $stock = $pdo->prepare("SELECT garage_qty, fridge_qty FROM products WHERE id=?");
    $stock->execute([$productId]);
    $row = $stock->fetch();
    if (!$row) jsonError('Product not found');

    $garage = floatval($row['garage_qty']);
    $fridge = floatval($row['fridge_qty']);
    $remaining = $qty;

    $newGarage = max(0, $garage - $remaining);
    $reduced   = $garage - $newGarage;
    $remaining -= $reduced;
    $newFridge = max(0, $fridge - $remaining);

    $pdo->prepare("UPDATE products SET garage_qty=?, fridge_qty=? WHERE id=?")->execute([$newGarage, $newFridge, $productId]);

    // Insert waste record
    $pdo->prepare("INSERT INTO waste_records (product_id, qty, reason, waste_date, notes) VALUES (?,?,?,?,?)")
        ->execute([$productId, $qty, $reason, $date, $notes]);
    $id = (int)$pdo->lastInsertId();

    // Log stock movement
    $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, from_location, to_location, qty, notes)
                   VALUES (?,'waste','garage','waste',?,?)")
        ->execute([$productId, $qty, "Waste: $reason — $notes"]);

    $pName = $pdo->prepare("SELECT name FROM products WHERE id=?");
    $pName->execute([$productId]);
    $pName = $pName->fetchColumn();
    logTimeline($pdo, 'waste', 'Waste Recorded', "Waste: {$qty}x {$pName} ({$reason})", $id);

    jsonSuccess(['id' => $id], 'Waste recorded and stock updated');
}

if ($method === 'PUT') {
    $id        = intval($input['id']         ?? 0);
    $productId = intval($input['product_id'] ?? 0);
    $qty       = floatval($input['qty']       ?? 0);
    $reason    = $input['reason']    ?? 'Other';
    $date      = $input['waste_date']?? date('Y-m-d');
    $notes     = sanitize($input['notes'] ?? '');
    if (!$id || !$productId || $qty <= 0) jsonError('Invalid data');

    // Get old qty to adjust stock
    $old = $pdo->prepare("SELECT qty, product_id FROM waste_records WHERE id=?");
    $old->execute([$id]);
    $oldRow = $old->fetch();
    if (!$oldRow) jsonError('Waste record not found');

    $delta = floatval($oldRow['qty']) - $qty; // positive = stock returned, negative = more removed
    $pdo->prepare("UPDATE waste_records SET product_id=?, qty=?, reason=?, waste_date=?, notes=? WHERE id=?")
        ->execute([$productId, $qty, $reason, $date, $notes, $id]);

    // Restore/reduce garage stock by delta
    if ($delta != 0) {
        $pdo->prepare("UPDATE products SET garage_qty = GREATEST(0, garage_qty + ?) WHERE id=?")->execute([$delta, $productId]);
    }
    jsonSuccess(null, 'Waste record updated');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $row = $pdo->prepare("SELECT qty, product_id FROM waste_records WHERE id=?");
    $row->execute([$id]);
    $r = $row->fetch();
    if ($r) {
        // Restore stock to garage
        $pdo->prepare("UPDATE products SET garage_qty = garage_qty + ? WHERE id=?")->execute([$r['qty'], $r['product_id']]);
    }
    $pdo->prepare("DELETE FROM waste_records WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Waste record deleted and stock restored');
}
