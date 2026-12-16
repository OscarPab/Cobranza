<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
generate_charges((int)$u['id']);
$ym = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['m'] ?? '')) ? (string)$_GET['m'] : date('Y-m');
$s = month_summary((int)$u['id'], $ym);
$od = overdue_total((int)$u['id']);
$rows = charges_of_month((int)$u['id'], $ym);
$prev = date('Y-m', strtotime($ym . '-01 -1 month'));
$next = date('Y-m', strtotime($ym . '-01 +1 month'));
$hasContacts = (int)q('SELECT COUNT(*) FROM contacts WHERE user_id = ? AND active = 1', [$u['id']])->fetchColumn() > 0;
page_head('Resumen', 'panel', $u);
?>
<div id="live" data-sig="<?= e(state_sig((int)$u['id'])) ?>"></div>
<div class="toolbar">
  <div>
    <h1 style="margin:0">Hola, <?= e(explode(' ', $u['name'])[0]) ?> 👋</h1>
    <span class="muted"><?= e($u['business_name']) ?></span>
  </div>
  <a class="btn" href="personas.php?nuevo=1">+ Agregar persona</a>
</div>

<?php if (!$hasContacts): ?>
  <div class="card center"><h2>Empieza agregando a quien le cobras</h2><p class="muted">Pon su nombre, WhatsApp, lo que paga y el día. El cobro de cada mes se crea solo.</p><a class="btn" href="personas.php?nuevo=1">Agregar mi primera persona</a></div>
<?php else: ?>
<?php if (($u['pey_bank_status'] ?? '') !== 'ACTIVE' && !cfg('codi_test_amount')): ?>
  <p class="notice">Aún no registras tu CLABE. <a href="cuenta.php">Registrar mi CLABE</a></p>
<?php endif; ?>
<?php if (cfg('codi_test_amount')): ?><p class="notice">🧪 Modo de pruebas del hackatón: no necesitas registrar tu CLABE; los pagos CoDi llegan a la cuenta de pruebas y cada uno se cobra por <?= e(money(cfg('codi_test_amount'))) ?>; el importe real de cada cobro se conserva.</p><?php endif; ?>

<div class="toolbar">
  <div class="tabs"><a class="tab" href="?m=<?= e($prev) ?>">‹</a><span class="tab on"><?= e(mes_nombre($ym)) ?></span><?php if ($next <= date('Y-m', strtotime('+1 month'))): ?><a class="tab" href="?m=<?= e($next) ?>">›</a><?php endif; ?></div>
</div>
<section class="grid kpis">
  <div class="card tilt reveal kpi"><small>Por cobrar este mes</small><b><?= e(money($s['expected'])) ?></b><span class="tiny muted"><?= (int)$s['n'] ?> cobros</span></div>
  <div class="card tilt reveal kpi ok"><small>Ya cobrado</small><b><?= e(money($s['collected'])) ?></b><span class="tiny muted"><?= (int)$s['n_paid'] ?> pagados</span></div>
  <div class="card tilt reveal kpi"><small>Pendiente</small><b><?= e(money($s['pending'])) ?></b><span class="tiny muted"><?= (int)$s['n_pending'] ?> por vencer</span></div>
  <div class="card tilt reveal kpi bad"><small>Vencido (total acumulado)</small><b><?= e(money($od['total'])) ?></b><span class="tiny muted"><?= (int)$od['n'] ?> atrasados</span></div>
</section>
<div class="card" style="margin-top:14px">
  <b>Cobranza del mes: <?= (int)$s['pct'] ?>%</b>
  <div class="bar" role="progressbar" aria-valuenow="<?= (int)$s['pct'] ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= (int)$s['pct'] ?>%"></i></div>
  <span class="tiny muted">Se actualiza sola cuando alguien paga.</span>
</div>

<div class="toolbar" style="margin-top:18px">
  <div class="tabs">
    <button class="tab" data-f="todos">Todos</button>
    <button class="tab" data-f="vencido">Vencidos</button>
    <button class="tab" data-f="pendiente">Por cobrar</button>
    <button class="tab" data-f="pagado">Pagados</button>
  </div>
  <a class="btn ghost sm" href="exportar.php?m=<?= e($ym) ?>">⬇ Exportar CSV</a>
</div>
<div class="rows">
<?php foreach ($rows as $r):
    $vs = charge_view_status($r);
    $url = base_url('p.php?t=' . $r['token']);
    $wa = wa_link((string)$r['whatsapp'], reminder_text($r, $u['business_name']));
?>
  <article class="row reveal <?= $vs === 'vencido' ? 'late' : '' ?>" data-s="<?= e($vs) ?>">
    <div class="who"><b><?= e($r['payer_name']) ?></b><small><?= e($r['concept']) ?> · vence <?= e(fecha_corta($r['due_date'])) ?></small></div>
    <div class="amt"><?= e(money($r['amount'])) ?><br><?= status_chip($vs) ?></div>
    <div class="acts">
    <?php if ($r['status'] === 'pendiente'): ?>
      <a class="btn wa sm" data-act="remind" data-id="<?= (int)$r['id'] ?>" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= ICONS['wa'] ?> <?= $r['reminders'] > 0 ? 'Recordar de nuevo' : 'Mandar cobro' ?></a>
      <button class="btn ghost sm" data-act="copy" data-url="<?= e($url) ?>">🔗 Copiar enlace</button>
      <a class="btn ghost sm" href="<?= e($url) ?>" target="_blank" rel="noopener">Ver QR</a>
      <button class="btn ghost sm" data-act="paid" data-id="<?= (int)$r['id'] ?>" data-method="efectivo">💵 Pagó en efectivo</button>
      <button class="btn ghost sm" data-act="paid" data-id="<?= (int)$r['id'] ?>" data-method="transferencia">🏦 Pagó por transferencia</button>
      <?php if ($r['reminders'] > 0): ?><span class="tiny muted" style="align-self:center"><?= (int)$r['reminders'] ?> recordatorio<?= $r['reminders'] > 1 ? 's' : '' ?></span><?php endif; ?>
    <?php else: ?>
      <a class="btn ghost sm" href="<?= e(base_url('recibo.php?t=' . $r['token'])) ?>" target="_blank" rel="noopener">🧾 Recibo</a>
      <span class="tiny muted" style="align-self:center">Pagado <?= e(fecha_corta(substr((string)$r['paid_at'], 0, 10))) ?> · <?= e(['codi' => 'CoDi', 'efectivo' => 'efectivo', 'transferencia' => 'transferencia'][$r['paid_method']] ?? '') ?></span>
    <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<p id="emptyRows" class="muted center" hidden>No hay cobros en esta vista.</p>
<?php endif; ?>
<?php page_foot();
