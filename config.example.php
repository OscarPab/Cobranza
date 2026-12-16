<?php
/**
 * Configuración de Cobranza. Copia este archivo a config.php y rellena los datos.
 * config.php NUNCA se sube a Git (está en .gitignore).
 *
 * En un hosting compartido lo ideal es dejarlo FUERA de public_html:
 *   ~/cobranza-private/config.php   (la app lo busca ahí primero)
 */
return [
    // Dirección pública, sin diagonal final. Local: http://localhost:8081
    'base_url' => 'https://cobranza.example.com',
    'app_name' => 'Cobranza',
    'debug'    => false,

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'NOMBRE_BASE_DE_DATOS',
        'user' => 'USUARIO_BASE_DE_DATOS',
        'pass' => 'CONTRASEÑA_BASE_DE_DATOS',
    ],

    // pey (CoDi) → https://portal.pey.mx · docs: https://docs.pey.mx
    // La llave vive SOLO en el servidor (nunca en el navegador ni en el repositorio).
    'pey' => [
        'api_key'        => 'PEGA_AQUI_TU_LLAVE_DE_PEY',
        'webhook_secret' => 'PEGA_AQUI_EL_SECRETO_DEL_WEBHOOK',   // opcional: firma del webhook
        // En local, pey exige URLs HTTPS: aquí va el dominio publicado.
        'public_base_url' => 'https://cobranza.example.com',
    ],

    // Hackatón: todo cobro CoDi se hace por este monto (pruebas). Quita la línea para cobrar el importe real.
    'codi_test_amount' => 0.01,
    // Vigencia de cada QR CoDi en segundos (mínimo 360; por defecto 3600 = 1 hora).
    'codi_qr_ttl' => 3600,

    // true crea la cuenta de demostración (demo@cobranza.test) con datos de ejemplo. Falso en producción.
    'google_client_id' => '',   // opcional: ID de cliente OAuth de Google (tipo «Aplicación web») para «Continuar con Google»
    'demo_accounts' => true,

    // Clave para ejecutar tools/cron.php desde la web (opcional). Genera una cadena aleatoria larga.
    'cron_key' => '',
];
