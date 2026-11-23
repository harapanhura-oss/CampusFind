<?php
if (session_status() === PHP_SESSION_NONE) session_start();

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
    if (empty($_SESSION['user_id'])) redirect($redirectTo);
}

function require_admin(): void {
    require_login();
    if (($_SESSION['user_role'] ?? '') !== 'admin') redirect('/CampusFind/pages/dashboard.php');
}

function base_url(string $path = ''): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $marker = '/CampusFind/';
    $position = stripos($script, $marker);
    $base = $position !== false ? substr($script, 0, $position) . '/CampusFind' : '';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
