<?php
declare(strict_types=1);

/**
 * Cliente de pey (https://docs.pey.mx) para cobrar con CoDi.
 *  - POST /codi/qr                       QR CoDi por cobro (con bankAccountId: el dinero cae en la cuenta de quien cobra)
 *  - GET  /transaction/codi/qr/{id}      pagos de un QR (fuente de verdad; nunca se confía en el cuerpo del webhook)
 *  - POST /bank-account, GET /bank-account/{id}   CLABE de quien cobra
 * La llave vive SOLO en el servidor (config.php fuera de public_html).
 */

const PEY_API = 'https://api.pey.mx';

function pey_headers(array $extra = []): array
{
    $key = (string)(cfg('pey')['api_key'] ?? '');
    return array_merge(['Authorization: Bearer ' . $key, 'Accept: application/json'], $extra);
}

/** URL pública https para páginas de retorno (pey exige HTTPS; en local se usa el dominio publicado). */
function pey_return_base(): string
{
    $base = (string)cfg('base_url');
    if (preg_match('#^https://#', $base)) { return rtrim($base, '/'); }
    return rtrim((string)(cfg('pey')['public_base_url'] ?? $base), '/');
}

/**
 * Monto que realmente se cobra en pey. En el hackatón todos los pagos CoDi de prueba son de $0.01:
 * con 'codi_test_amount' en config.php se cobra ese monto, pero el cobro conserva su importe real.
 */
function codi_charge(float $amount): float
{
    $t = cfg('codi_test_amount');
    return ($t !== null && (float)$t > 0) ? round((float)$t, 2) : round($amount, 2);
}

function codi_qr_ttl(): int
{
    return max(360, (int)cfg('codi_qr_ttl', 3600));
}

/** Crea un QR CoDi. Devuelve ['id' => codiQrId, 'qr' => qrString]. */
function pey_create_codi_qr(float $amount, string $concept, string $numRef, array $metadata = [], ?string $bankAccountId = null): array
{
    $body = [
        'amount' => round($amount, 2),
        'concept' => mb_substr($concept, 0, 40),
        'expiration' => codi_qr_ttl(),
        'numRef' => $numRef,           // 1 a 7 dígitos
        'generateImage' => false,      // el QR se dibuja en el navegador a partir de qrString
        'metadata' => $metadata,
    ];
    if ($bankAccountId) { $body['bankAccountId'] = $bankAccountId; }
    $res = http_json('POST', PEY_API . '/codi/qr', pey_headers(['Content-Type: application/json']), $body);
    if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id']) || empty($res['data']['qrString'])) {
        app_log('pey codi/qr falló (' . $res['code'] . '): ' . substr((string)$res['raw'], 0, 500) . ' ' . $res['error']);
        throw new RuntimeException('No se pudo crear el QR CoDi. Inténtalo de nuevo.');
    }
    return ['id' => (string)$res['data']['id'], 'qr' => (string)$res['data']['qrString']];
}

/** Pagos CoDi de un QR. null si pey no responde; ['paid' => pesos pagados, 'tx' => id de transacción]. */
function pey_codi_qr_paid(string $qrId): ?array
{
    if (!preg_match('/^[0-9A-Za-z]{4,40}$/', $qrId)) { return null; }
    $res = http_json('GET', PEY_API . '/transaction/codi/qr/' . $qrId, pey_headers());
    if ($res['code'] !== 200 || !is_array($res['data'])) {
        app_log("pey consulta QR $qrId falló ({$res['code']}): " . substr((string)$res['raw'], 0, 300));
        return null;
    }
    $paid = 0.0;
    $tx = '';
    foreach ((array)($res['data']['items'] ?? []) as $it) {
        if (strtoupper((string)($it['status'] ?? '')) !== 'PAID') { continue; }
        if (isset($it['paymentMethod']) && strtoupper((string)$it['paymentMethod']) !== 'CODI') { continue; }
        if (isset($it['currency']) && strtoupper((string)$it['currency']) !== 'MXN') { continue; }
        $bd = (array)($it['amountBreakdown'] ?? []);
        if ((float)($bd['fee'] ?? 0) > 0 || (float)($bd['tip'] ?? 0) > 0) { continue; }
        $paid += (float)($bd['base'] ?? $it['amount'] ?? 0);
        $tx = $tx ?: (string)($it['id'] ?? $it['transactionId'] ?? '');
    }
    return ['paid' => round($paid, 2), 'tx' => $tx];
}

/** Registra la CLABE de quien cobra. Devuelve ['id' => ..., 'status' => PENDING|PROCESSING|ACTIVE|ERROR]. */
function pey_register_bank_account(string $alias, string $name, string $clabe, string $entity, string $taxId = ''): array
{
    $body = ['alias' => mb_substr($alias, 0, 60), 'name' => mb_substr($name, 0, 120), 'clabe' => $clabe, 'entity' => $entity];
    if ($taxId !== '') { $body['taxId'] = strtoupper($taxId); }
    $res = http_json('POST', PEY_API . '/bank-account', pey_headers(['Content-Type: application/json']), $body);
    if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id'])) {
        app_log('pey bank-account falló (' . $res['code'] . '): ' . substr((string)$res['raw'], 0, 400));
        $msg = (string)($res['data']['message'] ?? $res['data']['error'] ?? '');
        throw new RuntimeException('pey no aceptó la CLABE' . ($msg !== '' ? ': ' . $msg : '. Revisa que sea correcta y que su banco tenga CoDi.'));
    }
    return ['id' => (string)$res['data']['id'], 'status' => (string)($res['data']['codiStatus'] ?? 'PENDING')];
}

function pey_bank_account(string $id): ?array
{
    if (!preg_match('/^[0-9A-Za-z]{10,40}$/', $id)) { return null; }
    $res = http_json('GET', PEY_API . '/bank-account/' . $id, pey_headers());
    if ($res['code'] !== 200 || empty($res['data']['id'])) { return null; }
    return ['id' => (string)$res['data']['id'], 'status' => (string)($res['data']['codiStatus'] ?? 'PENDING'), 'error' => (string)($res['data']['errorMessage'] ?? '')];
}

/** Verifica la firma Standard Webhooks (webhook-id / webhook-timestamp / webhook-signature). */
function pey_valid_signature(string $rawBody): bool
{
    $secret = (string)(cfg('pey')['webhook_secret'] ?? '');
    if ($secret === '') { return false; }
    $id = $_SERVER['HTTP_WEBHOOK_ID'] ?? '';
    $ts = $_SERVER['HTTP_WEBHOOK_TIMESTAMP'] ?? '';
    $sigs = $_SERVER['HTTP_WEBHOOK_SIGNATURE'] ?? '';
    if ($id === '' || $ts === '' || $sigs === '' || abs(time() - (int)$ts) > 600) { return false; }
    $key = base64_decode(preg_replace('/^whsec_/', '', $secret), true);
    if ($key === false) { return false; }
    $calc = base64_encode(hash_hmac('sha256', "$id.$ts.$rawBody", $key, true));
    foreach (preg_split('/\s+/', trim($sigs)) ?: [] as $part) {
        [$ver, $sig] = array_pad(explode(',', $part, 2), 2, '');
        if ($ver === 'v1' && hash_equals($calc, $sig)) { return true; }
    }
    return false;
}
