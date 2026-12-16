<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

if (current_user()) { header('Location: ' . base_url('panel/')); exit; }
$err = '';
$v = ['name' => '', 'business' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['name' => trim((string)($_POST['name'] ?? '')), 'business' => trim((string)($_POST['business'] ?? '')),
          'email' => strtolower(trim((string)($_POST['email'] ?? ''))), 'phone' => clean_phone((string)($_POST['phone'] ?? ''))];
    $pw = (string)($_POST['password'] ?? '');
    if (!empty($_POST['website'])) { $err = 'Solicitud inválida.'; }               // trampa anti-bots
    elseif (login_throttled('signup')) { $err = 'Demasiados registros desde tu red. Inténtalo más tarde.'; }
    elseif (mb_strlen($v['name']) < 2) { $err = 'Escribe tu nombre.'; }
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $err = 'Escribe un correo válido.'; }
    elseif (strlen($pw) < 8) { $err = 'La contraseña debe tener al menos 8 caracteres.'; }
    elseif (q('SELECT 1 FROM users WHERE email = ?', [$v['email']])->fetch()) { $err = 'Ese correo ya tiene cuenta. Entra con él.'; }
    else {
        login_failed('signup');
        $id = create_user(mb_substr($v['name'], 0, 120), mb_substr($v['email'], 0, 160), $pw, mb_substr($v['business'], 0, 120), $v['phone']);
        login_user($id);
        header('Location: ' . base_url('panel/personas.php?nuevo=1'));
        exit;
    }
}
page_head('Crear cuenta');
?>
<div class="card pay">
  <h1>Crea tu cuenta</h1>
  <p class="muted">Gratis. En 2 minutos ya estás cobrando.</p>
  <?php if ($err): ?><p class="notice err"><?= e($err) ?></p><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <label class="f"><span>Tu nombre</span><input class="in" name="name" required maxlength="120" value="<?= e($v['name']) ?>" autocomplete="name"></label>
    <label class="f"><span>Nombre de tu negocio o cobranza <small class="muted">(lo ven tus clientes)</small></span><input class="in" name="business" maxlength="120" placeholder="Ej. Rentas Casa Verde" value="<?= e($v['business']) ?>"></label>
    <label class="f"><span>Correo</span><input class="in" type="email" name="email" required maxlength="160" value="<?= e($v['email']) ?>" autocomplete="email"></label>
    <label class="f"><span>WhatsApp <small class="muted">(opcional)</small></span><input class="in" name="phone" inputmode="numeric" maxlength="14" value="<?= e($v['phone']) ?>" autocomplete="tel-national"></label>
    <label class="f"><span>Contraseña <small class="muted">(mínimo 8 caracteres)</small></span><input class="in" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <button class="btn" style="width:100%">Crear cuenta</button>
  </form>
  <?php google_button('signup_with'); ?>
  <p class="center muted">¿Ya tienes cuenta? <a href="<?= e(base_url('login.php')) ?>">Entra</a></p>
</div>
<?php page_foot();
