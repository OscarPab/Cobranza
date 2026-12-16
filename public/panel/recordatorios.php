<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
generate_charges((int)$u['id']);
// Vencidos y por vencer en los próximos 3 días
$rows = q("SELECT ch.*, ct.name AS payer_name, ct.whatsapp FROM charges ch JOIN contacts ct ON ct.id = ch.contact_id
           WHERE ch.user_id = ? AND ch.status = 'pendiente' AND ch.due_date <= ? ORDER BY ch.due_date, ct.name", [$u['id'], date('Y-m-d', strtotime('+3 days'))])->fetchAll();
$late = array_filter($rows, fn($r) => $r['due_date'] < date('Y-m-d'));
page_head('Recordatorios', 'recordar', $u);
?>
<div class="toolbar"><div><h1 style="margin:0">Recordatorios</h1><span class="muted">Un toque abre WhatsApp con el mensaje y el QR de pago listos.</span></div></div>
<?php if (!$rows): ?>
  <div class="card center"><h2>🎉 Todo al corriente</h2><p class="muted">No hay cobros vencidos ni por vencer en los próximos 3 días.</p></div>
<?php else: ?>
  <p class="notice"><?= count($late) ?> vencido<?= count($late) === 1 ? '' : 's' ?> · <?= count($rows) - count($late) ?> por vencer en 3 días</p>
  <div class="rows">
  <?php foreach ($rows as $r):
      $vs = charge_view_status($r);
      $days = (int)floor((strtotime(date('Y-m-d')) - strtotime($r['due_date'])) / 86400);
      $wa = wa_link((string)$r['whatsapp'], reminder_text($r, $u['business_name']));
  ?>
    <article class="row <?= $vs === 'vencido' ? 'late' : '' ?>">
      <div class="who"><b><?= e($r['payer_name']) ?></b><small><?= e($r['concept']) ?> · <?= $days > 0 ? 'venció hace ' . $days . ' día' . ($days > 1 ? 's' : '') : ($days === 0 ? 'vence hoy' : 'vence en ' . abs($days) . ' día' . (abs($days) > 1 ? 's' : '')) ?></small></div>
      <div class="amt"><?= e(money($r['amount'])) ?></div>
      <div class="acts">
        <a class="btn wa" data-act="remind" data-id="<?= (int)$r['id'] ?>" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= ICONS['wa'] ?> <?= $r['whatsapp'] ? 'Recordar por WhatsApp' : 'Abrir mensaje (sin número)' ?></a>
        <?php if ($r['reminders'] > 0): ?><span class="tiny muted" style="align-self:center">Último: <?= e(fecha_corta(substr((string)$r['last_reminder_at'], 0, 10))) ?> · <?= (int)$r['reminders'] ?> envío<?= $r['reminders'] > 1 ? 's' : '' ?></span><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php page_foot();
