<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

if (current_user()) { header('Location: ' . base_url('panel/')); exit; }
page_head('Cobra la renta, la colegiatura y las mensualidades con CoDi', '', null, false);
?>
<section class="hero3d">
  <div class="txt reveal-l">
    <span class="chip ok">🇲🇽 Hackatón México 2026 · pey + CoDi</span>
    <h1>Cobra cada mes <span style="color:var(--g)">sin perseguir a nadie.</span></h1>
    <p>Rentas, colegiaturas, gimnasios, clases, cuotas de condominio. Cada cobro se genera solo, le llega a quien debe con un <b>QR CoDi</b> y tú ves en vivo quién ya pagó.</p>
    <div class="cta">
      <a class="btn" href="<?= e(base_url('registro.php')) ?>">Crear mi cuenta gratis</a>
      <a class="btn ghost" href="<?= e(base_url('login.php?demo=1')) ?>">Ver demo con datos de ejemplo</a>
    </div>
    <p class="tiny muted">Sin terminal, sin comisión por CoDi y sin que el dinero pase por nosotros: cae directo en tu cuenta.</p>
  </div>
  <div class="scene reveal-r" aria-hidden="true">
    <div class="phone"><div class="scr"><small>Renta depto 3B · Mariana</small><div class="amt">$6,500.00</div><div class="qr" id="heroqr"></div><small>Escanea con tu app de banco · CoDi</small></div></div>
    <div class="float a">🏠 Renta de diciembre</div>
    <div class="float b">✅ ¡Pago recibido!</div>
    <div class="float c">💬 Recordatorio enviado</div>
  </div>
</section>
<div class="marquee" aria-hidden="true"><div>CoDi · Banxico · cobros automáticos cada mes · recordatorios por WhatsApp · recibos con folio · sin comisión · CoDi · Banxico · cobros automáticos cada mes · recordatorios por WhatsApp · recibos con folio · </div></div>

<section class="grid steps" aria-label="Cómo funciona">
  <div class="card step tilt reveal"><div class="n">1</div><h3>Agrega a quien le cobras</h3><p class="muted">Nombre, WhatsApp, concepto, monto y el día de pago. Una sola vez.</p></div>
  <div class="card step tilt reveal"><div class="n">2</div><h3>El cobro se crea solo</h3><p class="muted">Cada mes (o quincena o semana) aparece el cobro con su enlace de pago.</p></div>
  <div class="card step tilt reveal"><div class="n">3</div><h3>Recuerda con un toque</h3><p class="muted">Un botón abre WhatsApp con el mensaje y el QR listos para mandar.</p></div>
  <div class="card step tilt reveal"><div class="n">4</div><h3>Pagan con CoDi</h3><p class="muted">Escanean el QR desde su banco. Tu panel se actualiza y se genera el recibo.</p></div>
</section>

<h2 style="margin-top:30px" class="reveal">¿Para quién es?</h2>
<section class="grid cases">
  <div class="card tilt reveal"><h3>🏠 Arrendadores</h3><p class="muted">Renta de departamentos, cuartos y locales. Sabes quién se atrasó sin abrir una libreta.</p></div>
  <div class="card tilt reveal"><h3>🎓 Escuelas y maestros</h3><p class="muted">Colegiaturas, clases particulares, música y deportes. Cobra a tiempo y da recibo.</p></div>
  <div class="card tilt reveal"><h3>🏋️ Gimnasios y membresías</h3><p class="muted">Mensualidades de gimnasio, estudios y clubes, sin cobrar en persona.</p></div>
</section>

<h2 style="margin-top:30px" class="reveal">Por qué es distinto a pedir una transferencia</h2>
<div class="card reveal">
  <table class="t">
    <tr><th></th><th>Transferencia por WhatsApp</th><th><?= e(app_name()) ?></th></tr>
    <tr><td>Quién cobra</td><td>Tú, mes con mes, a mano</td><td>El cobro se genera solo</td></tr>
    <tr><td>Saber quién pagó</td><td>Revisar el banco y la libreta</td><td>Panel en vivo, se marca solo</td></tr>
    <tr><td>Recibo</td><td>No hay</td><td>Recibo con folio al instante</td></tr>
    <tr><td>Comisión</td><td>—</td><td>CoDi no cobra comisión</td></tr>
    <tr><td>Quién paga</td><td>Captura CLABE y monto (se equivoca)</td><td>Escanea un QR con el monto exacto</td></tr>
  </table>
</div>
<h2 style="margin-top:30px" class="reveal">Cómo usarla</h2>
<section class="grid cases">
  <div class="card tilt reveal"><h3>💼 Si cobras</h3>
    <ol class="muted" style="padding-left:18px;margin:0">
      <li><a href="<?= e(base_url('registro.php')) ?>">Crea tu cuenta</a> (gratis).</li>
      <li>En producción, registra tu CLABE en <b>Mi cuenta</b>: el dinero llega directo a ti (en el hackatón no hace falta).</li>
      <li>Agrega a tus personas con monto, frecuencia y día.</li>
      <li>Desde <b>Recordatorios</b> mándales el cobro por WhatsApp con un toque.</li>
      <li>Mira en el panel quién pagó; el recibo se genera solo.</li>
    </ol></div>
  <div class="card tilt reveal"><h3>📱 Si te cobran</h3>
    <ol class="muted" style="padding-left:18px;margin:0">
      <li>Abre el enlace que te llegó por WhatsApp.</li>
      <li>Escanea el QR con la app de tu banco (opción <b>CoDi</b>) o con otro teléfono.</li>
      <li>Confirma el pago: el monto ya viene exacto.</li>
      <li>La pantalla se actualiza sola y puedes descargar tu recibo.</li>
    </ol>
    <p class="tiny muted">No necesitas cuenta ni instalar nada.</p></div>
</section>

<h2 style="margin-top:30px" class="reveal">Hecho en el Hackatón México 2026</h2>
<div class="card glow reveal">
  <p>Cobranza se construyó durante el <b>Hackatón México 2026</b> usando la API de <a href="https://pey.mx" target="_blank" rel="noopener"><b>pey</b></a> para generar y confirmar pagos <b>CoDi</b>, la plataforma de cobro digital que opera sobre la infraestructura de pagos de <b>Banco de México</b>. Las pruebas usan las llaves de prueba que entrega el hackatón, por eso cada cobro CoDi se hace por <b>$0.01</b> mientras el importe real queda registrado en el cobro.</p>
  <p class="muted tiny">Hecho por Oscar Pablo Morales Zuñiga · Alojado en <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a>, mi host de código · Código abierto en <a href="https://github.com/OscarPab/Cobranza" target="_blank" rel="noopener">GitHub</a>.</p>
</div>
<?php if (cfg('codi_test_amount')): ?>
<p class="notice center" style="margin-top:14px">🧪 Demo del hackatón: cada pago CoDi se cobra por <?= e(money(cfg('codi_test_amount'))) ?> para pruebas.</p>
<?php endif; ?>
<script src="<?= e(base_url(asset('assets/js/qr.js'))) ?>"></script>
<script>window.makeQR(document.getElementById('heroqr'), 'https://cobranza.liminalcoded.com/');</script>
<?php page_foot();
