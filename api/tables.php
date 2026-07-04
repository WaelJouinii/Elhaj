<?php
// ============================================================
// API — Tables
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? '';
$pdo    = db();

// GET: list all tables with their active order
if ($method === 'GET' && !$action) {
    $rows = $pdo->query("
      SELECT t.*,
        o.id as order_id, o.total as order_total, o.opened_at,
        (SELECT COUNT(*) FROM order_items WHERE order_id=o.id) as item_count
      FROM shop_tables t
      LEFT JOIN orders o ON o.table_id=t.id AND o.status='open'
      ORDER BY t.id
    ")->fetchAll();
    jsonSuccess($rows);
}

// GET single table with order items
if ($method === 'GET' && $action === 'detail') {
    $id = intval($_GET['id'] ?? 0);
    $table = $pdo->prepare("SELECT * FROM shop_tables WHERE id=?");
    $table->execute([$id]);
    $t = $table->fetch();
    if (!$t) jsonError('Table not found', 404);

    $order = $pdo->prepare("SELECT * FROM orders WHERE table_id=? AND status='open' LIMIT 1");
    $order->execute([$id]);
    $o = $order->fetch();
    $items = [];
    if ($o) {
        $stmt = $pdo->prepare("
          SELECT oi.*, p.name, p.selling_price, p.unit
          FROM order_items oi JOIN products p ON p.id=oi.product_id
          WHERE oi.order_id=?");
        $stmt->execute([$o['id']]);
        $items = $stmt->fetchAll();
    }
    jsonSuccess(['table' => $t, 'order' => $o, 'items' => $items]);
}

// GET order detail by order ID
if ($method === 'GET' && $action === 'order_detail') {
    $orderId = intval($_GET['order_id'] ?? 0);
    $order = $pdo->prepare("SELECT * FROM orders WHERE id=?");
    $order->execute([$orderId]);
    $o = $order->fetch();
    if (!$o) jsonError('Order not found', 404);

    $stmt = $pdo->prepare("
        SELECT oi.*, p.name, p.selling_price, p.unit
        FROM order_items oi JOIN products p ON p.id=oi.product_id
        WHERE oi.order_id=?");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll();
    jsonSuccess(['order' => $o, 'items' => $items]);
}

// POST: open table / add item / remove item / set status
if ($method === 'POST') {
    requireOpenSession($pdo);
    switch ($action) {
      case 'open':
        $id = intval($input['id'] ?? 0);
        if ($id > 0) {
            $existing = $pdo->prepare("SELECT id FROM orders WHERE table_id=? AND status='open'");
            $existing->execute([$id]);
            if ($existing->fetch()) jsonError('Table already has an open order.');
            $pdo->prepare("UPDATE shop_tables SET status='occupied' WHERE id=?")->execute([$id]);
            $stmt = $pdo->prepare("INSERT INTO orders (table_id, order_type, status) VALUES (?,'dine_in','open')");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO orders (table_id, order_type, status) VALUES (NULL,'takeaway','open')");
            $stmt->execute();
        }
        jsonSuccess(['order_id' => $pdo->lastInsertId()], $id > 0 ? 'Table opened' : 'Takeaway order started');
        break;

      case 'add_item':
        $orderId   = intval($input['order_id']   ?? 0);
        $productId = intval($input['product_id'] ?? 0);
        $qty       = floatval($input['qty']       ?? 1);
        if (!$orderId || !$productId) jsonError('Missing order or product');

        // Get price
        $prod = $pdo->prepare("SELECT p.selling_price, p.fridge_qty, c.name as category_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.id=?");
        $prod->execute([$productId]);
        $p = $prod->fetch();
        if (!$p) jsonError('Product not found');

        $isExempt = preg_match('/coffee|cafe|café|tea|thé|hookah|chicha/i', $p['category_name']);

        // Check fridge stock
        if (!$isExempt && $p['fridge_qty'] < $qty) jsonError('Not enough stock in fridge');

        // Upsert order item
        $existing = $pdo->prepare("SELECT id, qty FROM order_items WHERE order_id=? AND product_id=?");
        $existing->execute([$orderId, $productId]);
        $ei = $existing->fetch();
        if ($ei) {
            $newQty = $ei['qty'] + $qty;
            $pdo->prepare("UPDATE order_items SET qty=?, subtotal=? WHERE id=?")
                ->execute([$newQty, $newQty * $p['selling_price'], $ei['id']]);
        } else {
            $pdo->prepare("INSERT INTO order_items (order_id,product_id,qty,unit_price,subtotal) VALUES (?,?,?,?,?)")
                ->execute([$orderId, $productId, $qty, $p['selling_price'], $qty * $p['selling_price']]);
        }
        // Deduct from fridge
        if (!$isExempt) {
            $pdo->prepare("UPDATE products SET fridge_qty=fridge_qty-? WHERE id=?")->execute([$qty, $productId]);
        }
        // Update order total
        _recalcOrder($pdo, $orderId);
        jsonSuccess(null, 'Item added');
        break;

      case 'remove_item':
        $itemId = intval($input['item_id'] ?? 0);
        $item   = $pdo->prepare("SELECT * FROM order_items WHERE id=?");
        $item->execute([$itemId]);
        $it = $item->fetch();
        if (!$it) jsonError('Item not found');
        // Restore stock
        $cat = $pdo->prepare("SELECT c.name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.id=?");
        $cat->execute([$it['product_id']]);
        $catName = $cat->fetchColumn();
        $isExempt = preg_match('/coffee|cafe|café|tea|thé|hookah|chicha/i', $catName);

        if (!$isExempt) {
            $pdo->prepare("UPDATE products SET fridge_qty=fridge_qty+? WHERE id=?")->execute([$it['qty'], $it['product_id']]);
        }
        $pdo->prepare("DELETE FROM order_items WHERE id=?")->execute([$itemId]);
        _recalcOrder($pdo, $it['order_id']);
        jsonSuccess(null, 'Item removed');
        break;

      case 'update_qty':
        $itemId = intval($input['item_id'] ?? 0);
        $newQty = floatval($input['qty']     ?? 1);
        if ($newQty <= 0) jsonError('Invalid quantity');
        $item = $pdo->prepare("SELECT * FROM order_items WHERE id=?");
        $item->execute([$itemId]);
        $it = $item->fetch();
        if (!$it) jsonError('Item not found');
        $diff = $newQty - $it['qty'];
        // Check stock if increasing
        $cat = $pdo->prepare("SELECT p.fridge_qty, c.name as category_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.id=?");
        $cat->execute([$it['product_id']]);
        $pData = $cat->fetch();
        $isExempt = preg_match('/coffee|cafe|café|tea|thé|hookah|chicha/i', $pData['category_name']);

        if ($diff > 0 && !$isExempt) {
            if ($pData['fridge_qty'] < $diff) jsonError('Not enough stock');
        }
        if (!$isExempt) {
            $pdo->prepare("UPDATE products SET fridge_qty=fridge_qty-? WHERE id=?")->execute([$diff, $it['product_id']]);
        }
        $pdo->prepare("UPDATE order_items SET qty=?, subtotal=unit_price*? WHERE id=?")->execute([$newQty, $newQty, $itemId]);
        _recalcOrder($pdo, $it['order_id']);
        jsonSuccess(null, 'Quantity updated');
        break;

      case 'close':
        $orderId  = intval($input['order_id'] ?? 0);
        $method2  = sanitize($input['payment_method'] ?? 'cash');
        $discount = floatval($input['discount'] ?? 0);
        $order = $pdo->prepare("SELECT * FROM orders WHERE id=? AND status='open'");
        $order->execute([$orderId]);
        $o = $order->fetch();
        if (!$o) jsonError('Order not found');
        $total = max(0, $o['subtotal'] - $discount);
        $pdo->prepare("
          UPDATE orders SET status='closed',payment_method=?,discount=?,total=?,closed_at=NOW()
          WHERE id=?")->execute([$method2, $discount, $total, $orderId]);
        if ($o['table_id']) {
            $pdo->prepare("UPDATE shop_tables SET status='empty' WHERE id=?")->execute([$o['table_id']]);
        }
        // Stock movements
        $items = $pdo->prepare("
            SELECT oi.*, c.name as category_name 
            FROM order_items oi 
            JOIN products p ON p.id=oi.product_id 
            JOIN categories c ON c.id=p.category_id 
            WHERE oi.order_id=?");
        $items->execute([$orderId]);
        foreach ($items->fetchAll() as $item) {
            $isExempt = preg_match('/coffee|cafe|café|tea|thé|hookah|chicha/i', $item['category_name']);
            if (!$isExempt) {
                $pdo->prepare("
                  INSERT INTO stock_movements (product_id,movement_type,from_location,to_location,qty,reference_id)
                  VALUES (?,'sale','fridge','sold',?,?)")
                  ->execute([$item['product_id'], $item['qty'], $orderId]);
            }
        }
        logTimeline($pdo, 'order', 'Order Closed', "Order #$orderId closed. Total: " . number_format($total,2) . " TND", $orderId);
        jsonSuccess(['total' => $total], 'Order closed and payment recorded');
        break;

      case 'add_table':
        $pdo->prepare("INSERT INTO shop_tables (name, capacity, location) VALUES (?,?,?)")->execute([sanitize($input['name']??''), intval($input['capacity']??4), sanitize($input['location']??'main')]);
        jsonSuccess(['id' => $pdo->lastInsertId()], 'Table created');
        break;

      case 'set_status':
        $id     = intval($input['id']     ?? 0);
        $status = sanitize($input['status'] ?? 'empty');
        if (!in_array($status, ['empty','reserved'])) jsonError('Invalid status');
        $pdo->prepare("UPDATE shop_tables SET status=? WHERE id=?")->execute([$status, $id]);
        jsonSuccess(null, 'Status updated');
        break;

      default:
        jsonError('Unknown action');
    }
}

if ($method === 'DELETE') {
    // Table delete
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("DELETE FROM shop_tables WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Table deleted');
}

// PUT: rename / resize table
if ($method === 'PUT') {
    $id = intval($input['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("UPDATE shop_tables SET name=?,capacity=?,location=? WHERE id=?")
        ->execute([sanitize($input['name']??''), intval($input['capacity']??4), sanitize($input['location']??'main'), $id]);
    jsonSuccess(null, 'Table updated');
}

function _recalcOrder(PDO $pdo, int $orderId): void {
    $sub = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM order_items WHERE order_id=?");
    $sub->execute([$orderId]);
    $subtotal = floatval($sub->fetchColumn());
    $pdo->prepare("UPDATE orders SET subtotal=?, total=subtotal-discount WHERE id=?")->execute([$subtotal, $orderId]);
}
