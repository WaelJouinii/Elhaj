<?php
// ============================================================
// API — Categories
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

switch ($method) {
  case 'GET':
    $rows = $pdo->query("SELECT * FROM categories ORDER BY sort_order,name")->fetchAll();
    jsonSuccess($rows);
    break;

  case 'POST':
    $name = sanitize($input['name'] ?? '');
    if (!$name) jsonError('Name is required');
    $stmt = $pdo->prepare("INSERT INTO categories (name,icon,color,sort_order) VALUES (?,?,?,?)");
    $stmt->execute([$name, $input['icon'] ?? '☕', $input['color'] ?? '#c9a84c', intval($input['sort_order'] ?? 0)]);
    jsonSuccess(['id' => $pdo->lastInsertId()], 'Category created');
    break;

  case 'PUT':
    $id   = intval($input['id'] ?? 0);
    $name = sanitize($input['name'] ?? '');
    if (!$id || !$name) jsonError('Invalid data');
    $stmt = $pdo->prepare("UPDATE categories SET name=?,icon=?,color=?,sort_order=? WHERE id=?");
    $stmt->execute([$name, $input['icon'] ?? '☕', $input['color'] ?? '#c9a84c', intval($input['sort_order'] ?? 0), $id]);
    jsonSuccess(null, 'Category updated');
    break;

  case 'DELETE':
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    // Check if in use
    $used = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id=?");
    $used->execute([$id]);
    if ($used->fetchColumn() > 0) jsonError('Category is in use by products. Remove products first.');
    $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Category deleted');
    break;

  default:
    jsonError('Method not allowed', 405);
}
