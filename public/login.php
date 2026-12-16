<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

if (current_user()) { header('Location: ' . base_url('panel/')); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (login_throttled()) {
        $err = 'Demasiados intentos. Espera unos minutos.';
    } else {
        $u = q('SELECT * FROM users WHERE email = ?', [strtolower(trim((string)($_POST['email'] ?? '')))])->fetch();
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['pass_hash'])) {
            login_user((int)$u['id']);
            generate_charges((int)$u['id']);
            header('Location: ' . base_url('panel/'));
            exit;
        }
        login_failed();
        $err = 'Correo o contraseña incorrectos.';
    }
}
page_head('Entrar');
?>
<div class="card pay">
  <h1>Entrar</h1>
  <?php if ($err): ?><p class="notice err"><?= e($err) ?></p><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <label class="f"><span>Correo</span><input class="in" type="email" name="email" required autocomplete="username" value="<?= e((string)($_POST['email'] ?? '')) ?>"></label>
    <label class="f"><span>Contraseña</span><input class="in" type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn" style="width:100%">Entrar</button>
  </form>
  <?php google_button('signin_with'); ?>
  <p class="center muted">¿No tienes cuenta? <a href="<?= e(base_url('registro.php')) ?>">Créala gratis</a></p>
  <?php if (cfg('demo_accounts')): ?>
  <div class="demo-box">
    <b>🧪 Cuenta de prueba (datos ficticios)</b><br>
    Con datos de ejemplo: <code class="k">demo@cobranza.test</code><br>
    Vacía (para registrar tú): <code class="k">arrendador@cobranza.test</code><br>
    Contraseña de todas: <code class="k">Demo2026!</code>
  </div>
  <?php endif; ?>
</div>
<?php page_foot();
