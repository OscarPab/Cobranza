<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
$err = '';
$edit = null;
if (!empty($_GET['id'])) {
    $edit = q('SELECT * FROM contacts WHERE id = ? AND user_id = ?', [(int)$_GET['id'], $u['id']])->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? 'save');
    if ($act === 'toggle') {
        q('UPDATE contacts SET active = 1 - active WHERE id = ? AND user_id = ?', [(int)($_POST['id'] ?? 0), $u['id']]);
        header('Location: personas.php');
        exit;
    }
    $f = (string)($_POST['frequency'] ?? 'mensual');
    $d = [
        'name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120),
        'whatsapp' => clean_phone((string)($_POST['whatsapp'] ?? '')),
        'concept' => mb_substr(trim((string)($_POST['concept'] ?? '')), 0, 120),
        'amount' => round((float)str_replace(',', '', (string)($_POST['amount'] ?? '0')), 2),
        'frequency' => isset(FREQUENCIES[$f]) ? $f : 'mensual',
        'due_day' => max(1, min($f === 'semanal' ? 7 : ($f === 'quincenal' ? 15 : 28), (int)($_POST['due_day'] ?? 1))),
        'start_date' => (string)($_POST['start_date'] ?? date('Y-m-d')),
        'end_date' => trim((string)($_POST['end_date'] ?? '')),
        'notes' => mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 300),
    ];
    if (mb_strlen($d['name']) < 2) { $err = 'Escribe el nombre.'; }
    elseif ($d['concept'] === '') { $err = 'Escribe el concepto (ej. Renta depto 3).'; }
    elseif ($d['amount'] <= 0 || $d['amount'] > 1000000) { $err = 'Escribe un monto válido.'; }
    elseif ($d['whatsapp'] !== '' && strlen($d['whatsapp']) !== 10) { $err = 'El WhatsApp debe tener 10 dígitos (o déjalo vacío).'; }
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['start_date'])) { $err = 'Fecha de inicio inválida.'; }
    elseif ($d['end_date'] !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['end_date']) || $d['end_date'] < $d['start_date'])) { $err = 'La fecha final debe ser posterior al inicio.'; }
    else {
        $end = $d['end_date'] !== '' ? $d['end_date'] : null;
        if (!empty($_POST['id'])) {
            q('UPDATE contacts SET name=?, whatsapp=?, concept=?, amount=?, frequency=?, due_day=?, start_date=?, end_date=?, notes=? WHERE id=? AND user_id=?',
                [$d['name'], $d['whatsapp'], $d['concept'], $d['amount'], $d['frequency'], $d['due_day'], $d['start_date'], $end, $d['notes'], (int)$_POST['id'], $u['id']]);
            // los cobros futuros pendientes toman el nuevo monto
            q("UPDATE charges SET amount = ? WHERE contact_id = ? AND user_id = ? AND status = 'pendiente' AND due_date >= ?", [$d['amount'], (int)$_POST['id'], $u['id'], date('Y-m-d')]);
        } else {
            q('INSERT INTO contacts (user_id, name, whatsapp, concept, amount, frequency, due_day, start_date, end_date, notes, active, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,1,?)',
                [$u['id'], $d['name'], $d['whatsapp'], $d['concept'], $d['amount'], $d['frequency'], $d['due_day'], $d['start_date'], $end, $d['notes'], now_str()]);
        }
        generate_charges((int)$u['id']);
        header('Location: ' . base_url('panel/'));
        exit;
    }
    $edit = $edit ?: ['id' => $_POST['id'] ?? 0] + $d;
    $edit = array_merge($edit, $d);
}

