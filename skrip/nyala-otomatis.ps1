# Memasang atau melepas SPORTA dari daftar program yang menyala bersama Windows (hanya untuk pengguna ini).
param([switch]$Lepas, [string]$Folder = [Environment]::GetFolderPath('Startup'))
$pintasan = Join-Path $Folder 'SPORTA.lnk'
if ($Lepas) {
    if (Test-Path $pintasan) { Remove-Item $pintasan }
    Write-Host 'SPORTA tidak lagi menyala otomatis.'
    return
}
$p = (New-Object -ComObject WScript.Shell).CreateShortcut($pintasan)
$p.TargetPath = "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe"
$p.Arguments = "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$PSScriptRoot\jalankan-server.ps1`""
$p.Save()
Write-Host 'SPORTA akan menyala saat Anda masuk ke Windows.'
