<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

if (current_user()) { header('Location: ' . base_url('panel/')); exit; }
page_head('Cobra la renta, la colegiatura y las mensualidades con CoDi', '', null, false);
?>
<section class="hero">
  <h1>Cobra cada mes sin perseguir a nadie.</h1>
  <p>Rentas, colegiaturas, gimnasios, clases, cuotas de condominio. Cada cobro se genera solo, le llega a quien debe con un <b>QR CoDi</b> y tú ves en vivo quién ya pagó.</p>
  <div class="cta">
    <a class="btn" href="<?= e(base_url('registro.php')) ?>">Crear mi cuenta gratis</a>
    <a class="btn ghost" href="<?= e(base_url('login.php?demo=1')) ?>">Ver demo con datos de ejemplo</a>
  </div>
  <p class="tiny">Sin terminal, sin comisión por CoDi y sin que el dinero pase por nosotros: cae directo en tu cuenta.</p>
</section>

<section class="grid steps" aria-label="Cómo funciona">
  <div class="card step"><div class="n">1</div><h3>Agrega a quien le cobras</h3><p class="muted">Nombre, WhatsApp, concepto, monto y el día de pago. Una sola vez.</p></div>
  <div class="card step"><div class="n">2</div><h3>El cobro se crea solo</h3><p class="muted">Cada mes (o quincena o semana) aparece el cobro con su enlace de pago.</p></div>
  <div class="card step"><div class="n">3</div><h3>Recuerda con un toque</h3><p class="muted">Un botón abre WhatsApp con el mensaje y el QR listos para mandar.</p></div>
  <div class="card step"><div class="n">4</div><h3>Pagan con CoDi</h3><p class="muted">Escanean el QR desde su banco. Tu panel se actualiza y se genera el recibo.</p></div>
</section>

<h2 style="margin-top:30px">¿Para quién es?</h2>
<section class="grid cases">
  <div class="card"><h3>🏠 Arrendadores</h3><p class="muted">Renta de departamentos, cuartos y locales. Sabes quién se atrasó sin abrir una libreta.</p></div>
  <div class="card"><h3>🎓 Escuelas y maestros</h3><p class="muted">Colegiaturas, clases particulares, música y deportes. Cobra a tiempo y da recibo.</p></div>
  <div class="card"><h3>🏋️ Gimnasios y membresías</h3><p class="muted">Mensualidades de gimnasio, estudios y clubes, sin cobrar en persona.</p></div>
</section>

<h2 style="margin-top:30px">Por qué es distinto a pedir una transferencia</h2>
<div class="card">
  <table class="t">
    <tr><th></th><th>Transferencia por WhatsApp</th><th><?= e(app_name()) ?></th></tr>
    <tr><td>Quién cobra</td><td>Tú, mes con mes, a mano</td><td>El cobro se genera solo</td></tr>
    <tr><td>Saber quién pagó</td><td>Revisar el banco y la libreta</td><td>Panel en vivo, se marca solo</td></tr>
    <tr><td>Recibo</td><td>No hay</td><td>Recibo con folio al instante</td></tr>
    <tr><td>Comisión</td><td>—</td><td>CoDi no cobra comisión</td></tr>
    <tr><td>Quién paga</td><td>Captura CLABE y monto (se equivoca)</td><td>Escanea un QR con el monto exacto</td></tr>
  </table>
</div>
<?php if (cfg('codi_test_amount')): ?>
<p class="notice center">🧪 Demo del hackatón: cada pago CoDi se cobra por <?= e(money(cfg('codi_test_amount'))) ?> para pruebas.</p>
<?php endif; ?>
<?php page_foot();
