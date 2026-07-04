<?php
// ============================================================
// API — Daily Sells
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

// ── GET: list sells for a given date (default today) ──────────
if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        $date = $_GET['date'] ?? date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT ds.*, p.name AS product_name, p.unit, c.name AS category_name, c.icon AS category_icon
            FROM daily_sells ds
            JOIN products p ON p.id = ds.product_id
            JOIN categories c ON c.id = p.category_id
            WHERE ds.sell_date = ?
            ORDER BY ds.created_at DESC
        ");
        $stmt->execute([$date]);
        $sells = $stmt->fetchAll();

        // Summary for the day
        $total_revenue = array_sum(array_column($sells, 'total_revenue'));
        $total_items = array_sum(array_column($sells, 'qty'));

        jsonSuccess([
            'sells'         => $sells,
            'total_revenue' => $total_revenue,
            'total_items'   => $total_items,
            'date'          => $date,
        ]);
    }

    if ($action === 'products') {
        // Return all active products for the dropdown
        $rows = $pdo->query("
            SELECT p.id, p.name, p.unit, p.selling_price, c.name AS cat_name, c.icon AS cat_icon
            FROM products p
            JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = 1
            ORDER BY c.sort_order, p.name
        ")->fetchAll();
        jsonSuccess(['products' => $rows]);
    }

    if ($action === 'summary') {
        // Date-range summary (for stats)
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT ds.sell_date,
                   SUM(ds.qty)           AS total_qty,
                   SUM(ds.total_revenue) AS total_revenue,
                   COUNT(*)              AS entries
            FROM daily_sells ds
            WHERE ds.sell_date BETWEEN ? AND ?
            GROUP BY ds.sell_date
            ORDER BY ds.sell_date DESC
        ");
        $stmt->execute([$from, $to]);
        jsonSuccess(['summary' => $stmt->fetchAll()]);
    }
}

// ── POST: add a sell entry ────────────────────────────────────
if ($method === 'POST') {
    requireOpenSession($pdo);
    $product_id = intval($input['product_id'] ?? 0);
    $qty        = floatval($input['qty']        ?? 0);
    $unit_price = floatval($input['unit_price'] ?? 0);
    $date       = $input['sell_date'] ?? date('Y-m-d');
    $notes      = sanitize($input['notes'] ?? '');

    if (!$product_id || $qty <= 0) jsonError('Product and quantity are required');
    if ($unit_price < 0)           jsonError('Price cannot be negative');

    // If unit_price not provided, fallback to selling_price
    if ($unit_price == 0) {
        $row = $pdo->prepare("SELECT selling_price FROM products WHERE id=?");
        $row->execute([$product_id]);
        $unit_price = floatval($row->fetchColumn() ?? 0);
    }

    $stmt = $pdo->prepare("
        INSERT INTO daily_sells (sell_date, product_id, qty, unit_price, notes)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$date, $product_id, $qty, $unit_price, $notes]);
    jsonSuccess(['id' => $pdo->lastInsertId()], 'Sell entry recorded');
}

// ── PUT: update a sell entry ──────────────────────────────────
if ($method === 'PUT') {
    $id         = intval($input['id']         ?? 0);
    $product_id = intval($input['product_id'] ?? 0);
    $qty        = floatval($input['qty']       ?? 0);
    $unit_price = floatval($input['unit_price']?? 0);
    $date       = $input['sell_date'] ?? date('Y-m-d');
    $notes      = sanitize($input['notes'] ?? '');

    if (!$id || !$product_id || $qty <= 0) jsonError('Invalid data');

    $pdo->prepare("
        UPDATE daily_sells SET product_id=?, qty=?, unit_price=?, sell_date=?, notes=?
        WHERE id=?
    ")->execute([$product_id, $qty, $unit_price, $date, $notes, $id]);
    jsonSuccess(null, 'Entry updated');
}

// ── DELETE: remove a sell entry ───────────────────────────────
if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("DELETE FROM daily_sells WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Entry deleted');
}
