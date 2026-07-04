<?php
// ============================================================
// API — Stock Management
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? '';
$pdo    = db();

// Low stock count (for badge)
if ($action === 'low_count') {
    $count = $pdo->query("
      SELECT COUNT(*) FROM products p
      JOIN categories c ON c.id = p.category_id
      WHERE p.is_active=1 
        AND c.name NOT LIKE '%coffee%' AND c.name NOT LIKE '%café%' AND c.name NOT LIKE '%cafe%' AND c.name NOT LIKE '%tea%' AND c.name NOT LIKE '%thé%' AND c.name NOT LIKE '%hookah%' AND c.name NOT LIKE '%chicha%'
        AND (p.fridge_qty + p.garage_qty) <= p.min_qty_alert
    ")->fetchColumn();
    jsonSuccess(['count' => intval($count)]);
}

if ($method === 'GET') {
    $search = '%' . ($_GET['search'] ?? '') . '%';
    $filter = $_GET['filter'] ?? 'all'; // all | low | garage | fridge

    $sql = "
      SELECT p.*, c.name as category_name, c.icon,
        (p.fridge_qty + p.garage_qty) as total_qty
      FROM products p
      JOIN categories c ON c.id=p.category_id
      WHERE p.is_active=1 AND p.name LIKE ?
        AND c.name NOT LIKE '%coffee%' AND c.name NOT LIKE '%café%' AND c.name NOT LIKE '%cafe%' AND c.name NOT LIKE '%tea%' AND c.name NOT LIKE '%thé%' AND c.name NOT LIKE '%hookah%' AND c.name NOT LIKE '%chicha%'";

    $params = [$search];
    if ($filter === 'low') $sql .= ' AND (p.fridge_qty + p.garage_qty) <= p.min_qty_alert';
    $sql .= ' ORDER BY c.sort_order, p.name';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Latest movements
    $movements = $pdo->query("
      SELECT sm.*, p.name as product_name
      FROM stock_movements sm
      JOIN products p ON p.id=sm.product_id
      ORDER BY sm.created_at DESC LIMIT 30
    ")->fetchAll();

    jsonSuccess(['products' => $products, 'movements' => $movements]);
}

if ($method === 'POST') {
    switch ($action) {
      case 'purchase':
        // Add to garage
        $productId = intval($input['product_id'] ?? 0);
        $qty       = floatval($input['qty']        ?? 0);
        $cost      = floatval($input['unit_cost']  ?? 0);
        if (!$productId || $qty <= 0) jsonError('Invalid data');
        $pdo->prepare("UPDATE products SET garage_qty=garage_qty+? WHERE id=?")->execute([$qty, $productId]);
        $pdo->prepare("
          INSERT INTO stock_movements (product_id,movement_type,from_location,to_location,qty,unit_cost,notes)
          VALUES (?,'purchase','external','garage',?,?,?)")
          ->execute([$productId, $qty, $cost, sanitize($input['notes'] ?? '')]);
        jsonSuccess(null, 'Stock added to garage');
        break;

      case 'to_fridge':
        // Move garage → fridge
        $productId = intval($input['product_id'] ?? 0);
        $qty       = floatval($input['qty']        ?? 0);
        if (!$productId || $qty <= 0) jsonError('Invalid data');
        $garageQty = $pdo->prepare("SELECT garage_qty FROM products WHERE id=?");
        $garageQty->execute([$productId]);
        if ($garageQty->fetchColumn() < $qty) jsonError('Not enough stock in garage');
        $pdo->prepare("UPDATE products SET garage_qty=garage_qty-?, fridge_qty=fridge_qty+? WHERE id=?")
            ->execute([$qty, $qty, $productId]);
        $pdo->prepare("
          INSERT INTO stock_movements (product_id,movement_type,from_location,to_location,qty,notes)
          VALUES (?,'garage_to_fridge','garage','fridge',?,?)")
          ->execute([$productId, $qty, sanitize($input['notes'] ?? '')]);
        jsonSuccess(null, 'Stock moved to fridge');
        break;

      case 'adjustment':
        $productId = intval($input['product_id'] ?? 0);
        $garage    = floatval($input['garage_qty'] ?? 0);
        $fridge    = floatval($input['fridge_qty'] ?? 0);
        $notes     = sanitize($input['notes'] ?? 'Manual adjustment');
        if (!$productId) jsonError('Invalid product');
        $pdo->prepare("UPDATE products SET garage_qty=?, fridge_qty=? WHERE id=?")->execute([$garage, $fridge, $productId]);
        $pdo->prepare("
          INSERT INTO stock_movements (product_id,movement_type,from_location,to_location,qty,notes)
          VALUES (?,'adjustment','external','garage',?,?)")
          ->execute([$productId, $garage + $fridge, $notes]);
        $pName = $pdo->query("SELECT name FROM products WHERE id=$productId")->fetchColumn();
        logTimeline($pdo, 'stock', 'Manual Stock Adjustment', "Adjusted stock for $pName", $productId);
        jsonSuccess(null, 'Stock adjusted');
        break;

      default:
        jsonError('Unknown action');
    }
}
