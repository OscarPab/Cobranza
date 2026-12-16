<?php
declare(strict_types=1);

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    $secure = str_starts_with((string)cfg('base_url'), 'https://');
    session_name('cobranza');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function csrf_token(): string
{
    session_boot();
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Valida el token CSRF (campo `csrf` o cabecera X-CSRF). $json = true responde en JSON. */
function csrf_check(bool $json = false): void
{
    $t = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf_token(), $t)) {
        if ($json) { json_out(['error' => 'Sesión expirada. Recarga la página.'], 400); }
        http_response_code(400);
        exit('Sesión expirada. Recarga la página e inténtalo de nuevo.');
    }
}

function current_user(): ?array
{
    session_boot();
    $id = (int)($_SESSION['uid'] ?? 0);
    if ($id <= 0) { return null; }
    static $cache = [];
    if (!isset($cache[$id])) {
        $u = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        $cache[$id] = $u ?: null;
    }
    return $cache[$id];
}

function require_user(bool $json = false): array
{
    $u = current_user();
    if (!$u) {
        if ($json) { json_out(['error' => 'Inicia sesión.'], 401); }
        header('Location: ' . base_url('login.php'));
        exit;
    }
    return $u;
}

function login_user(int $id): void
{
    session_boot();
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function logout_user(): void
{
    session_boot();
    $_SESSION = [];
    session_destroy();
}

function login_throttled(string $kind = 'login'): bool
{
    $n = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND kind = ? AND at > ?', [client_ip(), $kind, date('Y-m-d H:i:s', time() - 15 * 60)])->fetchColumn();
    return $n >= ($kind === 'login' ? 8 : 6);
}

function login_failed(string $kind = 'login'): void
{
    q('INSERT INTO login_attempts (ip, kind, at) VALUES (?,?,?)', [client_ip(), $kind, now_str()]);
    q('DELETE FROM login_attempts WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

function create_user(string $name, string $email, string $password, string $business = '', string $phone = '', bool $demo = false): int
{
    q('INSERT INTO users (name, business_name, email, phone, pass_hash, is_demo, created_at) VALUES (?,?,?,?,?,?,?)',
        [$name, $business !== '' ? $business : $name, strtolower($email), $phone, password_hash($password, PASSWORD_DEFAULT), (int)$demo, now_str()]);
    return (int)db()->lastInsertId();
}
