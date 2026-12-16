<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$u = require_user(true);
$a = (string)($_GET['a'] ?? '');

if ($a === 'state') { // el panel consulta si entró un pago
    json_out(['sig' => state_sig((int)$u['id'])]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido.'], 405); }
csrf_check(true);
$in = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($in)) { $in = []; }
$a = (string)($in['a'] ?? $a);

$ch = q('SELECT * FROM charges WHERE id = ? AND user_id = ?', [(int)($in['id'] ?? 0), $u['id']])->fetch();
if (!$ch) { json_out(['error' => 'Cobro no encontrado.'], 404); }

switch ($a) {
    case 'remind':
        q('UPDATE charges SET reminders = reminders + 1, last_reminder_at = ? WHERE id = ?', [now_str(), $ch['id']]);
        json_out(['ok' => true]);

    case 'paid':
        $m = (string)($in['method'] ?? '');
        if (!in_array($m, ['efectivo', 'transferencia'], true)) { json_out(['error' => 'Forma de pago inválida.'], 400); }
        if ($ch['status'] !== 'pendiente') { json_out(['error' => 'Este cobro ya no está pendiente.'], 409); }
        charge_mark_paid((int)$ch['id'], $m, null);
        json_out(['ok' => true]);

    case 'cancel':
        if ($ch['status'] !== 'pendiente') { json_out(['error' => 'Solo se cancelan cobros pendientes.'], 409); }
        q("UPDATE charges SET status = 'cancelado' WHERE id = ?", [$ch['id']]);
        json_out(['ok' => true]);
}
json_out(['error' => 'Acción desconocida.'], 404);
