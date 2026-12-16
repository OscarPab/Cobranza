# Cobranza · cobra cada mes con CoDi, sin perseguir a nadie

> Rentas, colegiaturas, gimnasios, clases y cuotas de condominio. Cada cobro se genera solo, le llega a quien debe con un **QR CoDi** y tú ves en vivo quién ya pagó. Construido con la API de **[pey](https://pey.mx)** para el Hackatón México 2026.

**Demo:** <https://cobranza.liminalcoded.com> · usuarios de prueba abajo (contraseña `Demo2026!`)

---

## ¿Qué problema resuelve?

Millones de personas cobran **lo mismo cada mes**: la renta, la colegiatura, la mensualidad. Hoy lo hacen con una libreta, mensajes de WhatsApp y capturas de transferencias: nadie sabe con certeza quién pagó, quién se atrasó ni cuánto falta. Las transferencias piden capturar CLABE y monto (y se equivocan) y los terminales cuestan comisión.

**Cobranza** automatiza el ciclo completo:

1. **Agregas a quien le cobras** una sola vez (nombre, WhatsApp, concepto, monto, frecuencia y día).
2. **El cobro de cada periodo se crea solo** (cada mes, quincena o semana) con su enlace único de pago.
3. **Recuerdas con un toque**: un botón abre WhatsApp con el mensaje y el enlace al QR ya escritos.
4. **Pagan con CoDi**: escanean el QR con su banco; pey confirma; el cobro pasa a *pagado*, se actualiza tu panel y se genera un **recibo con folio**.

Sin terminal, sin comisión por CoDi y **sin que el dinero pase por nosotros**: cada QR se crea con el `bankAccountId` de quien cobra y cae directo en su cuenta.

## Contexto del hackatón

Proyecto del **Hackatón México 2026** (autor: Oscar Pablo Morales Zuñiga). Usa la **API de pey** para generar y confirmar pagos **CoDi**, que opera sobre la infraestructura de pagos de **Banco de México**. Se desarrolló con las llaves de prueba que entrega el hackatón; por eso los pagos CoDi son de **$0.01** (`codi_test_amount`) y la misma llave de prueba se comparte con otros proyectos del autor, cada uno con su propio webhook cuando pey lo permita.

## Cómo la usa la gente

**Quien cobra** (arrendador, escuela, gimnasio, maestro):
1. Crea su cuenta y registra su CLABE en **Mi cuenta**.
2. Agrega a cada persona con concepto, monto, frecuencia y día.
3. Cada periodo aparece el cobro; con **Mandar cobro** abre WhatsApp con el mensaje y el enlace al QR.
4. Ve en el panel quién pagó y descarga o exporta (CSV) los recibos.

**Quien paga:** abre el enlace, escanea el QR con la app de su banco (CoDi) y confirma. No necesita cuenta ni instalar nada; la página se actualiza sola y muestra el recibo.

## Cómo usa pey y CoDi

| Pieza de pey | Para qué se usa | Dónde |
|---|---|---|
| `POST /codi/qr` | QR CoDi por cobro, con monto exacto, concepto, folio como referencia y `bankAccountId` de quien cobra | `public/app/pey.php` |
| `GET /transaction/codi/qr/{id}` | Confirmar el pago (fuente de verdad; nunca se confía en el cuerpo del webhook) | `pey_codi_qr_paid()` |
| Webhook `codi.qr.payment_received` | Marca el cobro como pagado al instante | `public/api/webhook.php` |
| `POST /bank-account`, `GET /bank-account/{id}` | Registrar la CLABE de quien cobra y ver si está activa para CoDi | `public/panel/cuenta.php` |

Detalles que cuidamos:

- **QR vigente 1 hora** (configurable) y **renovación automática**; si el cliente paga un QR anterior, también se reconoce (`charge_qrs`).
- **El importe lo manda el servidor**; el navegador nunca decide cuánto se cobra.
- **Pago parcial no cierra el cobro**: solo se marca pagado si pey confirma el monto completo.
- **Modo de pruebas del hackatón** (`codi_test_amount`): cada cobro CoDi se hace por $0.01 y el cobro conserva su importe real.
- Pagos en efectivo o transferencia se pueden registrar a mano y también generan recibo.

## Funciones

- Panel con **cobrado / pendiente / vencido**, barra de avance del mes y actualización automática cuando entra un pago.
- Frecuencias: mensual, quincenal, semanal y de una sola vez (con fecha final opcional).
- Recordatorios por WhatsApp (uno por uno o desde la pantalla **Recordatorios**) con contador de envíos.
- Recibos imprimibles con folio (`CB-000123`) y exportación a **CSV** (compatible con Excel).
- Registro de CLABE de quien cobra directamente en pey (no se guarda la CLABE completa).
- Acceso con correo y contraseña o **Continuar con Google**.
- **App instalable (PWA)** para teléfono y tableta: ícono, pantalla completa, barra inferior, animaciones y pantalla sin conexión.
- Cuenta de demostración con datos de ejemplo.

## Pruébalo en 2 minutos

1. Entra a <https://cobranza.liminalcoded.com/login.php> con la cuenta de prueba (o crea la tuya).
2. En **Resumen**, abre un cobro pendiente con **Ver QR**. Verás el QR CoDi real de pey (cobro de prueba de $0.01).
3. Pídele a alguien que lo escanee desde la app de su banco: el panel se actualiza solo y aparece el recibo.
4. Prueba **Mandar cobro** (abre WhatsApp con el mensaje) y **Pagó en efectivo**.

> Es un entorno de pruebas: los pagos CoDi son de $0.01 y se acreditan en la cuenta de demostración.

## Usuarios de prueba

Todos con la contraseña **`Demo2026!`** (datos ficticios; se crean con `php app/migrate.php` si `demo_accounts` es `true`).

| Correo | Qué trae |
|---|---|
| `demo@cobranza.test` | 8 personas con cobros pagados, pendientes y vencidos |
| `arrendador@cobranza.test` | Cuenta vacía: agrega tu persona y graba el pago en vivo |
| `prueba2@cobranza.test`, `prueba3@cobranza.test` | Cuentas vacías extra (para probar que cada cuenta ve solo lo suyo) |

**No hace falta registrar CLABE en el hackatón.** El alta de una CLABE en pey tarda en activarse, así que con `codi_test_amount` activo los pagos llegan a la cuenta de pruebas de la llave y cada uno se cobra por $0.01. En producción, cada quien registra su CLABE en *Mi cuenta* y el dinero le llega directo.

## Instalación local (Docker)

```powershell
copy config.example.php config.php          # y ajusta: db.host = "db", name/user = "cobranza", pass = "cobranza_local", tu llave de pey
docker compose -f docker/docker-compose.yml up -d --build
docker compose -f docker/docker-compose.yml exec web php app/migrate.php
# abre http://localhost:8081
```

Requisitos en un hosting compartido: PHP 8.1+ con `pdo_mysql` y `curl`, y MySQL 8 / MariaDB 10.4+. La configuración (con contraseñas y la llave de pey) vive **fuera de `public_html`**, en `~/cobranza-private/config.php`.

### Configuración (`config.php`)

| Clave | Para qué sirve |
|---|---|
| `base_url` | Dirección pública sin diagonal final |
| `db` | Datos de MySQL |
| `pey.api_key` | Llave de pey (solo en el servidor, nunca en el navegador) |
| `pey.webhook_secret` | Secreto `whsec_` del webhook (firma Standard Webhooks) |
| `codi_test_amount` | Hackatón: monto real que se cobra por CoDi (p. ej. `0.01`). Quítalo en producción |
| `codi_qr_ttl` | Vigencia de cada QR en segundos (mínimo 360) |
| `google_client_id` | ID de cliente OAuth de Google para «Continuar con Google» (agrega tu dominio https como *origen de JavaScript autorizado*) |
| `demo_accounts` | `true` crea la cuenta demo; `false` en producción |

**Webhook en pey:** apunta `https://TU-DOMINIO/api/webhook.php` al evento `codi.qr.payment_received`. Sin webhook la app igual detecta el pago porque la página de pago consulta a pey cada 4 segundos.

## Pruebas

```powershell
powershell -ExecutionPolicy Bypass -File tools/test.ps1 -Base https://cobranza.liminalcoded.com
```

Recorre el flujo completo: registro, alta de persona, generación del cobro, QR CoDi real, permisos entre cuentas, CSRF, pago manual, recibo, CSV y que un cobro no se pueda cobrar dos veces.

## Estructura

```
public/
  index.php, login.php, registro.php   portada y acceso
  p.php                                 página pública de pago (QR CoDi)
  recibo.php                            recibo con folio
  panel/                                resumen, personas, recordatorios, cuenta, CSV, API interna
  api/pago.php, api/webhook.php         estado del pago y webhook de pey
  app/                                  núcleo: pey, cobros periódicos, auth, esquema SQL
docker/  tools/  docs/
```

## Seguridad

Contraseñas con `password_hash`, sesiones `HttpOnly`/`SameSite`, CSRF en toda acción que escribe, consultas preparadas, aislamiento entre cuentas (cada consulta filtra por `user_id`), límite de intentos de acceso y de registros, campo trampa anti-bots, enlaces de pago con token aleatorio de 96 bits y exportación CSV que neutraliza fórmulas de Excel. La carpeta `app/` no se sirve por web.

## Créditos

- Hackatón México 2026 · API de pago: [pey](https://pey.mx) · CoDi (Banxico).
- **Autor:** Oscar Pablo Morales Zuñiga. [liminalcoded.com](https://liminalcoded.com) es mi host de código, donde está alojado este proyecto.
- QR en el navegador: [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) (MIT).

Licencia MIT.
