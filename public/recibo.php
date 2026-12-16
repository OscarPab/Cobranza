<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

$c = charge_by_token((string)($_GET['t'] ?? ''));
if (!$c || $c['status'] !== 'pagado') {
    http_response_code(404);
    page_head('Recibo no disponible');
    echo '<div class="card pay center"><h1>Recibo no disponible</h1><p class="muted">El recibo aparece cuando el pago queda confirmado.</p></div>';
    page_foot();
    exit;
}
$metodos = ['codi' => 'CoDi (pey)', 'efectivo' => 'Efectivo', 'transferencia' => 'Transferencia'];
page_head('Recibo ' . charge_folio((int)$c['id']));
?>
<div class="card receipt">
  <p class="center muted" style="margin:0"><?= e($c['business_name']) ?></p>
  <h1 class="center">Recibo de pago</h1>
  <p class="center"><b style="font-size:1.1rem"><?= e(charge_folio((int)$c['id'])) ?></b></p>
  <dl>
    <dt>Recibido de</dt><dd><?= e($c['payer_name']) ?></dd>
    <dt>Concepto</dt><dd><?= e($c['concept']) ?></dd>
    <dt>Vencimiento</dt><dd><?= e(fecha_corta($c['due_date'])) ?></dd>
    <dt>Fecha de pago</dt><dd><?= e(fecha_larga(substr((string)$c['paid_at'], 0, 10))) ?>, <?= e(substr((string)$c['paid_at'], 11, 5)) ?></dd>
    <dt>Forma de pago</dt><dd><?= e($metodos[$c['paid_method']] ?? (string)$c['paid_method']) ?></dd>
    <?php if ($c['paid_method'] === 'codi' && $c['pey_tx']): ?><dt>Referencia pey</dt><dd style="word-break:break-all"><?= e($c['pey_tx']) ?></dd><?php endif; ?>
    <dt>Importe</dt><dd style="font-size:1.4rem"><?= e(money($c['amount'])) ?></dd>
  </dl>
  <?php if (cfg('codi_test_amount') && $c['paid_method'] === 'codi'): ?><p class="notice tiny">🧪 Pago de prueba del hackatón: se cobraron <?= e(money(cfg('codi_test_amount'))) ?> en CoDi.</p><?php endif; ?>
  <p class="center noprint"><button class="btn" onclick="window.print()">🖨️ Imprimir o guardar PDF</button></p>
</div>
<?php page_foot();
