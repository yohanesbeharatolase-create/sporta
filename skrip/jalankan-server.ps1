# Menyalakan SPORTA di komputer ini saja. Tidak mengubah pengaturan Laragon.
param([switch]$Diam, [int]$Port = 8000)
$ErrorActionPreference = 'Stop'
$folder = Split-Path $PSScriptRoot -Parent
$alamat = "http://127.0.0.1:$Port"

function Test-Port([int]$Nomor) {
    $k = New-Object Net.Sockets.TcpClient
    try { $k.ConnectAsync('127.0.0.1', $Nomor).Wait(700) -and $k.Connected } catch { $false } finally { $k.Dispose() }
}
function Show-Pesan([string]$Teks) {
    if ($Diam) { return }
    Add-Type -AssemblyName System.Windows.Forms
    [void][System.Windows.Forms.MessageBox]::Show($Teks, 'SPORTA')
}
function Find-Laragon([string]$Pola) {
    foreach ($akar in 'C:\laragon', 'D:\laragon') {
        $f = Get-ChildItem "$akar\bin\$Pola" -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1
        if ($f) { return $f.FullName }
    }
}

if (-not (Test-Port 3306)) {
    $laragon = 'C:\laragon\laragon.exe', 'D:\laragon\laragon.exe' | Where-Object { Test-Path $_ } | Select-Object -First 1
    if ($laragon -and -not (Get-Process laragon -ErrorAction SilentlyContinue)) { Start-Process $laragon }
    Show-Pesan "MySQL belum menyala.`n`nTekan 'Start All' di jendela Laragon, tunggu sebentar, lalu tekan OK."
    $habis = (Get-Date).AddMinutes(3)
    while (-not (Test-Port 3306) -and (Get-Date) -lt $habis) { Start-Sleep -Seconds 2 }
    if (-not (Test-Port 3306)) { Show-Pesan 'MySQL masih belum menyala. Nyalakan Laragon, lalu buka SPORTA lagi.'; exit 1 }
}

if (-not (Test-Port $Port)) {
    $php = Find-Laragon 'php\php-*\php.exe'
    if (-not $php) { Show-Pesan 'PHP Laragon tidak ditemukan.'; exit 1 }
    $argumen = @('-d', 'upload_max_filesize=64M', '-d', 'post_max_size=70M', '-d', 'memory_limit=1G',
        '-d', 'zend_extension=opcache', '-d', 'opcache.enable_cli=1', '-d', 'opcache.jit=off',
        '-S', "127.0.0.1:$Port", '-t', "`"$folder\public`"", "`"$folder\skrip\server.php`"")
    Start-Process $php -ArgumentList $argumen -WorkingDirectory "$folder\public" -WindowStyle Hidden
    $habis = (Get-Date).AddSeconds(15)
    while (-not (Test-Port $Port) -and (Get-Date) -lt $habis) { Start-Sleep -Milliseconds 300 }
    if (-not (Test-Port $Port)) { Show-Pesan 'SPORTA gagal menyala. Hubungi pengelola aplikasi.'; exit 1 }
}
if (-not $Diam) { Start-Process $alamat }
