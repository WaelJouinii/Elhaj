<?php
// ============================================================
// API — Suppliers
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

if ($method === 'GET') {
    $search = '%' . ($_GET['search'] ?? '') . '%';
    $stmt = $pdo->prepare("
        SELECT s.*,
            COUNT(sp.id)             AS total_purchases,
            COALESCE(SUM(sp.total_price),0) AS total_spent
        FROM suppliers s
        LEFT JOIN stock_purchases sp ON sp.supplier_id = s.id
        WHERE s.name LIKE ? OR s.phone LIKE ?
        GROUP BY s.id
        ORDER BY s.name
    ");
    $stmt->execute([$search, $search]);
    jsonSuccess(['suppliers' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $name = sanitize($input['name'] ?? '');
    if (!$name) jsonError('Supplier name is required');
    $pdo->prepare("INSERT INTO suppliers (name, phone, address, products_supplied, notes) VALUES (?,?,?,?,?)")
        ->execute([$name, sanitize($input['phone'] ?? ''), sanitize($input['address'] ?? ''), sanitize($input['products_supplied'] ?? ''), sanitize($input['notes'] ?? '')]);
    $id = (int)$pdo->lastInsertId();
    logTimeline($pdo, 'supplier', 'Supplier Added', "New supplier: $name", $id);
    jsonSuccess(['id' => $id], 'Supplier added');
}

if ($method === 'PUT') {
    $id   = intval($input['id'] ?? 0);
    $name = sanitize($input['name'] ?? '');
    if (!$id || !$name) jsonError('Invalid data');
    $pdo->prepare("UPDATE suppliers SET name=?, phone=?, address=?, products_supplied=?, notes=? WHERE id=?")
        ->execute([$name, sanitize($input['phone'] ?? ''), sanitize($input['address'] ?? ''), sanitize($input['products_supplied'] ?? ''), sanitize($input['notes'] ?? ''), $id]);
    jsonSuccess(null, 'Supplier updated');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    // Check if supplier has purchases
    $count = $pdo->prepare("SELECT COUNT(*) FROM stock_purchases WHERE supplier_id=?");
    $count->execute([$id]);
    if ($count->fetchColumn() > 0) jsonError('Cannot delete supplier with purchase history. Remove purchases first.');
    $pdo->prepare("DELETE FROM suppliers WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Supplier deleted');
}
