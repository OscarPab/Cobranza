<?php
declare(strict_types=1);

function cfg(string $key, $default = null)
{
    return $GLOBALS['CONFIG'][$key] ?? $default;
}

function app_name(): string
{
    return (string)cfg('app_name', 'Cobranza');
}

function base_url(string $path = ''): string
{
    return rtrim((string)cfg('base_url'), '/') . '/' . ltrim($path, '/');
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($n): string
{
    return '$' . number_format((float)$n, 2, '.', ',');
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function now_str(): string
{
    return date('Y-m-d H:i:s');
}

const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

function fecha_larga(string $ymd): string
{
    $t = strtotime($ymd . ' 12:00:00');
    return DIAS[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' de ' . MESES[(int)date('n', $t)] . ' de ' . date('Y', $t);
}

function fecha_corta(string $ymd): string
{
    $t = strtotime($ymd . ' 12:00:00');
    return (int)date('j', $t) . ' ' . mb_substr(MESES[(int)date('n', $t)], 0, 3) . ' ' . date('Y', $t);
}

function mes_nombre(string $ym): string
{
    $t = strtotime($ym . '-01 12:00:00');
    return ucfirst(MESES[(int)date('n', $t)]) . ' ' . date('Y', $t);
}

function http_json(string $method, string $url, array $headers = [], $body = null): array
{
    $ch = curl_init($url);
    $h = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return ['code' => $code, 'data' => is_array($data) ? $data : [], 'error' => $err, 'raw' => $raw];
}

function app_log(string $msg): void
{
    $dir = (defined('APP_PRIVATE') ? APP_PRIVATE : sys_get_temp_dir()) . '/logs';
    if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
    if (!is_dir($dir) || !is_writable($dir)) { $dir = sys_get_temp_dir(); }
    @file_put_contents($dir . '/app-' . date('Y-m') . '.log', '[' . now_str() . '] ' . $msg . PHP_EOL, FILE_APPEND);
}

/** Ruta de un archivo estático con versión automática (fecha de modificación). */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $v = is_file($file) ? base_convert((string)filemtime($file), 10, 36) : '1';
    return $path . '?v=' . $v;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Solo dígitos; WhatsApp a 10 dígitos (México) o vacío. */
function clean_phone(string $s): string
{
    return substr(preg_replace('/\D/', '', $s), -10);
}

function wa_link(string $phone10, string $text): string
{
    $p = $phone10 !== '' ? '52' . $phone10 : '';
    return 'https://wa.me/' . $p . '?text=' . rawurlencode($text);
}
