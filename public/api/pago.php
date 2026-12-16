<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Estado del pago de un cobro (lo consulta p.php cada pocos segundos) y renovación del QR.
$c = charge_by_token((string)($_GET['t'] ?? ''));
if (!$c) { json_out(['error' => 'Cobro no encontrado.'], 404); }
$a = (string)($_GET['a'] ?? 'status');

$c = charge_check($c);
if ($c['status'] === 'pagado') { json_out(['paid' => true]); }

if ($a === 'renew') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido.'], 405); }
    if ($c['status'] !== 'pendiente') { json_out(['error' => 'Este cobro ya no necesita pago.'], 409); }
    try {
        $qr = charge_qr($c);   // solo crea uno nuevo si el anterior ya venció
    } catch (RuntimeException $e) {
        json_out(['error' => $e->getMessage()], 502);
    }
    json_out(['paid' => false, 'qr' => $qr['qr'], 'expires_at' => $qr['expires_at']]);
}
json_out(['paid' => false]);
