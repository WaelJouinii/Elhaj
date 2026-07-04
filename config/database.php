<?php
// ============================================================
// Database Configuration — PDO Singleton
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'coffee_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('CURRENCY', 'TND');
define('APP_NAME', 'Café Manager');

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                http_response_code(500);
                die(json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }
        return self::$instance;
    }
}

function db(): PDO {
    return Database::getInstance();
}

// ============================================================
// Helper functions
// ============================================================

function requireOpenSession(PDO $pdo): void {
    $stmt = $pdo->query("SELECT id FROM daily_sessions WHERE session_date = CURDATE() AND status='open'");
    if (!$stmt->fetchColumn()) {
        jsonError('You must open the daily session first.', 403);
    }
}

function jsonResponse(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function jsonSuccess(mixed $data = null, string $message = 'Success'): never {
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}

function jsonError(string $message, int $code = 400): never {
    jsonResponse(['success' => false, 'error' => $message], $code);
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function today(): string {
    return date('Y-m-d');
}

function formatCurrency(float $amount): string {
    return number_format($amount, 2) . ' ' . CURRENCY;
}

function logTimeline(PDO $pdo, string $category, string $activityType, string $description, ?int $refId = null): void {
    try {
        $pdo->prepare("INSERT INTO timeline_events (category, activity_type, description, ref_id) VALUES (?,?,?,?)")
            ->execute([$category, $activityType, $description, $refId]);
    } catch (\Throwable $e) { /* silent — never break main flow */ }
}
