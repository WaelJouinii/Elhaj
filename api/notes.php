<?php
// ============================================================
// API — Notes (app_notes)
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$pdo    = db();

if ($method === 'GET') {
    $search = '%' . ($_GET['search'] ?? '') . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM app_notes
        WHERE title LIKE ? OR content LIKE ?
        ORDER BY is_pinned DESC, updated_at DESC
    ");
    $stmt->execute([$search, $search]);
    $notes = $stmt->fetchAll();
    jsonSuccess(['notes' => $notes]);
}

if ($method === 'POST') {
    $action = $input['action'] ?? 'create';

    if ($action === 'toggle_pin') {
        $id = intval($input['id'] ?? 0);
        if (!$id) jsonError('Invalid ID');
        $pdo->prepare("UPDATE app_notes SET is_pinned = NOT is_pinned WHERE id=?")->execute([$id]);
        jsonSuccess(null, 'Pin toggled');
    }

    // Default: create new note
    $title   = sanitize($input['title']   ?? '');
    $content = sanitize($input['content'] ?? '');
    if (!$title) jsonError('Title is required');
    $pdo->prepare("INSERT INTO app_notes (title, content, is_pinned) VALUES (?,?,?)")
        ->execute([$title, $content, intval($input['is_pinned'] ?? 0)]);
    $id = (int)$pdo->lastInsertId();
    logTimeline($pdo, 'note', 'Note Created', "Note: $title", $id);
    jsonSuccess(['id' => $id], 'Note saved');
}

if ($method === 'PUT') {
    $id      = intval($input['id']      ?? 0);
    $title   = sanitize($input['title']   ?? '');
    $content = sanitize($input['content'] ?? '');
    if (!$id || !$title) jsonError('Invalid data');
    $pdo->prepare("UPDATE app_notes SET title=?, content=?, is_pinned=? WHERE id=?")
        ->execute([$title, $content, intval($input['is_pinned'] ?? 0), $id]);
    jsonSuccess(null, 'Note updated');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    $pdo->prepare("DELETE FROM app_notes WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Note deleted');
}
