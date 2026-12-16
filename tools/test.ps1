param([string]$Base = "http://localhost:8081")
# Prueba de humo de Cobranza (local o publicado):
#   powershell -ExecutionPolicy Bypass -File tools/test.ps1 -Base https://cobranza.liminalcoded.com
$ErrorActionPreference = "Continue"
$tmp = Join-Path $env:TEMP "cobranza_test"; New-Item -ItemType Directory -Force $tmp | Out-Null
$ok = 0; $bad = 0
function Check($name, $cond) { if ($cond) { $script:ok++; "  OK    $name" } else { $script:bad++; "  FALLA $name" } }
function Csrf($html) { [regex]::Match($html, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value }
function Meta($html) { [regex]::Match($html, 'name="csrf" content="([a-f0-9]+)"').Groups[1].Value }
function Login($jar, $mail, $pw) {
    Remove-Item $jar -ErrorAction SilentlyContinue
    $p = curl.exe -s -c $jar "$Base/login.php" | Out-String
    curl.exe -s -o NUL -b $jar -c $jar -d "csrf=$(Csrf $p)&email=$mail&password=$pw" "$Base/login.php"
}
function Api($jar, $csrf, $obj) {
    $f = Join-Path $tmp "b.json"; [IO.File]::WriteAllText($f, ($obj | ConvertTo-Json -Compress))
    curl.exe -s -b $jar -H "Content-Type: application/json" -H "X-CSRF: $csrf" --data-binary "@$f" "$Base/panel/api.php" | ConvertFrom-Json
}

"== Cobranza · prueba contra $Base"
Check "la portada abre" ((curl.exe -s -o NUL -w "%{http_code}" "$Base/") -eq "200")
Check "el panel pide sesión (redirige)" ((curl.exe -s -o NUL -w "%{http_code}" "$Base/panel/") -eq "302")
Check "la API sin sesión responde 401" ((curl.exe -s -o NUL -w "%{http_code}" "$Base/panel/api.php?a=state") -eq "401")
Check "la lógica interna no se sirve (app/)" ((curl.exe -s -o NUL -w "%{http_code}" "$Base/app/helpers.php") -in @("403", "404"))
Check "un cobro inexistente da 404" ((curl.exe -s -o NUL -w "%{http_code}" "$Base/p.php?t=000000000000000000000000") -eq "404")

# ---- cuenta demo
$jd = Join-Path $tmp "demo.txt"; Login $jd "demo@cobranza.test" "Demo2026!"
$panel = curl.exe -s -b $jd "$Base/panel/" | Out-String
Check "la demo entra al panel" ($panel -match "Por cobrar este mes")
Check "el panel muestra personas y cobros" ($panel -match 'class="row')

# ---- cuenta nueva
$mail = "prueba" + (Get-Random) + "@example.com"
$jn = Join-Path $tmp "new.txt"; Remove-Item $jn -ErrorAction SilentlyContinue
$p = curl.exe -s -c $jn "$Base/registro.php" | Out-String
$r = curl.exe -s -o NUL -w "%{http_code}" -b $jn -c $jn -d "csrf=$(Csrf $p)&name=Prueba Uno&business=Rentas Prueba&email=$mail&password=ClaveSegura1&phone=" "$Base/registro.php"
Check "el registro crea la cuenta y redirige" ($r -eq "302")
$per = curl.exe -s -b $jn "$Base/panel/personas.php?nuevo=1" | Out-String
$cs = Csrf $per
$today = (Get-Date -Day 1).ToString("yyyy-MM-dd"); $dd = [Math]::Min(28, (Get-Date).Day)
$r = curl.exe -s -o NUL -w "%{http_code}" -b $jn -d "csrf=$cs&id=0&name=Inquilino Uno&whatsapp=5511112222&concept=Renta depto 1&amount=5000&frequency=mensual&due_day=$dd&start_date=$today&end_date=&notes=" "$Base/panel/personas.php"
Check "se agrega una persona" ($r -eq "302")
$panelN = curl.exe -s -b $jn "$Base/panel/" | Out-String
Check "el cobro del mes se generó solo" ($panelN -match "Inquilino Uno")
$tok = [regex]::Match($panelN, 'p\.php\?t=([a-f0-9]{24})').Groups[1].Value
Check "el cobro tiene enlace de pago" ($tok.Length -eq 24)
Check "WhatsApp trae el mensaje con el enlace" ($panelN -match "wa\.me/525511112222")

# ---- pago por QR CoDi (pey real)
$page = curl.exe -s "$Base/p.php?t=$tok" | Out-String
Check "la página de pago abre y muestra el monto" ($page -match '\$5,000\.00')
Check "se genera un QR CoDi real de pey" ($page -match '\{\\"TYP\\":20')
$st = curl.exe -s "$Base/api/pago.php?a=status&t=$tok" | ConvertFrom-Json
Check "el estado del pago es 'no pagado' (consulta a pey)" ($st.paid -eq $false)

# ---- aislamiento entre cuentas
$meta = Meta $panelN
$idc = [regex]::Match($panelN, 'data-id="(\d+)"').Groups[1].Value
$x = Api $jd (Meta $panel) @{ a = "paid"; id = [int]$idc; method = "efectivo" }
Check "otra cuenta NO puede tocar mis cobros" ($x.error -eq "Cobro no encontrado.")
$x = Api $jn "malo" @{ a = "paid"; id = [int]$idc; method = "efectivo" }
Check "sin token CSRF se rechaza" ($x.error -match "Sesión expirada")
$x = Api $jn $meta @{ a = "paid"; id = [int]$idc; method = "cripto" }
Check "forma de pago inválida se rechaza" ($x.error -match "inválida")

# ---- marcar pagado y recibo
$rec = curl.exe -s -o NUL -w "%{http_code}" "$Base/recibo.php?t=$tok"
Check "sin pago no hay recibo (404)" ($rec -eq "404")
$x = Api $jn $meta @{ a = "paid"; id = [int]$idc; method = "efectivo" }
Check "se marca pagado en efectivo" ($x.ok -eq $true)
$rec = curl.exe -s "$Base/recibo.php?t=$tok" | Out-String
Check "el recibo se genera con folio" ($rec -match "CB-\d{6}" -and $rec -match "Efectivo")
if (-not ($rec -match "CB-\d{6}" -and $rec -match "Efectivo")) { "   [debug] largo=" + $rec.Length + " :: " + $rec.Substring(0, [Math]::Min(500, $rec.Length)) }
$page2 = curl.exe -s "$Base/p.php?t=$tok" | Out-String
Check "la página de pago ya muestra 'Pago recibido'" ($page2 -match "Pago recibido")
$x = Api $jn $meta @{ a = "paid"; id = [int]$idc; method = "efectivo" }
Check "no se puede cobrar dos veces" ($x.error -match "pendiente")
$csv = curl.exe -s -b $jn "$Base/panel/exportar.php" | Out-String
Check "la exportación CSV trae el cobro pagado" ($csv -match "Inquilino Uno" -and $csv -match "pagado")
$cta = curl.exe -s -b $jn "$Base/panel/cuenta.php" | Out-String
Check "la pantalla de cuenta (CLABE) abre" ($cta -match "Dónde recibes tu dinero")

"`nResultado: $ok correctas, $bad con falla"
if ($bad -gt 0) { exit 1 }
