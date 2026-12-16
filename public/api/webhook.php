<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Webhook de pey (codi.qr.payment_received), firmado con Standard Webhooks.
// Nunca se marca un cobro como pagado con lo que dice el aviso: siempre se consulta el pago a la API de pey.
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true) ?: [];
$type = (string)($body['type'] ?? '');

if (!pey_valid_signature($raw)) {
    app_log('Webhook pey sin firma válida (se verifica directo con la API de todos modos)');
}

// charge_check() es idempotente: solo pasa un cobro de 'pendiente' a 'pagado' una vez, así que un aviso repetido no hace daño.

if ($type === 'codi.qr.payment_received') {
    $qrId = (string)($body['codiQrId'] ?? '');
    $row = $qrId !== '' ? q('SELECT charge_id FROM charge_qrs WHERE qr_id = ?', [$qrId])->fetch() : false;
    if ($row) {
        $ch = q('SELECT token FROM charges WHERE id = ?', [$row['charge_id']])->fetch();
        $c = $ch ? charge_by_token((string)$ch['token']) : null;
        if ($c) {
            $c = charge_check($c);
            app_log("Webhook pey QR=$qrId cobro={$c['id']} estado={$c['status']}");
        }
    }
    http_response_code(200);
    echo $row ? 'ok' : 'unknown qr';
    exit;
}

http_response_code(200);
echo 'ignored';
