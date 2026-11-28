<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function flash(string $key, ?string $message = null): ?string {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function require_login(string $redirectTo = '/CampusFind/pages/login.php'): void {
    if (empty($_SESSION['user_id']) && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        restore_remembered_session($GLOBALS['pdo']);
    }
    if (empty($_SESSION['user_id'])) {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if ($requestUri !== '') {
            $_SESSION['return_to'] = $requestUri;
        }
        redirect($redirectTo);
    }
}

function app_cookie_path(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $marker = '/CampusFind/';
    $position = stripos($script, $marker);
    return $position === false ? '/' : substr($script, 0, $position) . '/CampusFind/';
}

function set_auth_cookie(string $name, string $value, int $expires): void {
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => app_cookie_path(),
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_remember_cookie(): void {
    set_auth_cookie('campusfind_remember', '', time() - 3600);
    unset($_COOKIE['campusfind_remember']);
}

function remember_user(PDO $pdo, int $userId): void {
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + 60 * 60 * 24 * 30;
    $stmt = $pdo->prepare(
        'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $selector, hash('sha256', $validator), gmdate('Y-m-d H:i:s', $expires)]);
    set_auth_cookie('campusfind_remember', $selector . ':' . $validator, $expires);
}

function restore_remembered_session(PDO $pdo): void {
    if (!empty($_SESSION['user_id'])) return;
    $cookie = $_COOKIE['campusfind_remember'] ?? '';
    if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $parts)) {
        if ($cookie !== '') clear_remember_cookie();
        return;
    }

    $stmt = $pdo->prepare(
        "SELECT t.id, t.user_id, t.token_hash, u.nama, u.role" .
        (table_has_column($pdo, 'users', 'status') ? ', u.status' : '') .
        " FROM remember_tokens t JOIN users u ON u.id=t.user_id
          WHERE t.selector=? AND t.expires_at > UTC_TIMESTAMP() LIMIT 1"
    );
    $stmt->execute([$parts[1]]);
    $record = $stmt->fetch();
    if (!$record || !hash_equals($record['token_hash'], hash('sha256', $parts[2])) ||
        (isset($record['status']) && $record['status'] !== 'Aktif')) {
        if ($record) {
            $pdo->prepare('DELETE FROM remember_tokens WHERE id=?')->execute([$record['id']]);
        }
        clear_remember_cookie();
        return;
    }

    $pdo->prepare('DELETE FROM remember_tokens WHERE id=?')->execute([$record['id']]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$record['user_id'];
    $_SESSION['user_name'] = $record['nama'];
    $_SESSION['user_role'] = $record['role'];
    remember_user($pdo, (int)$record['user_id']);
}

function revoke_remembered_user(PDO $pdo, int $userId): void {
    $cookie = $_COOKIE['campusfind_remember'] ?? '';
    if (is_string($cookie) && preg_match('/^([a-f0-9]{24}):[a-f0-9]{64}$/', $cookie, $parts)) {
        $pdo->prepare('DELETE FROM remember_tokens WHERE user_id=? AND selector=?')->execute([$userId, $parts[1]]);
    }
    clear_remember_cookie();
}

function require_role(string $role): void {
    require_login();
    if (($_SESSION['user_role'] ?? '') !== $role) {
        redirect('/CampusFind/pages/dashboard.php');
    }
}

function require_admin(): void {
    require_login();
    if (($_SESSION['user_role'] ?? '') !== 'admin') redirect('/CampusFind/pages/dashboard.php');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }
}

function table_has_column(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (!array_key_exists($key, $cache)) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([$table, $column]);
        $cache[$key] = (bool)$stmt->fetchColumn();
    }
    return $cache[$key];
}

function create_notification(PDO $pdo, int $userId, string $message): void {
    if (!table_has_column($pdo, 'notifikasi', 'id')) return;
    $stmt = $pdo->prepare("INSERT INTO notifikasi (user_id, pesan) VALUES (?, ?)");
    $stmt->execute([$userId, $message]);
}

function base_url(string $path = ''): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $marker = '/CampusFind/';
    $position = stripos($script, $marker);
    $base = $position !== false ? substr($script, 0, $position) . '/CampusFind' : '';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
