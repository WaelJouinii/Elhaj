<?php
// ============================================================
// API — Products
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

switch ($method) {
  case 'GET':
    $cat    = intval($_GET['category_id'] ?? 0);
    $search = '%' . ($_GET['search'] ?? '') . '%';
    $active = isset($_GET['all']) ? '' : 'AND p.is_active=1';
    $sql = "
      SELECT p.*, c.name as category_name, c.icon as category_icon,
             (p.fridge_qty + p.garage_qty) as total_qty
      FROM products p
      JOIN categories c ON c.id = p.category_id
      WHERE p.name LIKE ? $active";
    $params = [$search];
    if ($cat) { $sql .= ' AND p.category_id=?'; $params[] = $cat; }
    $sql .= ' ORDER BY c.sort_order, p.name';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonSuccess($stmt->fetchAll());
    break;

  case 'POST':
    $name = sanitize($input['name'] ?? '');
    $cat  = intval($input['category_id'] ?? 0);
    if (!$name || !$cat) jsonError('Name and category are required');
    $stmt = $pdo->prepare("
      INSERT INTO products (category_id,name,purchase_price,selling_price,garage_qty,fridge_qty,min_qty_alert,unit)
      VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([
      $cat, $name,
      floatval($input['purchase_price'] ?? 0),
      floatval($input['selling_price']  ?? 0),
      floatval($input['garage_qty']     ?? 0),
      floatval($input['fridge_qty']     ?? 0),
      floatval($input['min_qty_alert']  ?? 5),
      sanitize($input['unit'] ?? 'pcs'),
    ]);
    jsonSuccess(['id' => $pdo->lastInsertId()], 'Product created');
    break;

  case 'PUT':
    $id = intval($input['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $stmt = $pdo->prepare("
      UPDATE products SET category_id=?,name=?,purchase_price=?,selling_price=?,
        garage_qty=?,fridge_qty=?,min_qty_alert=?,unit=?,is_active=?
      WHERE id=?");
    $stmt->execute([
      intval($input['category_id'] ?? 0),
      sanitize($input['name'] ?? ''),
      floatval($input['purchase_price'] ?? 0),
      floatval($input['selling_price']  ?? 0),
      floatval($input['garage_qty']     ?? 0),
      floatval($input['fridge_qty']     ?? 0),
      floatval($input['min_qty_alert']  ?? 5),
      sanitize($input['unit'] ?? 'pcs'),
      intval($input['is_active'] ?? 1),
      $id,
    ]);
    jsonSuccess(null, 'Product updated');
    break;

  case 'DELETE':
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("UPDATE products SET is_active=0 WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Product deactivated');
    break;

  default:
    jsonError('Method not allowed', 405);
}
