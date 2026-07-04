<?php
// ============================================================
// API — Inventory Purchase History (stock_purchases table)
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

if ($method === 'GET') {
    $from       = $_GET['from']        ?? date('Y-m-01');
    $to         = $_GET['to']          ?? date('Y-m-d');
    $supplierId = intval($_GET['supplier_id'] ?? 0);
    $productId  = intval($_GET['product_id']  ?? 0);

    // Filters for form helpers
    $suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();
    $products  = $pdo->query("SELECT id, name, unit, purchase_price FROM products WHERE is_active=1 ORDER BY name")->fetchAll();

    $sql = "
        SELECT sp.*, p.name AS product_name, p.unit,
               s.name AS supplier_name
        FROM stock_purchases sp
        JOIN products p ON p.id = sp.product_id
        LEFT JOIN suppliers s ON s.id = sp.supplier_id
        WHERE sp.purchase_date BETWEEN ? AND ?
    ";
    $params = [$from, $to];
    if ($supplierId) { $sql .= ' AND sp.supplier_id=?'; $params[] = $supplierId; }
    if ($productId)  { $sql .= ' AND sp.product_id=?';  $params[] = $productId;  }
    $sql .= ' ORDER BY sp.purchase_date DESC, sp.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $purchases   = $stmt->fetchAll();
    $total_spent = array_sum(array_column($purchases, 'total_price'));
    $total_qty   = array_sum(array_column($purchases, 'qty'));

    jsonSuccess([
        'purchases'   => $purchases,
        'suppliers'   => $suppliers,
        'products'    => $products,
        'total_spent' => $total_spent,
        'total_qty'   => $total_qty,
    ]);
}

if ($method === 'POST') {
    requireOpenSession($pdo);
    $productId  = intval($input['product_id']  ?? 0);
    $supplierId = intval($input['supplier_id'] ?? 0) ?: null;
    $qty        = floatval($input['qty']        ?? 0);
    $unitPrice  = floatval($input['unit_price'] ?? 0);
    $date       = $input['purchase_date'] ?? date('Y-m-d');
    $notes      = sanitize($input['notes'] ?? '');

    if (!$productId || $qty <= 0 || $unitPrice < 0) jsonError('Product, quantity and unit price are required');

    $total = $qty * $unitPrice;

    // Insert purchase record
    $pdo->prepare("INSERT INTO stock_purchases (supplier_id, product_id, qty, unit_price, total_price, purchase_date, notes)
                   VALUES (?,?,?,?,?,?,?)")
        ->execute([$supplierId, $productId, $qty, $unitPrice, $total, $date, $notes]);
    $id = (int)$pdo->lastInsertId();

    // Update garage stock
    $pdo->prepare("UPDATE products SET garage_qty = garage_qty + ? WHERE id=?")->execute([$qty, $productId]);

    // Log stock movement
    $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, from_location, to_location, qty, unit_cost, notes)
                   VALUES (?,'purchase','external','garage',?,?,?)")
        ->execute([$productId, $qty, $unitPrice, $notes]);

    // Get product name for timeline
    $pName = $pdo->prepare("SELECT name FROM products WHERE id=?");
    $pName->execute([$productId]);
    $pName = $pName->fetchColumn();
    logTimeline($pdo, 'purchase', 'Inventory Purchase', "Purchased {$qty}x {$pName} @ {$unitPrice} TND", $id);

    jsonSuccess(['id' => $id], 'Purchase recorded and stock updated');
}

if ($method === 'PUT') {
    $id         = intval($input['id']          ?? 0);
    $productId  = intval($input['product_id']  ?? 0);
    $supplierId = intval($input['supplier_id'] ?? 0) ?: null;
    $qty        = floatval($input['qty']        ?? 0);
    $unitPrice  = floatval($input['unit_price'] ?? 0);
    $date       = $input['purchase_date'] ?? date('Y-m-d');
    $notes      = sanitize($input['notes'] ?? '');
    if (!$id || !$productId || $qty <= 0) jsonError('Invalid data');

    // Get old qty to adjust stock delta
    $old = $pdo->prepare("SELECT qty, product_id FROM stock_purchases WHERE id=?");
    $old->execute([$id]);
    $oldRow = $old->fetch();
    if (!$oldRow) jsonError('Purchase not found');

    $delta = $qty - floatval($oldRow['qty']);
    $total = $qty * $unitPrice;

    $pdo->prepare("UPDATE stock_purchases SET supplier_id=?, product_id=?, qty=?, unit_price=?, total_price=?, purchase_date=?, notes=? WHERE id=?")
        ->execute([$supplierId, $productId, $qty, $unitPrice, $total, $date, $notes, $id]);

    // Adjust garage stock by delta
    if ($delta != 0) {
        $pdo->prepare("UPDATE products SET garage_qty = garage_qty + ? WHERE id=?")->execute([$delta, $productId]);
    }
    jsonSuccess(null, 'Purchase updated');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $row = $pdo->prepare("SELECT qty, product_id FROM stock_purchases WHERE id=?");
    $row->execute([$id]);
    $r = $row->fetch();
    if ($r) {
        // Reverse stock addition
        $pdo->prepare("UPDATE products SET garage_qty = GREATEST(0, garage_qty - ?) WHERE id=?")->execute([$r['qty'], $r['product_id']]);
    }
    $pdo->prepare("DELETE FROM stock_purchases WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Purchase deleted and stock reversed');
}
