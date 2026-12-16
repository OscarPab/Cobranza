<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'perfil') {
        $biz = mb_substr(trim((string)($_POST['business'] ?? '')), 0, 120);
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        if ($biz === '' || $name === '') { $err = 'Completa tu nombre y el de tu negocio.'; }
        else { q('UPDATE users SET name = ?, business_name = ?, phone = ? WHERE id = ?', [$name, $biz, clean_phone((string)($_POST['phone'] ?? '')), $u['id']]); $msg = 'Datos guardados.'; }
    } elseif ($act === 'clabe') {
        $clabe = preg_replace('/\D/', '', (string)($_POST['clabe'] ?? ''));
        $holder = mb_substr(trim((string)($_POST['holder'] ?? '')), 0, 120);
        $entity = ($_POST['entity'] ?? '') === 'BUSINESS' ? 'BUSINESS' : 'PERSON';
        $rfc = strtoupper(preg_replace('/[^A-Za-z0-9&Ññ]/u', '', (string)($_POST['rfc'] ?? '')));
        if (strlen($clabe) !== 18) { $err = 'La CLABE debe tener 18 dígitos.'; }
        elseif (mb_strlen($holder) < 3) { $err = 'Escribe el nombre completo del titular de la cuenta.'; }
        elseif ($rfc !== '' && !in_array(strlen($rfc), [12, 13], true)) { $err = 'El RFC debe tener 12 o 13 caracteres (o déjalo vacío).'; }
        else {
            try {
                // La CLABE se manda a pey; aquí solo guardamos el identificador y los últimos 4 dígitos.
                $r = pey_register_bank_account($u['business_name'], $holder, $clabe, $entity, $rfc);
                q('UPDATE users SET pey_bank_id = ?, pey_bank_status = ?, clabe_last4 = ?, bank_holder = ? WHERE id = ?', [$r['id'], $r['status'], substr($clabe, -4), $holder, $u['id']]);
                $msg = 'CLABE enviada a pey. En unos minutos queda activa para CoDi.';
            } catch (RuntimeException $e) { $err = $e->getMessage(); }
        }
    } elseif ($act === 'refresh' && !empty($u['pey_bank_id'])) {
        $b = pey_bank_account((string)$u['pey_bank_id']);
        if ($b) {
            q('UPDATE users SET pey_bank_status = ? WHERE id = ?', [$b['status'], $u['id']]);
            $msg = 'Estado actualizado: ' . $b['status'];
            if ($b['status'] === 'ERROR' && $b['error'] !== '') { $err = 'pey reportó: ' . $b['error']; }
        } else { $err = 'No se pudo consultar a pey. Inténtalo de nuevo.'; }
    }
    $u = q('SELECT * FROM users WHERE id = ?', [$u['id']])->fetch();
}
$st = (string)($u['pey_bank_status'] ?? '');
$stTxt = ['ACTIVE' => ['ok', 'Activa: tus cobros CoDi caen directo en tu cuenta'], 'PENDING' => ['warn', 'En revisión por pey'], 'PROCESSING' => ['warn', 'Procesando'], 'ERROR' => ['bad', 'Con error: revisa tus datos']][$st] ?? null;
page_head('Mi cuenta', 'cuenta', $u);
?>
<h1>Mi cuenta</h1>
<?php if (cfg('codi_test_amount')): ?><p class="notice">🧪 <b>Modo de pruebas del hackatón:</b> no necesitas registrar tu CLABE. Los pagos CoDi llegan a la cuenta de pruebas de pey. El registro de CLABE (que pey tarda en activar) queda listo para producción.</p><?php endif; ?>
<?php if ($msg): ?><p class="notice ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="notice err"><?= e($err) ?></p><?php endif; ?>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
<form class="card" method="post">
  <h2>Mis datos</h2><?= csrf_field() ?><input type="hidden" name="act" value="perfil">
  <label class="f"><span>Tu nombre</span><input class="in" name="name" required maxlength="120" value="<?= e($u['name']) ?>"></label>
  <label class="f"><span>Nombre de tu negocio <small class="muted">(lo ve quien te paga)</small></span><input class="in" name="business" required maxlength="120" value="<?= e($u['business_name']) ?>"></label>
  <label class="f"><span>WhatsApp</span><input class="in" name="phone" inputmode="numeric" maxlength="14" value="<?= e($u['phone']) ?>"></label>
  <button class="btn">Guardar</button>
</form>

<div class="card">
  <h2>Dónde recibes tu dinero</h2>
  <?php if ($stTxt): ?>
    <p><span class="chip <?= e($stTxt[0]) ?>"><?= e($stTxt[1]) ?></span></p>
    <p class="muted">CLABE terminada en <b><?= e($u['clabe_last4']) ?></b> · <?= e($u['bank_holder']) ?></p>
    <?php if ($st !== 'ACTIVE'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="refresh"><button class="btn ghost sm">Actualizar estado</button></form><?php endif; ?>
    <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
    <p class="tiny muted">¿Cambiar de cuenta? Registra otra CLABE aquí abajo.</p>
  <?php else: ?>
    <p class="muted">Registra tu CLABE para que los pagos CoDi lleguen <b>directo a tu cuenta</b>. Nosotros nunca guardamos tu dinero ni tu CLABE completa.</p>
  <?php endif; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="clabe">
    <label class="f"><span>Titular de la cuenta (nombre completo)</span><input class="in" name="holder" required maxlength="120" autocomplete="off"></label>
    <label class="f"><span>CLABE (18 dígitos) <small class="muted">— tu banco debe tener CoDi</small></span><input class="in" name="clabe" required inputmode="numeric" maxlength="22" autocomplete="off"></label>
    <div class="two">
      <label class="f"><span>Tipo</span><select class="in" name="entity"><option value="PERSON">Persona física</option><option value="BUSINESS">Empresa</option></select></label>
      <label class="f"><span>RFC <small class="muted">(opcional)</small></span><input class="in" name="rfc" maxlength="13" autocomplete="off"></label>
    </div>
    <button class="btn">Registrar CLABE</button>
  </form>
</div>
</div>
<?php page_foot();
