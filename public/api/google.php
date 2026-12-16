<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Inicio de sesión con Google (Google Identity Services): el navegador manda un ID token firmado por Google
// y aquí se verifica contra Google (audiencia = nuestro client id, correo verificado) antes de abrir sesión.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido.'], 405); }
csrf_check(true);
$cid = (string)cfg('google_client_id', '');
if ($cid === '') { json_out(['error' => 'El acceso con Google no está configurado.'], 503); }
if (login_throttled()) { json_out(['error' => 'Demasiados intentos. Espera unos minutos.'], 429); }

$in = json_decode(file_get_contents('php://input') ?: '', true);
$tok = is_array($in) ? (string)($in['credential'] ?? '') : '';
if (!preg_match('/^[A-Za-z0-9_\-\.]{50,4000}$/', $tok)) { json_out(['error' => 'Credencial inválida.'], 400); }

$r = http_json('GET', 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($tok));
$d = $r['data'];
$okIss = in_array((string)($d['iss'] ?? ''), ['accounts.google.com', 'https://accounts.google.com'], true);
if ($r['code'] !== 200 || ($d['aud'] ?? '') !== $cid || !$okIss || (int)($d['exp'] ?? 0) < time() || ($d['email_verified'] ?? '') !== 'true' || empty($d['email']) || empty($d['sub'])) {
    login_failed();
    app_log('Google login rechazado (' . $r['code'] . ')');
    json_out(['error' => 'Google no pudo verificar tu cuenta.'], 401);
}
$email = strtolower((string)$d['email']);
$sub = (string)$d['sub'];
$name = trim((string)($d['name'] ?? '')) ?: explode('@', $email)[0];

$user = q('SELECT * FROM users WHERE google_sub = ?', [$sub])->fetch() ?: q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
$new = false;
if ($user) {
    if (empty($user['google_sub'])) { q('UPDATE users SET google_sub = ? WHERE id = ?', [$sub, $user['id']]); }
    $id = (int)$user['id'];
} else {
    $id = create_user(mb_substr($name, 0, 120), mb_substr($email, 0, 160), bin2hex(random_bytes(16)), mb_substr($name, 0, 120), '');
    q('UPDATE users SET google_sub = ? WHERE id = ?', [$sub, $id]);
    $new = true;
}
login_user($id);
json_out(['ok' => true, 'next' => base_url($new ? 'panel/personas.php?nuevo=1' : 'panel/')]);
