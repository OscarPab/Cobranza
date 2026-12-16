<?php
declare(strict_types=1);

const FREQUENCIES = ['mensual' => 'Cada mes', 'quincenal' => 'Cada quincena', 'semanal' => 'Cada semana', 'unico' => 'Una sola vez'];
const WEEKDAYS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

function charge_folio(int $id): string
{
    return 'CB-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

/** Fechas de vencimiento de un cobrado dentro de [from, to] (Y-m-d). Devuelve [[period, due_date, label], …]. */
function due_dates_for(array $c, string $from, string $to): array
{
    $out = [];
    $start = (string)$c['start_date'];
    $end = !empty($c['end_date']) ? (string)$c['end_date'] : '9999-12-31';
    $lo = max($from, $start);
    $hi = min($to, $end);
    if ($lo > $hi) { return []; }
    $day = max(1, (int)$c['due_day']);

    switch ($c['frequency']) {
        case 'unico':
            if ($start >= $lo && $start <= $hi) { $out[] = ['unico', $start, '']; }
            break;
        case 'mensual':
            for ($t = strtotime(date('Y-m-01', strtotime($lo)) . ' 12:00:00'); date('Y-m-d', $t) <= $hi; $t = strtotime('+1 month', $t)) {
                $d = date('Y-m-', $t) . str_pad((string)min($day, (int)date('t', $t)), 2, '0', STR_PAD_LEFT);
                if ($d >= $lo && $d <= $hi && $d >= $start) { $out[] = [date('Y-m', $t), $d, mes_nombre(date('Y-m', $t))]; }
            }
            break;
        case 'quincenal':
            $d1 = min($day, 15);
            for ($t = strtotime(date('Y-m-01', strtotime($lo)) . ' 12:00:00'); date('Y-m-d', $t) <= $hi; $t = strtotime('+1 month', $t)) {
                foreach ([[1, $d1], [2, $d1 + 15]] as [$n, $dd]) {
                    $d = date('Y-m-', $t) . str_pad((string)min($dd, (int)date('t', $t)), 2, '0', STR_PAD_LEFT);
                    if ($d >= $lo && $d <= $hi) { $out[] = [date('Y-m', $t) . '-Q' . $n, $d, 'quincena del ' . (int)substr($d, 8, 2) . ' de ' . MESES[(int)date('n', $t)]]; }
                }
            }
            break;
        case 'semanal':
            $wd = min(7, $day);
            $t = strtotime($lo . ' 12:00:00');
            $t += ((($wd - (int)date('N', $t)) + 7) % 7) * 86400; // primer día de semana >= lo
            for (; date('Y-m-d', $t) <= $hi; $t += 7 * 86400) {
                $out[] = [date('o', $t) . '-W' . date('W', $t), date('Y-m-d', $t), 'semana del ' . (int)date('j', $t) . ' de ' . MESES[(int)date('n', $t)]];
            }
            break;
    }
    return $out;
}

/** Crea los cobros que faltan (vencimientos entre hace 45 días y dentro de 10). Idempotente. */
function generate_charges(?int $userId = null): int
{
    $today = date('Y-m-d');
    $from = date('Y-m-d', strtotime('-45 days'));
    $to = date('Y-m-d', strtotime('+10 days'));
    $sql = 'SELECT * FROM contacts WHERE active = 1' . ($userId ? ' AND user_id = ' . (int)$userId : '');
    $n = 0;
    foreach (q($sql)->fetchAll() as $c) {
        foreach (due_dates_for($c, $from, $to) as [$period, $due, $label]) {
            $concept = trim($c['concept'] . ($label !== '' ? ' · ' . $label : ''));
            $r = q('INSERT IGNORE INTO charges (user_id, contact_id, period, due_date, concept, amount, status, token, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
                [$c['user_id'], $c['id'], $period, $due, mb_substr($concept, 0, 160), $c['amount'], 'pendiente', bin2hex(random_bytes(12)), now_str()]);
            $n += $r->rowCount();
        }
    }
    return $n;
}

function charge_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{24}$/', $token)) { return null; }
    $c = q('SELECT ch.*, ct.name AS payer_name, ct.whatsapp, u.business_name, u.phone AS biz_phone, u.pey_bank_id, u.pey_bank_status
            FROM charges ch JOIN contacts ct ON ct.id = ch.contact_id JOIN users u ON u.id = ch.user_id WHERE ch.token = ?', [$token])->fetch();
    return $c ?: null;
}

/** Estado visible: pagado | vencido | pendiente | cancelado. */
function charge_view_status(array $c): string
{
    if ($c['status'] === 'pendiente' && $c['due_date'] < date('Y-m-d')) { return 'vencido'; }
    return $c['status'];
}

function charge_mark_paid(int $chargeId, string $method, ?string $tx = null): void
{
    q("UPDATE charges SET status = 'pagado', paid_at = ?, paid_method = ?, pey_tx = ? WHERE id = ? AND status = 'pendiente'", [now_str(), $method, $tx, $chargeId]);
}

/**
 * QR CoDi vigente del cobro (reutiliza el que sigue vigente). El dinero va a la CLABE de quien cobra
 * si ya la registró y pey la activó; si no, a la cuenta de la llave de pey (modo demostración).
 */
function charge_qr(array $c): array
{
    if ($c['status'] !== 'pendiente') { throw new RuntimeException('Este cobro ya no está pendiente.'); }
    $last = q('SELECT * FROM charge_qrs WHERE charge_id = ? ORDER BY id DESC LIMIT 1', [$c['id']])->fetch();
    if ($last && strtotime((string)$last['expires_at']) > time() + 15) {
        return ['id' => $last['qr_id'], 'qr' => $last['qr_string'], 'expires_at' => $last['expires_at'], 'amount' => (float)$last['amount']];
    }
    $amount = codi_charge((float)$c['amount']);
    $bank = (($c['pey_bank_status'] ?? '') === 'ACTIVE' && !empty($c['pey_bank_id'])) ? (string)$c['pey_bank_id'] : null;
    $qr = pey_create_codi_qr($amount, $c['business_name'] . ' ' . $c['concept'], str_pad((string)$c['id'], 7, '0', STR_PAD_LEFT),
        ['charge_id' => (string)$c['id'], 'folio' => charge_folio((int)$c['id']), 'app' => 'cobranza'], $bank);
    $exp = date('Y-m-d H:i:s', time() + codi_qr_ttl());
    q('INSERT INTO charge_qrs (charge_id, qr_id, qr_string, amount, expires_at, created_at) VALUES (?,?,?,?,?,?)', [$c['id'], $qr['id'], $qr['qr'], $amount, $exp, now_str()]);
    return ['id' => $qr['id'], 'qr' => $qr['qr'], 'expires_at' => $exp, 'amount' => $amount];
}

/** Consulta a pey todos los QR del cobro y, si alguno se pagó completo, lo marca pagado. Devuelve el cobro actualizado. */
function charge_check(array $c): array
{
    if ($c['status'] !== 'pendiente') { return $c; }
    foreach (q('SELECT * FROM charge_qrs WHERE charge_id = ? ORDER BY id DESC LIMIT 6', [$c['id']])->fetchAll() as $row) {
        $r = pey_codi_qr_paid((string)$row['qr_id']);
        if ($r && $r['paid'] > 0 && $r['paid'] + 0.005 >= (float)$row['amount']) {
            charge_mark_paid((int)$c['id'], 'codi', $r['tx'] ?: (string)$row['qr_id']);
            $c['status'] = 'pagado';
            return charge_by_token((string)$c['token']) ?? $c;
        }
    }
    return $c;
}

function reminder_text(array $c, string $businessName): string
{
    $first = explode(' ', trim((string)($c['payer_name'] ?? $c['name'] ?? '')))[0];
    $url = base_url('p.php?t=' . $c['token']);
    $due = fecha_larga((string)$c['due_date']);
    $late = $c['due_date'] < date('Y-m-d');
    return "Hola $first 👋 te escribe $businessName. " . ($late ? "Tienes pendiente" : "Te recuerdo") . ": {$c['concept']} por " . money($c['amount'])
        . ($late ? " (venció el $due)." : " (vence el $due).") . "\nPuedes pagarlo con CoDi desde tu app del banco, escaneando el QR en este enlace:\n$url\nGracias 🙏";
}

/** Resumen de cobranza de un mes (Y-m) para el panel. */
function month_summary(int $userId, string $ym): array
{
    $from = $ym . '-01';
    $to = date('Y-m-t', strtotime($from));
    $rows = q("SELECT status, due_date, amount FROM charges WHERE user_id = ? AND status <> 'cancelado' AND due_date BETWEEN ? AND ?", [$userId, $from, $to])->fetchAll();
    $s = ['expected' => 0.0, 'collected' => 0.0, 'pending' => 0.0, 'overdue' => 0.0, 'n' => 0, 'n_paid' => 0, 'n_pending' => 0, 'n_overdue' => 0];
    $today = date('Y-m-d');
    foreach ($rows as $r) {
        $a = (float)$r['amount'];
        $s['n']++; $s['expected'] += $a;
        if ($r['status'] === 'pagado') { $s['collected'] += $a; $s['n_paid']++; }
        elseif ($r['due_date'] < $today) { $s['overdue'] += $a; $s['n_overdue']++; }
        else { $s['pending'] += $a; $s['n_pending']++; }
    }
    $s['pct'] = $s['expected'] > 0 ? round($s['collected'] / $s['expected'] * 100) : 0;
    return $s;
}

/** Cobros vencidos de cualquier mes (deuda acumulada). */
function overdue_total(int $userId): array
{
    $r = q("SELECT COUNT(*) n, COALESCE(SUM(amount),0) t FROM charges WHERE user_id = ? AND status = 'pendiente' AND due_date < ?", [$userId, date('Y-m-d')])->fetch();
    return ['n' => (int)$r['n'], 'total' => (float)$r['t']];
}

/** Carga datos de demostración para la cuenta demo. */
function seed_demo(int $userId): void
{
    if ((int)q('SELECT COUNT(*) FROM contacts WHERE user_id = ?', [$userId])->fetchColumn() > 0) { return; }
    $first = date('Y-m-01', strtotime('-2 months'));
    $people = [
        ['Mariana López', '5512345601', 'Renta depto 3B', 6500, 'mensual', 1],
        ['Carlos Hernández', '5512345602', 'Renta local comercial', 12000, 'mensual', 5],
        ['Sofía Ramírez', '5512345603', 'Colegiatura 3.º A', 1850, 'mensual', 10],
        ['Diego Torres', '5512345604', 'Colegiatura 5.º B', 1850, 'mensual', 10],
        ['Gimnasio · Laura Pérez', '5512345605', 'Mensualidad gimnasio', 450, 'mensual', 15],
        ['Andrés Castillo', '5512345606', 'Clases de guitarra', 300, 'semanal', 5],
        ['Familia Ortega', '5512345607', 'Mantenimiento del condominio', 900, 'mensual', 1],
        ['Valeria Núñez', '5512345608', 'Pago de cuarto', 2800, 'quincenal', 1],
    ];
    foreach ($people as [$name, $wa, $concept, $amount, $freq, $day]) {
        q('INSERT INTO contacts (user_id, name, whatsapp, concept, amount, frequency, due_day, start_date, active, created_at) VALUES (?,?,?,?,?,?,?,?,1,?)',
            [$userId, $name, $wa, $concept, $amount, $freq, $day, $first, now_str()]);
    }
    generate_charges($userId);
    // Pagos de ejemplo: los cobros de meses anteriores casi todos pagados; algunos del mes actual
    $rows = q("SELECT id, due_date FROM charges WHERE user_id = ? ORDER BY id", [$userId])->fetchAll();
    foreach ($rows as $i => $r) {
        $old = $r['due_date'] < date('Y-m-01');
        if (($old && $i % 7 !== 3) || (!$old && $r['due_date'] <= date('Y-m-d') && $i % 3 === 0)) {
            q("UPDATE charges SET status='pagado', paid_at=?, paid_method=?, pey_tx=? WHERE id=?",
                [$r['due_date'] . ' 11:20:00', $i % 4 === 0 ? 'efectivo' : 'codi', 'demo-' . $r['id'], $r['id']]);
        }
    }
}

/** Firma del estado de cobros pagados: cambia cuando entra un pago (el panel la consulta para refrescarse solo). */
function state_sig(int $userId): string
{
    $r = q("SELECT COUNT(*) n, COALESCE(MAX(paid_at),'') m FROM charges WHERE user_id = ? AND status = 'pagado'", [$userId])->fetch();
    return $r['n'] . '|' . $r['m'];
}

/** Lista de cobros del panel de un mes, con datos de la persona. */
function charges_of_month(int $userId, string $ym): array
{
    $from = $ym . '-01'; $to = date('Y-m-t', strtotime($from));
    return q("SELECT ch.*, ct.name AS payer_name, ct.whatsapp FROM charges ch JOIN contacts ct ON ct.id = ch.contact_id
              WHERE ch.user_id = ? AND ch.status <> 'cancelado' AND ((ch.due_date BETWEEN ? AND ?) OR (ch.status = 'pendiente' AND ch.due_date < ?))
              ORDER BY (ch.status='pagado'), ch.due_date, ct.name", [$userId, $from, $to, $from])->fetchAll();
}
