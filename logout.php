<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
if (!empty($_SESSION['user_id'])) {
    try {
        if (table_has_column($pdo, 'remember_tokens', 'id')) {
            revoke_remembered_user($pdo, (int)$_SESSION['user_id']);
        } else {
            clear_remember_cookie();
        }
    } catch (PDOException $exception) {
        error_log('CampusFind could not revoke the persistent login token during logout.');
        clear_remember_cookie();
    }
} else {
    clear_remember_cookie();
}
$_SESSION=[];
if (ini_get('session.use_cookies')) {
    $params=session_get_cookie_params();
    setcookie(session_name(),'',time()-42000,$params['path'],$params['domain'],$params['secure'],$params['httponly']);
}
session_destroy();
redirect(base_url('pages/login.php'));