$showForm = $edit !== null || isset($_GET['nuevo']) || $err !== '';
$contacts = q('SELECT c.*, (SELECT COUNT(*) FROM charges x WHERE x.contact_id = c.id AND x.status = \'pendiente\' AND x.due_date < CURDATE()) AS late FROM contacts c WHERE c.user_id = ? ORDER BY c.active DESC, c.name', [$u['id']])->fetchAll();
$v = $edit ?: ['id' => 0, 'name' => '', 'whatsapp' => '', 'concept' => '', 'amount' => '', 'frequency' => 'mensual', 'due_day' => 1, 'start_date' => date('Y-m-d'), 'end_date' => '', 'notes' => ''];
page_head('Personas', 'personas', $u);
?>
<div class="toolbar"><h1 style="margin:0">Personas a las que cobras</h1><?php if (!$showForm): ?><a class="btn" href="?nuevo=1">+ Agregar persona</a><?php endif; ?></div>

<?php if ($showForm): ?>
<form class="card" method="post" style="margin-bottom:18px">
  <h2><?= !empty($v['id']) ? 'Editar' : 'Nueva persona' ?></h2>
  <?php if ($err): ?><p class="notice err"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
  <div class="two">
    <label class="f"><span>Nombre</span><input class="in" name="name" required maxlength="120" value="<?= e($v['name']) ?>" placeholder="Ej. Mariana López"></label>
    <label class="f"><span>WhatsApp <small class="muted">(10 dígitos, para mandarle el cobro)</small></span><input class="in" name="whatsapp" inputmode="numeric" maxlength="14" value="<?= e($v['whatsapp']) ?>"></label>
  </div>
  <div class="two">
    <label class="f"><span>Concepto</span><input class="in" name="concept" required maxlength="120" value="<?= e($v['concept']) ?>" placeholder="Ej. Renta depto 3B"></label>
    <label class="f"><span>Monto (MXN)</span><input class="in" name="amount" required inputmode="decimal" value="<?= e($v['amount']) ?>" placeholder="6500"></label>
  </div>
  <div class="two">
    <label class="f"><span>Frecuencia</span><select class="in" name="frequency" id="frequency"><?php foreach (FREQUENCIES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $v['frequency'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span id="due_day_label">Día del mes en que vence</span><select class="in" name="due_day" id="due_day" data-v="<?= (int)$v['due_day'] ?>"></select></label>
  </div>
  <div class="two">
    <label class="f"><span>Empieza el</span><input class="in" type="date" name="start_date" required value="<?= e($v['start_date']) ?>"></label>
    <label class="f"><span>Termina el <small class="muted">(opcional)</small></span><input class="in" type="date" name="end_date" value="<?= e((string)$v['end_date']) ?>"></label>
  </div>
  <label class="f"><span>Notas <small class="muted">(solo tú las ves)</small></span><input class="in" name="notes" maxlength="300" value="<?= e($v['notes']) ?>"></label>
  <button class="btn">Guardar</button> <a class="btn ghost" href="personas.php">Cancelar</a>
</form>
<?php endif; ?>

<div class="rows">
<?php foreach ($contacts as $c): ?>
  <article class="row" style="<?= $c['active'] ? '' : 'opacity:.55' ?>">
    <div class="who"><b><?= e($c['name']) ?> <?= $c['late'] > 0 ? '<span class="chip bad">' . (int)$c['late'] . ' vencido' . ($c['late'] > 1 ? 's' : '') . '</span>' : '' ?></b>
      <small><?= e($c['concept']) ?> · <?= e(FREQUENCIES[$c['frequency']]) ?><?= $c['frequency'] === 'semanal' ? ' (' . e(WEEKDAYS[(int)$c['due_day']] ?? '') . ')' : ($c['frequency'] === 'unico' ? '' : ' (día ' . (int)$c['due_day'] . ')') ?><?= $c['whatsapp'] ? ' · 📱 ' . e($c['whatsapp']) : '' ?></small></div>
    <div class="amt"><?= e(money($c['amount'])) ?></div>
    <div class="acts">
      <a class="btn ghost sm" href="?id=<?= (int)$c['id'] ?>">✏️ Editar</a>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn ghost sm"><?= $c['active'] ? '⏸ Pausar cobros' : '▶ Reanudar' ?></button></form>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$contacts): ?><p class="muted">Todavía no hay personas. Agrega la primera.</p><?php endif; ?>
</div>
<?php page_foot();
