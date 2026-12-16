<?php
declare(strict_types=1);

const ICONS = [
    'wa' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M20.5 3.5A11.8 11.8 0 0 0 2.1 17.8L1 23l5.3-1.4A11.8 11.8 0 0 0 12 23h.1a11.8 11.8 0 0 0 8.4-20.5Zm-8.4 18.1a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.1.8.8-3-.2-.4a9.8 9.8 0 1 1 7.9 4.2Zm5.4-7.3c-.3-.1-1.7-.8-2-.9s-.5-.1-.7.1-.8.9-.9 1.1-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.1c-.2-.5-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.4 6.4 0 0 0 1.4 3.4 14.6 14.6 0 0 0 5.6 4.9c2.1.9 2.9 1 3.9.8a3.3 3.3 0 0 0 2.2-1.6 2.7 2.7 0 0 0 .2-1.6c-.1-.1-.3-.2-.6-.3Z"/></svg>',
];

function page_head(string $title, string $active = '', ?array $user = null, bool $noindex = true): void
{
    $GLOBALS['NAV_ACTIVE'] = $active;
    $name = app_name();
    ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?> · <?= e($name) ?></title>
<meta name="theme-color" content="#0f766e">
<?php if ($noindex): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="icon" href="<?= e(base_url('assets/img/icon-192.png')) ?>">
<?php if ($user): ?><meta name="csrf" content="<?= e(csrf_token()) ?>"><?php endif; ?>
<link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
<link rel="apple-touch-icon" href="<?= e(base_url('assets/img/icon-192.png')) ?>">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default"><meta name="apple-mobile-web-app-title" content="<?= e($name) ?>">
<link rel="stylesheet" href="<?= e(base_url(asset('assets/css/app.css'))) ?>">
<link rel="stylesheet" href="<?= e(base_url(asset('assets/css/fx.css'))) ?>">
</head>
<body class="<?= $user ? 'in-app' : 'public' ?>">
<header class="top">
  <a class="brand" href="<?= e(base_url($user ? 'panel/' : '')) ?>"><span class="logo" aria-hidden="true">$</span><b><?= e($name) ?></b></a>
  <?php if ($user): ?>
  <nav class="nav" aria-label="Principal">
    <?php foreach (nav_items() as $k => [$href, $ico, $lbl]): ?><a href="<?= e(base_url($href)) ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= e($lbl) ?></a><?php endforeach; ?>
  </nav>
  <a class="btn ghost sm" href="<?= e(base_url('salir.php')) ?>">Salir</a>
  <?php else: ?>
  <nav class="nav"><a href="<?= e(base_url('login.php')) ?>">Entrar</a><a class="btn sm" href="<?= e(base_url('registro.php')) ?>">Crear cuenta</a></nav>
  <?php endif; ?>
</header>
<main class="wrap">
<?php
}

function page_foot(): void
{
    ?></main>
<footer class="foot">
  <p><b><?= e(app_name()) ?></b> · Cobra con CoDi y <a href="https://pey.mx" target="_blank" rel="noopener">pey</a>.</p>
  <p>Alojado en <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a>, mi host de código · Hackatón México 2026</p>
</footer>
<?php if (current_user()): ?>
<nav class="tabbar" aria-label="Menú"><?php foreach (nav_items() as $k => [$href, $ico, $lbl]): ?><a href="<?= e(base_url($href)) ?>" class="<?= ($GLOBALS['NAV_ACTIVE'] ?? '') === $k ? 'on' : '' ?>"><span class="i"><?= $ico ?></span><?= e($lbl) ?></a><?php endforeach; ?></nav>
<?php endif; ?>
<div class="install" id="install"><span>Instala <?= e(app_name()) ?> en tu pantalla de inicio</span><button class="go" type="button">Instalar</button><button class="no" type="button" aria-label="Cerrar">✕</button></div>
<script src="<?= e(base_url(asset('assets/js/app.js'))) ?>"></script>
<script src="<?= e(base_url(asset('assets/js/fx.js'))) ?>"></script>
</body>
</html>
<?php
}

function status_chip(string $s): string
{
    $map = ['pagado' => ['ok', 'Pagado'], 'pendiente' => ['warn', 'Por cobrar'], 'vencido' => ['bad', 'Vencido'], 'cancelado' => ['mute', 'Cancelado']];
    [$cls, $txt] = $map[$s] ?? ['mute', $s];
    return '<span class="chip ' . $cls . '">' . e($txt) . '</span>';
}

/** Menú principal: se usa arriba (escritorio) y como barra inferior (teléfono/tableta). */
function nav_items(): array
{
    return [
        'panel'    => ['panel/', '📊', 'Resumen'],
        'personas' => ['panel/personas.php', '👥', 'Personas'],
        'recordar' => ['panel/recordatorios.php', '💬', 'Recordar'],
        'cuenta'   => ['panel/cuenta.php', '⚙️', 'Mi cuenta'],
    ];
}

/** Botón «Continuar con Google» (Google Identity Services). Solo aparece si hay google_client_id en config.php. */
function google_button(string $text = 'continue_with'): void
{
    $cid = (string)cfg('google_client_id', '');
    if ($cid === '') { return; }
    ?>
<div class="or">o</div>
<div class="googlebox" id="gbtn"></div>
<p class="notice err" id="gerr" hidden></p>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script>
window.addEventListener('load', function () {
  var t = setInterval(function () {
    if (!window.google || !google.accounts) return; clearInterval(t);
    google.accounts.id.initialize({ client_id: <?= json_encode($cid) ?>, ux_mode: 'popup', callback: async function (r) {
      try {
        var x = await fetch('<?= e(base_url('api/google.php')) ?>', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': <?= json_encode(csrf_token()) ?> }, body: JSON.stringify({ credential: r.credential }) });
        var d = await x.json(); if (d.ok) { location.href = d.next; return; }
        var g = document.getElementById('gerr'); g.textContent = d.error || 'No se pudo entrar con Google.'; g.hidden = false;
      } catch (e) { var g2 = document.getElementById('gerr'); g2.textContent = 'No se pudo entrar con Google.'; g2.hidden = false; }
    } });
    google.accounts.id.renderButton(document.getElementById('gbtn'), { theme: 'outline', size: 'large', text: <?= json_encode($text) ?>, shape: 'pill', width: Math.min(340, document.getElementById('gbtn').clientWidth || 320), locale: 'es-419' });
  }, 200);
});
</script>
<?php
}
