<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

// Página pública de pago de un cobro (la ve quien debe). Se entra con el enlace único que manda quien cobra por WhatsApp.
$c = charge_by_token((string)($_GET['t'] ?? ''));
if (!$c) { http_response_code(404); }
if ($c) { $c = charge_check($c); }   // por si ya pagó y el aviso aún no llega
$qr = null; $qrErr = '';
if ($c && $c['status'] === 'pendiente') {
    try { $qr = charge_qr($c); } catch (RuntimeException $e) { $qrErr = $e->getMessage(); }
}
$vs = $c ? charge_view_status($c) : '';
page_head($c ? $c['concept'] : 'Cobro no encontrado');
?>
<?php if (!$c): ?>
  <div class="card pay center"><h1>No encontramos este cobro</h1><p class="muted">Revisa que el enlace esté completo o pídele a quien te cobra que te lo mande otra vez.</p></div>
<?php else: ?>
<div class="card pay center">
  <p class="muted" style="margin:0"><?= e($c['business_name']) ?></p>
  <h1 style="margin-top:4px"><?= e($c['concept']) ?></h1>
  <p class="muted" style="margin:0">Para: <b><?= e($c['payer_name']) ?></b></p>
  <p class="amount"><?= e(money($c['amount'])) ?></p>
  <p style="margin-top:-10px"><?= status_chip($vs) ?> <span class="muted tiny">· vence el <?= e(fecha_corta($c['due_date'])) ?></span></p>

  <?php if ($c['status'] === 'pagado'): ?>
    <p class="notice ok">✅ ¡Pago recibido! Gracias.</p>
    <p><a class="btn" href="<?= e(base_url('recibo.php?t=' . $c['token'])) ?>">Ver mi recibo</a></p>
  <?php elseif ($c['status'] === 'cancelado'): ?>
    <p class="notice">Este cobro fue cancelado por quien te lo envió.</p>
  <?php elseif ($qr): ?>
    <?php if (cfg('codi_test_amount')): ?><p class="notice">🧪 Modo de pruebas del hackatón: este pago CoDi se cobra solo por <?= e(money(codi_charge((float)$c['amount']))) ?>.</p><?php endif; ?>
    <div id="codiQr" class="codi-qr"></div>
    <p class="muted" id="codiState">Esperando tu pago… esta pantalla se actualiza sola.</p>
    <p><button type="button" class="btn ghost sm" id="codiRenew" hidden>Generar nuevo QR</button></p>
    <ol class="tiny" style="text-align:left;max-width:340px;margin:8px auto">
      <li>Abre la app de tu banco y elige pagar con <b>CoDi</b> / escanear QR.</li>
      <li>Escanea este código y confirma el pago.</li>
      <li>Cuando el banco lo confirme aparecerá tu recibo aquí.</li>
    </ol>
  <?php else: ?>
    <p class="notice err"><?= e($qrErr ?: 'No se pudo generar el QR. Recarga la página.') ?></p>
  <?php endif; ?>
</div>
<?php if ($qr): ?>
<script src="<?= e(base_url(asset('assets/js/qr.js'))) ?>"></script>
<script>
(function () {
  var T = <?= json_encode($c['token']) ?>, qr = <?= json_encode($qr['qr']) ?>;
  var exp = new Date(<?= json_encode(str_replace(' ', 'T', $qr['expires_at'])) ?>).getTime();
  var box = document.getElementById('codiQr'), st = document.getElementById('codiState'), btn = document.getElementById('codiRenew');
  var done = false, renewing = false;
  function draw() { window.makeQR(box, qr); box.style.opacity = 1; btn.hidden = true; st.textContent = 'Esperando tu pago… esta pantalla se actualiza sola.'; }
  draw();
  async function renew() {
    renewing = true; btn.disabled = true;
    try {
      var d = await (await fetch('api/pago.php?a=renew&t=' + T, { method: 'POST' })).json();
      if (d.paid) { location.reload(); return; }
      if (d.qr) { qr = d.qr; exp = new Date(d.expires_at.replace(' ', 'T')).getTime(); draw(); }
      else { st.textContent = d.error || 'El QR venció. Genera uno nuevo.'; btn.hidden = false; }
    } catch (e) { st.textContent = 'El QR venció. Genera uno nuevo.'; btn.hidden = false; }
    btn.disabled = false; renewing = false;
  }
  btn.addEventListener('click', renew);
  setInterval(async function () {
    if (done) return;
    try {
      var d = await (await fetch('api/pago.php?a=status&t=' + T, { cache: 'no-store' })).json();
      if (d.paid) { done = true; st.textContent = '¡Pago recibido!'; location.reload(); return; }
    } catch (e) {}
    if (Date.now() > exp - 10000 && !renewing) renew();
  }, 4000);
})();
</script>
<?php endif; ?>
<?php endif; ?>
<?php page_foot();
