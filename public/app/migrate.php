<?php
declare(strict_types=1);
// Uso: php app/migrate.php   (crea/actualiza las tablas y, si 'demo_accounts' es true, la cuenta de demostración)
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';

$sql = file_get_contents(__DIR__ . '/schema.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    if (preg_match('/^(--[^\n]*\n?)*$/', $stmt)) { continue; }
    db()->exec($stmt);
}
// Bases creadas antes del acceso con Google: agrega la columna si falta.
if (!(int)q("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'google_sub'")->fetchColumn()) {
    db()->exec('ALTER TABLE users ADD COLUMN google_sub VARCHAR(40) NULL UNIQUE AFTER bank_holder');
}
echo "Tablas listas.\n";

if (cfg('demo_accounts')) {
    $test = [
        ['demo@cobranza.test', 'Demo Cobranza', 'Casa Demo · Rentas y Cuotas', true],
        ['arrendador@cobranza.test', 'Arrendador de Prueba', 'Arrendador de Prueba (vacío)', false],
        ['prueba2@cobranza.test', 'Usuario de Prueba 2', 'Negocio de Prueba 2', false],
        ['prueba3@cobranza.test', 'Usuario de Prueba 3', 'Negocio de Prueba 3', false],
    ];
    foreach ($test as [$mail, $nm, $biz, $seed]) {
        $u = q('SELECT id FROM users WHERE email = ?', [$mail])->fetch();
        $id = $u ? (int)$u['id'] : create_user($nm, $mail, 'Demo2026!', $biz, '5500000000', true);
        echo ($u ? 'Ya existía' : 'Creado') . ": $mail\n";
        if ($seed) { seed_demo($id); }
    }
}
$n = generate_charges();
echo "Cobros generados: $n\nMigración terminada.\n";
