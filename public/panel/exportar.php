<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$u = require_user();
$ym = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['m'] ?? '')) ? (string)$_GET['m'] : date('Y-m');
$rows = charges_of_month((int)$u['id'], $ym);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="cobranza-' . $ym . '.csv"');
$o = fopen('php://output', 'w');
fwrite($o, "\xEF\xBB\xBF"); // UTF-8 para Excel
fputcsv($o, ['Folio', 'Persona', 'Concepto', 'Vencimiento', 'Importe', 'Estado', 'Fecha de pago', 'Forma de pago', 'Referencia']);
foreach ($rows as $r) {
    // Evita fórmulas de Excel en campos de texto
    $safe = fn(string $s) => preg_match('/^[=+\-@]/', $s) ? "'" . $s : $s;
    fputcsv($o, [charge_folio((int)$r['id']), $safe((string)$r['payer_name']), $safe((string)$r['concept']), $r['due_date'], number_format((float)$r['amount'], 2, '.', ''),
        charge_view_status($r), $r['paid_at'] ?? '', $r['paid_method'] ?? '', $r['pey_tx'] ?? '']);
}
fclose($o);
