<?php
// ============================================================
// API — Database Backup
// ============================================================
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = db();

// Helper to format file sizes
function formatBytes($bytes, $precision = 2) { 
    $units = array('B', 'KB', 'MB', 'GB', 'TB'); 
    $bytes = max($bytes, 0); 
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024)); 
    $pow = min($pow, count($units) - 1); 
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow]; 
} 

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM backups ORDER BY created_at DESC");
    $records = $stmt->fetchAll();
    
    // Add file existence & size info
    foreach ($records as &$r) {
        $path = __DIR__ . '/../' . $r['file_path'];
        $r['exists'] = file_exists($path);
        $r['size'] = $r['exists'] ? formatBytes(filesize($path)) : '—';
    }
    
    jsonSuccess(['backups' => $records]);
}

if ($method === 'POST') {
    requireOpenSession($pdo);
    
    // Configuration
    $dbHost = 'localhost'; // Usually localhost
    $dbUser = 'root';
    $dbPass = '';          // Add password if necessary
    $dbName = 'coffee_shop';
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $relativePath = 'backups/' . $filename;
    $fullPath = realpath(__DIR__ . '/../backups') . DIRECTORY_SEPARATOR . $filename;
    
    // Execute mysqldump
    // Add paths to mysqldump depending on typical xampp installations if not in global path
    // Let's use the full path to mysqldump in xampp
    $mysqldumpPath = 'C:\xampp\mysql\bin\mysqldump.exe';
    if(!file_exists($mysqldumpPath)) {
        $mysqldumpPath = 'mysqldump'; // Fallback to global path
    }
    
    $command = sprintf(
        '"%s" -h %s -u %s %s %s > "%s"',
        $mysqldumpPath,
        escapeshellarg($dbHost),
        escapeshellarg($dbUser),
        $dbPass ? '-p' . escapeshellarg($dbPass) : '',
        escapeshellarg($dbName),
        $fullPath
    );
    
    exec($command, $output, $returnVar);
    
    if ($returnVar !== 0 || !file_exists($fullPath) || filesize($fullPath) === 0) {
        // Clean up empty file if created
        if (file_exists($fullPath)) unlink($fullPath);
        jsonError("Backup failed. Command exited with code $returnVar. Make sure mysqldump is available.");
    }
    
    // Log to database
    $pdo->prepare("INSERT INTO backups (file_path, type, status) VALUES (?,'manual','completed')")
        ->execute([$relativePath]);
    $id = (int)$pdo->lastInsertId();
    
    logTimeline($pdo, 'system', 'Backup Created', "Manual database backup: $filename", $id);
    
    jsonSuccess(['id' => $id, 'filename' => $filename], 'Database backed up successfully');
}

if ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) jsonError('Invalid ID');
    
    $stmt = $pdo->prepare("SELECT file_path FROM backups WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    
    if ($row) {
        $path = __DIR__ . '/../' . $row['file_path'];
        if (file_exists($path)) {
            unlink($path);
        }
    }
    
    $pdo->prepare("DELETE FROM backups WHERE id=?")->execute([$id]);
    jsonSuccess(null, 'Backup deleted');
}
